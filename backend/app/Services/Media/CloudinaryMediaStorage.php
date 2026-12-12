<?php

namespace App\Services\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * CloudinaryMediaStorage — uploads files to Cloudinary (image/video CDN).
 *
 * Recommended for production: automatic resizing, video streaming and fast
 * global delivery, and files don't live on your server.
 *
 * Enable with MEDIA_DRIVER=cloudinary plus CLOUDINARY_CLOUD_NAME,
 * CLOUDINARY_API_KEY and CLOUDINARY_API_SECRET in .env.
 * Uses Cloudinary's REST Upload API directly (no SDK dependency).
 *
 * Two upload paths:
 *  • store()                    browser → this API → Cloudinary (small files, local dev)
 *  • signUpload() + register()  browser → Cloudinary directly; this API only signs the
 *                               upload and then verifies what was stored (large videos)
 */
class CloudinaryMediaStorage implements MediaStorage
{
    private const API = 'https://api.cloudinary.com/v1_1';

    public function __construct(
        private readonly array $config,
        private readonly string $folder,
    ) {}

    public function provider(): string
    {
        return 'cloudinary';
    }

    public function store(UploadedFile $file, string $kind, string $collection): array
    {
        $this->assertConfigured();

        $response = Http::asMultipart()
            ->attach('file', fopen($file->getRealPath(), 'r'), $file->getClientOriginalName())
            ->post($this->endpoint($this->resourceType($kind).'/upload'), $this->signed($this->uploadParams($kind, $collection)))
            ->throw()
            ->json();

        return $this->item($response, $kind, $file->getClientOriginalName(), $file->getMimeType(), $file->getSize());
    }

    /**
     * Direct upload, step 1: sign the parameters so the BROWSER can send the file
     * straight to Cloudinary (bypassing this server's upload size and time limits).
     * The API secret never leaves the server; only the signature does.
     *
     * @return array{upload_url: string, fields: array<string, string|int>}
     */
    public function signUpload(string $kind, string $collection): array
    {
        $this->assertConfigured();

        $params = $this->uploadParams($kind, $collection);
        // Cloudinary rejects any other format, so a signed ticket can't be reused for another file type
        $params['allowed_formats'] = implode(',', config("media.kinds.{$kind}.mimes"));

        return [
            'upload_url' => $this->endpoint($this->resourceType($kind).'/upload'),
            'fields' => $this->signed($params),
        ];
    }

    /**
     * Direct upload, step 2: turn an uploaded asset into a media item.
     * Facts come from Cloudinary's Admin API, never from the browser; an asset that
     * breaks the rules (wrong folder, format or size) is deleted and rejected.
     */
    public function register(string $publicId, string $kind, string $collection, string $name): array
    {
        $this->assertConfigured();

        if (! preg_match('#^'.preg_quote("{$this->folder}/{$collection}/", '#').'[\w-]+$#', $publicId)) {
            throw ValidationException::withMessages(['file' => 'This upload does not belong to this section.']);
        }

        $resourceType = $this->resourceType($kind);
        $response = Http::withBasicAuth($this->config['api_key'], $this->config['api_secret'])
            ->get($this->endpoint("resources/{$resourceType}/upload/{$publicId}"));

        if ($response->notFound()) {
            throw ValidationException::withMessages(['file' => 'Upload not found on Cloudinary. Please try again.']);
        }
        $resource = $response->throw()->json();

        $format = strtolower($resource['format'] ?? '');
        $isPdf = $format === 'pdf';
        $rules = config("media.kinds.{$kind}");
        $problem = match (true) {
            ! in_array($format, $rules['mimes'], true) || ($kind === 'document') !== $isPdf => "This file type isn't allowed here.",
            ($resource['bytes'] ?? 0) > $rules['max_kb'] * 1024 => 'File is larger than '.$this->megabytes($rules['max_kb']).'.',
            default => null,
        };
        if ($problem) {
            $this->delete(['key' => $publicId, 'resource_type' => $resourceType]);
            throw ValidationException::withMessages(['file' => $problem]);
        }

        return $this->item($resource, $kind, $name, $this->mimeOf($kind, $format), $resource['bytes'] ?? null);
    }

    public function delete(array $item): void
    {
        $publicId = $item['key'] ?? null;
        if (! $publicId || ! str_starts_with($publicId, "{$this->folder}/")) {
            return;
        }
        $this->assertConfigured();

        $resourceType = $item['resource_type'] ?? 'image';

        // invalidate: also purge CDN copies, so a deleted file stops loading right away
        $result = Http::asForm()->post(
            $this->endpoint("{$resourceType}/destroy"),
            $this->signed(['invalidate' => 'true', 'public_id' => $publicId, 'timestamp' => time()]),
        )->throw()->json('result');

        // "not found" = already gone, which is fine; anything else is a real failure (logged by MediaManager)
        if (! in_array($result, ['ok', 'not found'], true)) {
            throw new RuntimeException("Cloudinary could not delete {$publicId}: ".json_encode($result));
        }
    }

