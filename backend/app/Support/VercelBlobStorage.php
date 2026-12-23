<?php

namespace App\Support;

use Illuminate\Http\Client\Response as HttpResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VercelBlobStorage
{
    private const API_URL = 'https://vercel.com/api/blob';

    private const API_VERSION = '13';

    public function storePublic(UploadedFile $file, string $directory): ?string
    {
        $token = $this->token('public');

        return $token
            ? $this->upload($file, $directory, 'public', $token)
            : $file->store($directory, 'public');
    }

    public function createClientUploadToken(
        string $pathname,
        array $allowedContentTypes,
        int $maximumSizeInBytes
    ): ?array {
        $token = $this->token('public');

        if (! $token) {
            return null;
        }

        if ((! preg_match('#^(?:events|publications|profile-photos/(?:members|administrators))/[A-Za-z0-9-]+\.[A-Za-z0-9]+$#D', $pathname)
                && ! preg_match('#^event-phases/[0-9]+/[A-Za-z0-9-]+\.[A-Za-z0-9]+$#D', $pathname))
            || $allowedContentTypes === []
            || $maximumSizeInBytes < 1) {
            throw new RuntimeException('Invalid Vercel Blob client upload constraints.');
        }

        $storeId = $this->storeId($token);
        $payload = base64_encode(json_encode([
            'pathname' => $pathname,
            'allowedContentTypes' => array_values($allowedContentTypes),
            'maximumSizeInBytes' => $maximumSizeInBytes,
            'validUntil' => (int) floor(microtime(true) * 1000) + 30000,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
        $signature = hash_hmac('sha256', $payload, $token);

        return [
            'client_token' => 'vercel_blob_client_'.$storeId.'_'.base64_encode($signature.'.'.$payload),
            'pathname' => $pathname,
            'store_id' => $storeId,
        ];
    }

    public function storePrivate(UploadedFile $file, string $directory): ?string
    {
        $token = $this->token('private');

        return $token
            ? $this->upload($file, $directory, 'private', $token)
            : $file->store($directory, 'local');
    }

    public function deletePublic(?string $path): void
    {
        if (! $path) {
            return;
        }

        $token = $this->token('public');

        if (! $token) {
            Storage::disk('public')->delete($this->normalizePath($path));

            return;
        }

        $this->deleteBlob($path, 'public', $token);
    }

    public function deletePrivate(?string $path): void
    {
        if (! $path) {
            return;
        }

        $token = $this->token('private');

        if (! $token) {
            Storage::disk('local')->delete($path);

            return;
        }

        $this->deleteBlob($path, 'private', $token);
    }

    public function publicUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        $path = $this->normalizePath($path);
        $token = $this->token('public');

        if (! $token) {
            return asset('storage/'.$path);
        }

        return $this->blobUrl($token, $path, 'public');
    }

    public function privateFileResponse(
        string $path,
        string $fileName,
        string $disposition
    ): StreamedResponse|\Symfony\Component\HttpFoundation\BinaryFileResponse {
        $token = $this->token('private');

        if (! $token) {
            $disk = Storage::disk('local');
            abort_unless($disk->exists($path), 404);

            return $disk->response(
                $path,
                $this->safeFileName($fileName),
                [
                    'Cache-Control' => 'private, no-store',
                    'X-Content-Type-Options' => 'nosniff',
                ],
                $disposition
            );
        }

        $response = Http::withToken($token)
            ->connectTimeout(10)
            ->timeout(120)
            ->withOptions(['stream' => true])
            ->get($this->blobUrl($token, $path, 'private'));

        if ($response->status() === 404) {
            abort(404);
        }

        $response->throw();

        return $this->streamFileResponse($response, $fileName, $disposition, 'private, no-store');
    }

    public function publicFileResponse(
        string $path,
        string $fileName
    ): StreamedResponse|\Symfony\Component\HttpFoundation\BinaryFileResponse {
        $token = $this->token('public');

        if (! $token) {
            $disk = Storage::disk('public');
            $normalizedPath = $this->normalizePath($path);
            abort_unless($disk->exists($normalizedPath), 404);

            return $disk->response(
                $normalizedPath,
                $this->safeFileName($fileName),
                [
                    'Cache-Control' => 'public, max-age=3600',
                    'X-Content-Type-Options' => 'nosniff',
                ],
                'attachment'
            );
        }

        $response = Http::connectTimeout(10)
            ->timeout(120)
            ->withOptions(['stream' => true])
            ->get($this->blobUrl($token, $path, 'public'));

        if ($response->status() === 404) {
            abort(404);
        }

        $response->throw();

        return $this->streamFileResponse($response, $fileName, 'attachment', 'public, max-age=3600');
    }

    private function upload(
        UploadedFile $file,
        string $directory,
        string $access,
        string $token
    ): string {
        $pathname = $file->hashName($directory);
        $contentType = $file->getMimeType() ?: 'application/octet-stream';
        $url = self::API_URL.'/?'.http_build_query(['pathname' => $pathname]);
        $response = Http::withToken($token)
            ->withHeaders($this->apiHeaders($token) + [
                'x-vercel-blob-access' => $access,
                'x-content-type' => $contentType,
                'x-add-random-suffix' => '0',
            ])
            ->connectTimeout(10)
            ->timeout(120)
            ->withBody($file->get(), $contentType)
            ->put($url);

        $response->throw();

        $uploadedPath = $response->json('pathname');
        if (! is_string($uploadedPath) || $uploadedPath === '') {
            throw new RuntimeException('Vercel Blob did not return the uploaded pathname.');
        }

        return $uploadedPath;
    }

    private function deleteBlob(string $path, string $access, string $token): void
    {
        Http::withToken($token)
            ->withHeaders($this->apiHeaders($token))
            ->connectTimeout(10)
            ->timeout(30)
            ->post(self::API_URL.'/delete', [
                'urls' => [$this->blobUrl($token, $path, $access)],
            ])
            ->throw();
    }

    private function streamFileResponse(
        HttpResponse $response,
        string $fileName,
        string $disposition,
        string $cacheControl
    ): StreamedResponse {
        $body = $response->toPsrResponse()->getBody();
        $headers = [
            'Content-Type' => $response->header('Content-Type') ?: 'application/octet-stream',
            'Content-Disposition' => HeaderUtils::makeDisposition(
                $disposition,
                $this->safeFileName($fileName),
                Str::ascii($this->safeFileName($fileName)) ?: 'document'
            ),
            'Cache-Control' => $cacheControl,
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($response->header('Content-Length')) {
            $headers['Content-Length'] = $response->header('Content-Length');
        }

        return response()->stream(function () use ($body): void {
            while (! $body->eof()) {
                echo $body->read(8192);
            }

            $body->close();
        }, 200, $headers);
    }

    private function apiHeaders(string $token): array
    {
        $storeId = $this->storeId($token);

        return [
            'x-vercel-blob-store-id' => $storeId,
            'x-api-version' => self::API_VERSION,
            'x-api-blob-request-id' => $storeId.':'.now()->getTimestamp().':'.Str::random(12),
            'x-api-blob-request-attempt' => '0',
        ];
    }

    private function blobUrl(string $token, string $path, string $access): string
    {
        $storeId = $this->storeId($token);

        if (preg_match('#^https?://#i', $path)) {
            $host = parse_url($path, PHP_URL_HOST);
            if ($host !== $storeId.'.'.$access.'.blob.vercel-storage.com') {
                throw new RuntimeException('The Blob URL does not belong to the configured store.');
            }

            return $path;
        }

        $path = $this->normalizePath($path);
        $segments = explode('/', $path);
        if (in_array('..', $segments, true)) {
            throw new RuntimeException('Invalid Blob pathname.');
        }

        return 'https://'.$storeId.'.'.$access.'.blob.vercel-storage.com/'
            .implode('/', array_map('rawurlencode', $segments));
    }

    private function storeId(string $token): string
    {
        $parts = explode('_', $token);
        $storeId = $parts[3] ?? '';

        if (($parts[0] ?? null) !== 'vercel'
            || ($parts[1] ?? null) !== 'blob'
            || ($parts[2] ?? null) !== 'rw'
            || $storeId === '') {
            throw new RuntimeException('The configured Vercel Blob read-write token is invalid.');
        }

        return $storeId;
    }

    private function token(string $access): ?string
    {
        $token = config("services.vercel_blob.{$access}_token");

        if (is_string($token) && trim($token) !== '') {
            return trim($token);
        }

        if (config('services.vercel_blob.required')) {
            throw new RuntimeException("The Vercel Blob {$access} token is not configured.");
        }

        return null;
    }

    private function normalizePath(string $path): string
    {
        $path = ltrim($path, '/');

        return str_starts_with($path, 'storage/')
            ? substr($path, strlen('storage/'))
            : $path;
    }

    private function safeFileName(string $fileName): string
    {
        $fileName = basename(str_replace('\\', '/', $fileName));

        return $fileName !== '' ? $fileName : 'document';
    }
}
