<?php

namespace App\Http\Controllers;

use App\Enums\Field;
use App\Models\Profile;
use App\Models\Project;

/**
 * SitemapController — sitemap.xml for search engines, built from the database.
 *
 * Served by the frontend at /sitemap.xml (a Vercel rewrite to GET /api/sitemap.xml), so every
 * address in it is on the public site (config app.site_url), not this API.
 *
 * Lists:
 *  • each live field's pages (Profile::liveFields(): hidden or never-saved fields are left out)
 *  • pages every field shares (hobbies, contact, terminal) once, under Developer, so Google
 *    doesn't see /network/hobbies as a copy of /hobbies
 *  • every published project of a live field (drafts never), with its last change as lastmod
 *
 * Cached like the other public responses (CachePublicResponse): an admin save refreshes it.
 * Keep the page lists in sync with frontend/src/router/routes.js.
 */
class SitemapController extends Controller
{
    /** Pages each field has with its own content ('' = the field's home page). */
    private const FIELD_PAGES = ['', 'about', 'skills', 'journey', 'projects', 'certifications', 'resume'];

    /** Pages with the same content in every field: listed under Developer only. */
    private const SHARED_PAGES = ['hobbies', 'contact', 'terminal'];

    // GET /api/sitemap.xml
    public function index()
    {
        $live = Profile::liveFields();
        $urls = [];

        foreach ($live as $field) {
            $pages = $field === Field::DEFAULT ? [...self::FIELD_PAGES, ...self::SHARED_PAGES] : self::FIELD_PAGES;
            foreach ($pages as $page) {
                $urls[] = ['loc' => $this->url($field, $page)];
            }
        }

        Project::query()
            ->where('is_published', true)
            ->whereIn('field', array_map(fn (Field $field) => $field->value, $live))
            ->orderBy('field')
            ->orderBy('order')
            ->orderBy('id')
            ->get(['id', 'field', 'updated_at'])
            ->each(function (Project $project) use (&$urls) {
                $urls[] = [
                    'loc' => $this->url($project->field, "projects/{$project->id}"),
                    'lastmod' => $project->updated_at?->toDateString(),
                ];
            });

        return response($this->xml($urls), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /** Public address of a page: Developer at the root, other fields under their prefix. */
    private function url(Field $field, string $page): string
    {
        $path = implode('/', array_filter([$field === Field::DEFAULT ? '' : $field->value, $page]));

        return config('app.site_url') . '/' . $path;
    }

    /** @param list<array{loc: string, lastmod?: ?string}> $urls */
    private function xml(array $urls): string
    {
        $entries = array_map(function (array $url) {
            $lastmod = empty($url['lastmod']) ? '' : '<lastmod>' . $url['lastmod'] . '</lastmod>';

            return '  <url><loc>' . htmlspecialchars($url['loc'], ENT_XML1) . '</loc>' . $lastmod . '</url>';
        }, $urls);

        return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n"
            . implode("\n", $entries) . "\n"
            . '</urlset>' . "\n";
    }
}