    /** Lists every asset under our folder via the Admin API (all resource types, paginated). */
    public function stored(): iterable
    {
        $this->assertConfigured();

        foreach (['image', 'video', 'raw'] as $resourceType) {
            $cursor = null;
            do {
                $page = Http::withBasicAuth($this->config['api_key'], $this->config['api_secret'])
                    ->get($this->endpoint("resources/{$resourceType}/upload"), array_filter([
                        'prefix' => "{$this->folder}/",
                        'max_results' => 500,
                        'next_cursor' => $cursor,
                    ]))
                    ->throw()
                    ->json();

                foreach ($page['resources'] ?? [] as $resource) {
                    yield [
                        'key' => $resource['public_id'],
                        'resource_type' => $resourceType,
                        'created_at' => Carbon::parse($resource['created_at']),
                    ];
                }
                $cursor = $page['next_cursor'] ?? null;
            } while ($cursor);
        }
    }

    /** Upload parameters shared by server-side and direct (browser) uploads. Signed as a whole. */
    private function uploadParams(string $kind, string $collection): array
    {
        $params = [
            'folder' => "{$this->folder}/{$collection}",
            'public_id' => (string) Str::uuid(),
            'timestamp' => time(),
        ];

        if ($kind === 'image') {
            // Cap stored size: phone photos shrink to 2560 px, smaller images are untouched
            $params['transformation'] = 'c_limit,w_2560,h_2560';
        }

        return $params;
    }

    /**
     * PDFs go in as "image" resources so Cloudinary can render page 1 as a preview.
     * (Free accounts must allow PDF delivery: Settings → Security → "Allow delivery of PDF and ZIP files".)
     */
    private function resourceType(string $kind): string
    {
        return $kind === 'video' ? 'video' : 'image';
    }

    /** Build the media item from Cloudinary's upload response or Admin API resource (same field names). */
    private function item(array $response, string $kind, string $name, ?string $mime, ?int $size): array
    {
        $url = $response['secure_url'];

        return MediaItem::make([
            'type' => $kind,
            'provider' => $this->provider(),
            // Videos are delivered as MP4 (Cloudinary transcodes on the fly, e.g. iPhone .mov)
            'url' => $kind === 'video' ? preg_replace('#\.\w+$#', '.mp4', $url) : $url,
            'key' => $response['public_id'],
            'resource_type' => $response['resource_type'] ?? $this->resourceType($kind),
            'mime' => $mime,
            'size' => $response['bytes'] ?? $size,
            'width' => $response['width'] ?? null,
            'height' => $response['height'] ?? null,
            'name' => Str::limit($name, 200, ''),
            // Preview image rendered by Cloudinary: a video's first frame, a PDF's first page
            'thumbnail_url' => match ($kind) {
                'video' => preg_replace('#/upload/(.+)\.\w+$#', '/upload/so_0/$1.jpg', $url),
                'document' => preg_replace('#/upload/(.+)\.\w+$#', '/upload/pg_1,w_1200,c_limit/$1.jpg', $url),
                default => null,
            },
        ]);
    }

    private function mimeOf(string $kind, string $format): string
    {
        return match (true) {
            $kind === 'document' => 'application/pdf',
            $format === 'jpg' => 'image/jpeg',
            $format === 'mov' => 'video/quicktime',
            default => ($kind === 'video' ? 'video/' : 'image/').$format,
        };
    }

    private function megabytes(int $kilobytes): string
    {
        return round($kilobytes / 1024).' MB';
    }

    /** Cloudinary signature: sha1 of sorted "key=value&…" params + API secret. */
    private function signed(array $params): array
    {
        ksort($params);
        $toSign = collect($params)->map(fn ($value, $key) => "{$key}={$value}")->implode('&');

        return $params + [
            'api_key' => $this->config['api_key'],
            'signature' => sha1($toSign.$this->config['api_secret']),
        ];
    }

    private function endpoint(string $path): string
    {
        return self::API."/{$this->config['cloud_name']}/{$path}";
    }

    private function assertConfigured(): void
    {
        if (empty($this->config['cloud_name']) || empty($this->config['api_key']) || empty($this->config['api_secret'])) {
            throw new RuntimeException('Cloudinary is not configured. Set CLOUDINARY_* values in .env.');
        }
    }
}
