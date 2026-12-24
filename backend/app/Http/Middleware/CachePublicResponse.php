<?php

namespace App\Http\Middleware;

use App\Enums\Field;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Caches the public read-only JSON (projects, hobbies, resume, …) so visitors don't wait
 * on a database round trip every time — Render (Singapore) → Supabase (Sydney) adds ~1 s.
 *
 * Invalidation: every successful admin write sets a new content version (see FlushPublicCache),
 * which retires all cached responses at once. The version lives in the shared database's
 * `cache` table, so a save from the local admin (same database) reaches the live API too;
 * each server re-reads it at most every `cache.public_version_check` seconds (30).
 * The TTL is a safety net for edits made in Supabase directly.
 *
 * The only query parameter allowed is `field` (3-in-1 portfolio): it is part of the key, and a
 * missing field is the same entry as ?field=developer. Any other query string (?drafts=1) or a
 * signed-in admin skips the cache, so drafts are never cached and random query strings can't
 * fill it. An unknown field value is never cached either. Only 200s are stored.
 */
class CachePublicResponse
{
    // Row in the shared `cache` table, written directly so it doesn't depend on each
    // server's CACHE_STORE / CACHE_PREFIX settings
    private const VERSION_ROW = 'portfolio:public-content-version';

    private const VERSION_MEMO_KEY = 'public-response:version-memo';

    public static function flush(): void
    {
        DB::table('cache')->upsert(
            ['key' => self::VERSION_ROW, 'value' => (string) Str::uuid(), 'expiration' => 2147483647],
            ['key'],
            ['value', 'expiration'],
        );
        Cache::forget(self::VERSION_MEMO_KEY); // this server sees its own change immediately
    }

    /** Shared content version, read from the database at most every few seconds. */
    private static function version(): string
    {
        return Cache::remember(
            self::VERSION_MEMO_KEY,
            (int) config('cache.public_version_check'),
            fn () => (string) DB::table('cache')->where('key', self::VERSION_ROW)->value('value'),
        );
    }

    public function handle(Request $request, Closure $next): Response
    {
        $field = $this->cacheableField($request);

        if ($field === null || ! $request->isMethod('GET')
            || $request->bearerToken() || auth('sanctum')->check()) {
            return $next($request);
        }

        $key = 'public-response:' . self::version() . ':' . $request->path() . ':' . $field;

        if ($cached = Cache::get($key)) {
            // Entries from before the content type was stored are plain JSON strings
            [$body, $type] = is_array($cached) ? [$cached['body'], $cached['type']] : [$cached, 'application/json'];

            return response($body, 200, ['Content-Type' => $type, 'X-Cache' => 'HIT']);
        }

        $response = $next($request);

        if ($response->getStatusCode() === 200) {
            Cache::put($key, [
                'body' => $response->getContent(),
                'type' => $response->headers->get('Content-Type', 'application/json'), // XML for the sitemap
            ], (int) config('cache.public_ttl'));
            $response->headers->set('X-Cache', 'MISS');
        }

        return $response;
    }

    /** The field part of the cache key, or null when the query string makes the request uncacheable. */
    private function cacheableField(Request $request): ?string
    {
        $query = $request->query();
        if (array_diff(array_keys($query), ['field'])) {
            return null; // another parameter, e.g. ?drafts=1
        }

        $field = $query['field'] ?? Field::DEFAULT->value;

        // Only real field names: routes that ignore `field` (hobbies…) answer 200 to any value,
        // so caching arbitrary values would let random query strings fill the cache
        return is_string($field) && Field::tryFrom($field) ? $field : null;
    }
}
