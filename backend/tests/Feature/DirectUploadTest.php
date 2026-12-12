<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Direct browser → Cloudinary uploads: the API signs tickets and verifies results. */
class DirectUploadTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'https://res.cloudinary.com/demo';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'media.driver' => 'cloudinary',
            'media.folder' => 'portfolio-test',
            'media.cloudinary' => ['cloud_name' => 'demo', 'api_key' => 'key', 'api_secret' => 'secret'],
        ]);
        Sanctum::actingAs(User::factory()->create());
    }

    private function sign(array $overrides = [])
    {
        return $this->postJson('/api/media/sign', $overrides + [
            'collection' => 'hobbies', 'name' => 'clip.mov', 'size' => 80 * 1024 * 1024,
        ]);
    }

    private function fakeResource(string $resourceType, string $publicId, array $resource): void
    {
        Http::fake([
            "api.cloudinary.com/v1_1/demo/resources/{$resourceType}/upload/{$publicId}" => Http::response($resource + [
                'public_id' => $publicId,
                'resource_type' => $resourceType,
            ]),
            "api.cloudinary.com/v1_1/demo/{$resourceType}/destroy" => Http::response(['result' => 'ok']),
        ]);
    }

    public function test_sign_returns_a_ticket_signed_with_the_secret_without_revealing_it(): void
    {
        $response = $this->sign()->assertOk()
            ->assertJsonPath('direct', true)
            ->assertJsonPath('kind', 'video')
            ->assertJsonPath('upload_url', 'https://api.cloudinary.com/v1_1/demo/video/upload')
            ->assertJsonPath('fields.folder', 'portfolio-test/hobbies')
            ->assertJsonPath('fields.allowed_formats', 'mp4,webm,mov')
            ->assertJsonPath('fields.api_key', 'key');

        $fields = collect($response->json('fields'));
        $signed = $fields->except(['api_key', 'signature'])->sortKeys()
            ->map(fn ($value, $key) => "{$key}={$value}")->implode('&');
        $this->assertSame(sha1($signed.'secret'), $fields['signature']);
        $this->assertStringNotContainsString('secret', $response->getContent());
    }

    public function test_sign_caps_and_signs_image_size(): void
    {
        $this->sign(['collection' => 'projects', 'name' => 'photo.JPG', 'size' => 9 * 1024 * 1024])->assertOk()
            ->assertJsonPath('kind', 'image')
            ->assertJsonPath('upload_url', 'https://api.cloudinary.com/v1_1/demo/image/upload')
            ->assertJsonPath('fields.transformation', 'c_limit,w_2560,h_2560');
    }

    public function test_sign_rejects_files_over_the_limit_and_wrong_types(): void
    {
        $this->sign(['size' => 101 * 1024 * 1024])->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->sign(['collection' => 'projects', 'name' => 'big.png', 'size' => 11 * 1024 * 1024])->assertUnprocessable();
        $this->sign(['collection' => 'resume', 'name' => 'clip.mp4'])->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->sign(['collection' => 'nope'])->assertUnprocessable()->assertJsonValidationErrors('collection');
    }

    public function test_sign_tells_the_browser_to_use_the_server_path_with_the_local_driver(): void
    {
        config(['media.driver' => 'local']);

        $this->sign()->assertOk()->assertExactJson(['direct' => false]);
    }

    public function test_sign_and_register_require_login(): void
    {
        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', '')->postJson('/api/media/sign', [])->assertUnauthorized();
        $this->postJson('/api/media/register', [])->assertUnauthorized();
    }

    public function test_register_builds_the_item_from_cloudinary_not_from_the_browser(): void
    {
        $id = 'portfolio-test/hobbies/0b6c1f8e-1111-4a5b-9c9d-000000000001';
        $this->fakeResource('video', $id, [
            'secure_url' => self::BASE."/video/upload/v1/{$id}.mov",
            'format' => 'mov', 'bytes' => 80_000_000, 'width' => 1920, 'height' => 1080,
        ]);

        $this->postJson('/api/media/register', [
            'collection' => 'hobbies', 'kind' => 'video', 'public_id' => $id, 'name' => 'clip.mov',
        ])->assertCreated()
            ->assertJsonPath('provider', 'cloudinary')
            ->assertJsonPath('key', $id)
            ->assertJsonPath('resource_type', 'video')
            ->assertJsonPath('url', self::BASE."/video/upload/v1/{$id}.mp4")
            ->assertJsonPath('thumbnail_url', self::BASE."/video/upload/so_0/v1/{$id}.jpg")
            ->assertJsonPath('mime', 'video/quicktime')
            ->assertJsonPath('size', 80_000_000)
            ->assertJsonPath('name', 'clip.mov');

        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Basic '.base64_encode('key:secret')));
    }

    public function test_register_refuses_assets_outside_the_collection_folder(): void
    {
        Http::fake();

        foreach (['other/hobbies/abc', 'portfolio-test/projects/abc', 'portfolio-test/hobbies/../x', 'portfolio-test/hobbies/a/b'] as $id) {
            $this->postJson('/api/media/register', [
                'collection' => 'hobbies', 'kind' => 'video', 'public_id' => $id, 'name' => 'x.mp4',
            ])->assertUnprocessable()->assertJsonValidationErrors('file');
        }
        Http::assertNothingSent();
    }

    public function test_register_deletes_and_rejects_an_oversized_or_mistyped_asset(): void
    {
        $id = 'portfolio-test/projects/abc';
        $this->fakeResource('image', $id, [
            'secure_url' => self::BASE."/image/upload/v1/{$id}.pdf", 'format' => 'pdf', 'bytes' => 1000,
        ]);

        // A PDF registered as an "image" (it would skip the document preview rules)
        $this->postJson('/api/media/register', [
            'collection' => 'projects', 'kind' => 'image', 'public_id' => $id, 'name' => 'x.png',
        ])->assertUnprocessable()->assertJsonValidationErrors('file');

        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/image/destroy')
            && $request['public_id'] === $id);
    }

    public function test_register_rejects_an_asset_over_the_size_limit(): void
    {
        $id = 'portfolio-test/hobbies/abc';
        $this->fakeResource('video', $id, [
            'secure_url' => self::BASE."/video/upload/v1/{$id}.mp4", 'format' => 'mp4', 'bytes' => 101 * 1024 * 1024,
        ]);

        $this->postJson('/api/media/register', [
            'collection' => 'hobbies', 'kind' => 'video', 'public_id' => $id, 'name' => 'x.mp4',
        ])->assertUnprocessable()->assertJsonPath('errors.file.0', 'File is larger than 100 MB.');

        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/video/destroy'));
    }

    public function test_register_reports_a_missing_upload(): void
    {
        Http::fake(['api.cloudinary.com/*' => Http::response(['error' => ['message' => 'not found']], 404)]);

        $this->postJson('/api/media/register', [
            'collection' => 'resume', 'kind' => 'document', 'public_id' => 'portfolio-test/resume/abc', 'name' => 'cv.pdf',
        ])->assertUnprocessable()->assertJsonValidationErrors('file');
    }

    public function test_register_refuses_a_kind_the_collection_does_not_allow(): void
    {
        Http::fake();

        $this->postJson('/api/media/register', [
            'collection' => 'resume', 'kind' => 'video', 'public_id' => 'portfolio-test/resume/abc', 'name' => 'x.mp4',
        ])->assertUnprocessable();
        Http::assertNothingSent();
    }
}
