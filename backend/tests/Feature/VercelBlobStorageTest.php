<?php

namespace Tests\Feature;

use App\Support\VercelBlobStorage;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VercelBlobStorageTest extends TestCase
{
    public function test_public_upload_uses_the_public_store_and_builds_a_public_url(): void
    {
        config([
            'services.vercel_blob.required' => true,
            'services.vercel_blob.public_token' => 'vercel_blob_rw_publicstore_testtoken',
        ]);
        Http::fake([
            'https://vercel.com/api/blob/*' => Http::response([
                'pathname' => 'publications/example.png',
                'url' => 'https://publicstore.public.blob.vercel-storage.com/publications/example.png',
            ]),
        ]);

        $storage = app(VercelBlobStorage::class);
        $path = $storage->storePublic(
            UploadedFile::fake()->image('example.png'),
            'publications'
        );

        $this->assertSame('publications/example.png', $path);
        $this->assertSame(
            'https://publicstore.public.blob.vercel-storage.com/publications/example.png',
            $storage->publicUrl($path)
        );
        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT'
            && $request->hasHeader('x-vercel-blob-access', 'public')
            && $request->hasHeader('x-vercel-blob-store-id', 'publicstore'));
    }

    public function test_private_blob_is_streamed_through_the_application_without_public_caching(): void
    {
        config([
            'services.vercel_blob.required' => true,
            'services.vercel_blob.private_token' => 'vercel_blob_rw_privstore_testtoken',
        ]);
        Http::fake([
            'https://privstore.private.blob.vercel-storage.com/*' => Http::response(
                'private report',
                200,
                ['Content-Type' => 'application/pdf']
            ),
        ]);

        $response = app(VercelBlobStorage::class)->privateFileResponse(
            'commission-followups/report.pdf',
            'rapport.pdf',
            'inline'
        );

        ob_start();
        $response->sendContent();
        $body = ob_get_clean();

        $this->assertSame('private report', $body);
        $this->assertEqualsCanonicalizing(
            ['no-store', 'private'],
            array_map('trim', explode(',', $response->headers->get('Cache-Control')))
        );
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        Http::assertSent(fn (Request $request): bool => $request->url()
            === 'https://privstore.private.blob.vercel-storage.com/commission-followups/report.pdf'
            && $request->hasHeader('Authorization', 'Bearer vercel_blob_rw_privstore_testtoken'));
    }

    public function test_required_blob_credentials_do_not_fall_back_to_local_storage(): void
    {
        config([
            'services.vercel_blob.required' => true,
            'services.vercel_blob.public_token' => null,
        ]);

        $this->expectException(\RuntimeException::class);

        app(VercelBlobStorage::class)->publicUrl('profile-photos/member.png');
    }
}
