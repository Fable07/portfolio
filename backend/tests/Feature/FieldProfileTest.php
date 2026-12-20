<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** 3-in-1 portfolio: profile and resume per field, live fields, shared media (docs/DESIGN-3IN1.md, PR 2). */
class FieldProfileTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public', ['url' => 'http://localhost/storage']);
        config(['media.driver' => 'local', 'media.folder' => 'portfolio-test']);
    }

    private function actingAsAdmin(): void
    {
        Sanctum::actingAs(User::factory()->create());
    }

    private function actAsVisitor(): void
    {
        $this->app['auth']->forgetGuards();
    }

    private function uploadImage(string $collection): array
    {
        return $this->postJson('/api/media', [
            'collection' => $collection,
            'file' => UploadedFile::fake()->createWithContent('photo.png', base64_decode(self::PNG)),
        ])->assertCreated()->json();
    }

    private function profile(array $overrides = []): array
    {
        return ['name' => 'Jefferson S. Caragay', 'roles' => ['Developer'], ...$overrides];
    }

    public function test_each_field_has_its_own_profile(): void
    {
        $this->actingAsAdmin();
        $this->putJson('/api/profile', $this->profile(['roles' => ['Fullstack Developer']]))->assertOk()->assertJsonPath('field', 'developer');
        $this->putJson('/api/profile?field=network', $this->profile(['roles' => ['Network Engineer']]))->assertOk()->assertJsonPath('field', 'network');
        // Saving again updates the same row
        $this->putJson('/api/profile?field=network', $this->profile(['roles' => ['Network Administrator']]))->assertOk();
        $this->actAsVisitor();

        $this->assertSame(2, Profile::count());
        $this->getJson('/api/profile')->assertJsonPath('roles.0', 'Fullstack Developer');
        $this->getJson('/api/profile?field=network')->assertJsonPath('roles.0', 'Network Administrator');
        $this->getJson('/api/profile?field=iot')->assertOk()->assertExactJson([]); // not saved yet
        $this->getJson('/api/profile?field=marketing')->assertUnprocessable();
    }

    public function test_live_fields_are_developer_plus_fields_with_a_saved_profile(): void
    {
        // Developer is live even with no saved profile (the site uses built-in defaults)
        $this->getJson('/api/fields')->assertOk()->assertExactJson(['developer']);

        $this->actingAsAdmin();
        $this->putJson('/api/profile?field=iot', $this->profile())->assertOk();
        $this->putJson('/api/profile?field=network', $this->profile())->assertOk();
        $this->actAsVisitor();

        // Menu order, not save order; the admin save cleared the cached list
        $this->getJson('/api/fields')->assertHeader('X-Cache', 'MISS')->assertExactJson(['developer', 'network', 'iot']);
        $this->getJson('/api/fields')->assertHeader('X-Cache', 'HIT');
    }

    public function test_admin_can_hide_and_show_a_field_without_losing_its_content(): void
    {
        $this->actingAsAdmin();
        $this->putJson('/api/profile?field=network', $this->profile(['roles' => ['Network Engineer']]))
            ->assertOk()->assertJsonPath('is_published', true); // saving publishes it

        $this->putJson('/api/fields/network', ['is_published' => false])->assertOk()->assertJsonPath('is_published', false);
        // Editing the profile keeps it hidden; the admin still sees it
        $this->putJson('/api/profile?field=network', $this->profile(['roles' => ['Network Administrator']]))
            ->assertOk()->assertJsonPath('is_published', false);
        $this->getJson('/api/profile?field=network')->assertJsonPath('roles.0', 'Network Administrator');
        $this->actAsVisitor();

        $this->getJson('/api/fields')->assertExactJson(['developer']);
        $this->getJson('/api/profile?field=network')->assertOk()->assertExactJson([]);

        $this->actingAsAdmin();
        $this->putJson('/api/fields/network', ['is_published' => true])->assertOk();
        $this->actAsVisitor();
        $this->getJson('/api/fields')->assertExactJson(['developer', 'network']);
        $this->getJson('/api/profile?field=network')->assertJsonPath('roles.0', 'Network Administrator');
    }

    public function test_developer_cannot_be_hidden_and_unsaved_fields_cannot_be_published(): void
    {
        $this->putJson('/api/fields/network', ['is_published' => false])->assertUnauthorized();

        $this->actingAsAdmin();
        $this->putJson('/api/fields/developer', ['is_published' => false])->assertUnprocessable();
        $this->putJson('/api/fields/iot', ['is_published' => true])->assertNotFound(); // no profile yet
        $this->putJson('/api/fields/marketing', ['is_published' => true])->assertNotFound();
        $this->putJson('/api/fields/iot', [])->assertUnprocessable();
    }

    public function test_each_field_has_its_own_resume(): void
    {
        // The create_resume_table migration already inserted the Developer row (/resume.pdf), like live

        $this->actingAsAdmin();
        $this->putJson('/api/resume?field=security', ['pdf_url' => '/security-resume.pdf'])->assertOk()->assertJsonPath('field', 'security');
        $this->actAsVisitor();

        $this->getJson('/api/resume')->assertJsonPath('pdf_url', '/resume.pdf');
        $this->getJson('/api/resume?field=security')->assertJsonPath('pdf_url', '/security-resume.pdf');
        $this->getJson('/api/resume?field=iot')->assertExactJson(['pdf_url' => null, 'pdf' => null]);
    }

    public function test_a_file_shared_by_two_fields_is_kept_until_no_one_uses_it(): void
    {
        $this->actingAsAdmin();
        $avatar = $this->uploadImage('profile');
        $this->putJson('/api/profile', $this->profile(['avatar' => $avatar]))->assertOk();
        // Network profile started as a copy of Developer: same avatar file
        $this->putJson('/api/profile?field=network', $this->profile(['avatar' => $avatar]))->assertOk();

        $this->putJson('/api/profile?field=network', $this->profile(['avatar' => null]))->assertOk();
        Storage::disk('public')->assertExists($avatar['key']); // Developer still shows it

        $this->putJson('/api/profile', $this->profile(['avatar' => null]))->assertOk();
        Storage::disk('public')->assertMissing($avatar['key']); // last user gone → deleted
    }

    public function test_deleting_a_copied_project_keeps_the_shared_gallery(): void
    {
        $this->actingAsAdmin();
        $image = $this->uploadImage('projects');
        $original = Project::create(['title' => 'Lab', 'media' => [$image]]);
        $copy = Project::create(['title' => 'Lab', 'field' => 'network', 'media' => [$image]]);

        $this->deleteJson("/api/projects/{$copy->id}")->assertOk();
        Storage::disk('public')->assertExists($image['key']);

        $this->deleteJson("/api/projects/{$original->id}")->assertOk();
        Storage::disk('public')->assertMissing($image['key']);
    }
}
