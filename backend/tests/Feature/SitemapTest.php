<?php

namespace Tests\Feature;

use App\Http\Middleware\CachePublicResponse;
use App\Models\Profile;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** GET /api/sitemap.xml — built from the database (docs/SEO-PLAN.md, item B). */
class SitemapTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'https://portfolio.test';

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.site_url' => self::SITE]);
    }

    /** @return list<string> every <loc> in the sitemap */
    private function locs(): array
    {
        $xml = simplexml_load_string($this->get('/api/sitemap.xml')->assertOk()->getContent());

        $locs = [];
        foreach ($xml->url as $url) {
            $locs[] = (string) $url->loc;
        }

        return $locs;
    }

    public function test_developer_pages_are_listed_with_no_saved_profile(): void
    {
        $this->get('/api/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $this->assertSame([
            self::SITE . '/',
            self::SITE . '/about',
            self::SITE . '/skills',
            self::SITE . '/journey',
            self::SITE . '/projects',
            self::SITE . '/certifications',
            self::SITE . '/resume',
            self::SITE . '/hobbies',
            self::SITE . '/contact',
            self::SITE . '/terminal',
        ], $this->locs());
    }

    public function test_a_live_field_is_listed_without_the_shared_pages(): void
    {
        Profile::create(['field' => 'network', 'name' => 'J', 'is_published' => true]);

        $locs = $this->locs();

        $this->assertContains(self::SITE . '/network', $locs);
        $this->assertContains(self::SITE . '/network/projects', $locs);
        $this->assertNotContains(self::SITE . '/network/hobbies', $locs);
        $this->assertNotContains(self::SITE . '/network/contact', $locs);
        $this->assertEmpty(preg_grep('#/(security|iot)(/|$)#', $locs), 'fields with no profile stay out');
    }

    public function test_hidden_fields_drafts_and_their_projects_are_left_out(): void
    {
        Profile::create(['field' => 'security', 'name' => 'J', 'is_published' => false]);
        $live = Project::create(['title' => 'Live', 'is_published' => true]);
        $draft = Project::create(['title' => 'Draft', 'is_published' => false]);
        $hidden = Project::create(['title' => 'Hidden field', 'field' => 'security', 'is_published' => true]);

        $locs = $this->locs();

        $this->assertContains(self::SITE . "/projects/{$live->id}", $locs);
        $this->assertNotContains(self::SITE . "/projects/{$draft->id}", $locs);
        $this->assertNotContains(self::SITE . "/security/projects/{$hidden->id}", $locs);
        $this->assertEmpty(preg_grep('#/security(/|$)#', $locs));
    }

    public function test_project_urls_use_their_field_prefix_and_carry_lastmod(): void
    {
        Profile::create(['field' => 'iot', 'name' => 'J', 'is_published' => true]);
        $project = Project::create(['title' => 'Flood monitor', 'field' => 'iot', 'is_published' => true]);

        $xml = $this->get('/api/sitemap.xml')->getContent();

        $this->assertStringContainsString(
            '<url><loc>' . self::SITE . "/iot/projects/{$project->id}</loc><lastmod>{$project->updated_at->toDateString()}</lastmod></url>",
            $xml,
        );
    }

    public function test_cached_sitemap_keeps_its_xml_type_and_refreshes_after_an_admin_save(): void
    {
        $this->get('/api/sitemap.xml')->assertHeader('X-Cache', 'MISS');
        $this->get('/api/sitemap.xml')
            ->assertHeader('X-Cache', 'HIT')
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        Sanctum::actingAs(User::factory()->create());
        $project = $this->postJson('/api/projects', ['title' => 'New', 'is_published' => true])->assertCreated()->json();
        $this->app['auth']->forgetGuards();

        $this->assertContains(self::SITE . "/projects/{$project['id']}", $this->locs());
    }

    public function test_json_entries_cached_before_this_change_are_still_served(): void
    {
        // Before this change a cache entry was the bare JSON string
        $middleware = new CachePublicResponse();
        $version = (new \ReflectionMethod($middleware, 'version'))->invoke(null);
        Cache::put("public-response:{$version}:api/hobbies:developer", '[]', 60);

        $response = $middleware->handle(
            Request::create('/api/hobbies', 'GET'),
            fn () => $this->fail('should be served from the cache'),
        );

        $this->assertSame('[]', $response->getContent());
        $this->assertSame('application/json', $response->headers->get('Content-Type'));
    }
}
