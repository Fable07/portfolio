<?php

namespace Tests\Feature;

use App\Models\Certification;
use App\Models\Hobby;
use App\Models\Message;
use App\Models\Project;
use App\Models\Timeline;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** 3-in-1 portfolio: content per field (docs/DESIGN-3IN1.md, PR 1). */
class FieldTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): void
    {
        Sanctum::actingAs(User::factory()->create());
    }

    private function actAsVisitor(): void
    {
        $this->app['auth']->forgetGuards();
    }

    private function timelineEntry(array $attributes = []): Timeline
    {
        return Timeline::create([
            'type' => 'work', 'title' => 'Engineer', 'institution' => 'Acme', 'start_date' => '2024',
            ...$attributes,
        ]);
    }

    public function test_content_without_a_field_is_developer_content(): void
    {
        $project = Project::create(['title' => 'Old project']);

        $this->assertSame('developer', $project->fresh()->field->value);
        $this->getJson('/api/projects')->assertOk()->assertJsonPath('0.field', 'developer');
    }

    public function test_public_lists_are_filtered_by_field(): void
    {
        Project::create(['title' => 'Web app']);
        Project::create(['title' => 'VLAN lab', 'field' => 'network']);
        Certification::create(['title' => 'CCNA', 'field' => 'network']);
        Certification::create(['title' => 'Laravel cert']);

        // No field = Developer, exactly like before the change
        $this->getJson('/api/projects')->assertJsonCount(1)->assertJsonPath('0.title', 'Web app');
        $this->getJson('/api/projects?field=developer')->assertJsonCount(1)->assertJsonPath('0.title', 'Web app');

        $this->getJson('/api/projects?field=network')->assertJsonCount(1)->assertJsonPath('0.title', 'VLAN lab');
        $this->getJson('/api/certifications?field=network')->assertJsonCount(1)->assertJsonPath('0.title', 'CCNA');
        $this->getJson('/api/projects?field=iot')->assertOk()->assertJsonCount(0);
    }

    public function test_timeline_is_shared_by_every_field(): void
    {
        $this->timelineEntry(['title' => 'BS Information Technology', 'type' => 'education']);
        $this->timelineEntry(['title' => 'Web developer']);

        $this->getJson('/api/timeline')->assertOk()->assertJsonCount(2);
        $this->getJson('/api/timeline?field=network')->assertOk()->assertJsonCount(2);

        // A field sent by an older admin is ignored, and reordering needs no field
        $this->actingAsAdmin();
        $id = $this->postJson('/api/timeline', [
            'type' => 'work', 'title' => 'NOC intern', 'institution' => 'Acme', 'start_date' => '2025', 'field' => 'network',
        ])->assertCreated()->assertJsonPath('field', 'developer')->json('id');
        $this->putJson('/api/timeline/reorder', ['order' => [$id]])->assertOk();
        $this->actAsVisitor();
        $this->getJson('/api/timeline?field=iot')->assertJsonCount(3);
    }

    public function test_drafts_are_filtered_by_field_too(): void
    {
        Project::create(['title' => 'Network draft', 'field' => 'network', 'is_published' => false]);
        Project::create(['title' => 'Developer draft', 'is_published' => false]);
        $this->actingAsAdmin();

        $this->getJson('/api/projects?field=network&drafts=1')
            ->assertJsonCount(1)->assertJsonPath('0.title', 'Network draft');
    }

    public function test_unknown_field_is_rejected(): void
    {
        $this->getJson('/api/projects?field=marketing')->assertUnprocessable()->assertJsonValidationErrors('field');
        $this->getJson('/api/projects?field[]=network')->assertUnprocessable();
    }

    public function test_project_detail_includes_its_field(): void
    {
        $project = Project::create(['title' => 'VLAN lab', 'field' => 'network']);

        $this->getJson("/api/projects/{$project->id}")->assertOk()->assertJsonPath('field', 'network');
    }

    public function test_admin_creates_and_moves_items_between_fields(): void
    {
        $this->actingAsAdmin();

        $id = $this->postJson('/api/projects', ['title' => 'Firewall rules', 'field' => 'security'])
            ->assertCreated()->assertJsonPath('field', 'security')->json('id');
        $this->postJson('/api/certifications', ['title' => 'Plain'])->assertCreated()->assertJsonPath('field', 'developer');

        $this->putJson("/api/projects/{$id}", ['field' => 'network'])->assertOk()->assertJsonPath('field', 'network');
        $this->postJson('/api/projects', ['title' => 'Bad', 'field' => 'marketing'])->assertUnprocessable()->assertJsonValidationErrors('field');
    }

    public function test_reorder_only_accepts_items_of_the_given_field(): void
    {
        $this->actingAsAdmin();
        $a = Project::create(['title' => 'A', 'field' => 'network']);
        $b = Project::create(['title' => 'B', 'field' => 'network']);
        $developer = Project::create(['title' => 'Dev']);

        $this->putJson('/api/projects/reorder', ['field' => 'network', 'order' => [$b->id, $a->id]])->assertOk();
        $this->assertSame([1, 0], [$a->fresh()->order, $b->fresh()->order]);

        // Missing field = developer, so network ids are refused; nothing changes
        $this->putJson('/api/projects/reorder', ['order' => [$a->id, $b->id]])->assertUnprocessable()->assertJsonValidationErrors('order');
        $this->putJson('/api/projects/reorder', ['field' => 'network', 'order' => [$developer->id, $a->id]])->assertUnprocessable();
        $this->assertSame([1, 0], [$a->fresh()->order, $b->fresh()->order]);

        // Shared content (hobbies) has no field and reorders as before
        $hobby = Hobby::create(['name' => 'Chess']);
        $this->putJson('/api/hobbies/reorder', ['order' => [$hobby->id]])->assertOk();
    }

    public function test_public_cache_is_kept_per_field(): void
    {
        Project::create(['title' => 'Web app']);
        Project::create(['title' => 'VLAN lab', 'field' => 'network']);

        $this->getJson('/api/projects')->assertHeader('X-Cache', 'MISS');
        $this->getJson('/api/projects?field=developer')->assertHeader('X-Cache', 'HIT')->assertJsonPath('0.title', 'Web app');
        $this->getJson('/api/projects?field=network')->assertHeader('X-Cache', 'MISS')->assertJsonPath('0.title', 'VLAN lab');
        $this->getJson('/api/projects?field=network')->assertHeader('X-Cache', 'HIT')->assertJsonPath('0.title', 'VLAN lab');

        // An admin write in any field clears every field's cache
        $this->actingAsAdmin();
        $this->postJson('/api/projects', ['title' => 'Switch config', 'field' => 'network'])->assertCreated();
        $this->actAsVisitor();
        $this->getJson('/api/projects?field=network')->assertHeader('X-Cache', 'MISS')->assertJsonCount(2);
    }

    public function test_unknown_fields_and_other_parameters_are_never_cached(): void
    {
        // Hobbies ignore `field`, so a random value answers 200 — it still must not be cached
        $this->getJson('/api/hobbies?field=random-123')->assertOk()->assertHeaderMissing('X-Cache');
        $this->getJson('/api/projects?field=marketing')->assertUnprocessable()->assertHeaderMissing('X-Cache');
        $this->getJson('/api/projects?field=network&page=2')->assertOk()->assertHeaderMissing('X-Cache');
    }

    public function test_contact_message_records_the_field_it_came_from(): void
    {
        $payload = ['name' => 'Ana', 'email' => 'ana@example.com', 'body' => 'Hello there, nice network lab!'];

        $this->postJson('/api/messages', [...$payload, 'field' => 'network'])->assertCreated();
        $this->postJson('/api/messages', $payload)->assertCreated();
        $this->postJson('/api/messages', [...$payload, 'field' => 'marketing'])->assertUnprocessable();

        $this->assertSame(['network', null], Message::orderBy('id')->pluck('field')->all());
    }
}
