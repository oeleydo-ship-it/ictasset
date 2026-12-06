<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UpdateRelease;
use App\Services\UpdateService;
use App\Services\UpdateSignatureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class UpdateApiController extends Controller
{
    public function publicKey(UpdateSignatureService $signatureService)
    {
        $publicKey = $signatureService->getPublicKeyOrNull();
        $fingerprint = $signatureService->getPublicKeyFingerprintOrNull();

        if (! $publicKey || ! $fingerprint) {
            return response()->json([
                'message' => 'Update signing public key is not initialized.',
            ], 503);
        }

        return response()->json([
            'product' => config('version.product'),
            'channel' => config('version.channel'),
            'fingerprint' => $fingerprint,
            'public_key' => $publicKey,
        ]);
    }

    public function check(Request $request)
    {
        $data = $request->validate([
            'product' => 'required|string|max:100',
            'version' => 'required|string|max:50',
            'license_key' => 'nullable|string|max:255',
            'php_version' => 'nullable|string|max:50',
            'domain' => 'nullable|string|max:255',
            'channel' => 'nullable|string|max:50',
        ]);

        if (! $this->licenseIsValid($data['license_key'] ?? null)) {
            return response()->json([
                'update_available' => false,
                'error' => 'License key is invalid for the update API.',
            ], 403);
        }

        $channel = $data['channel'] ?? config('version.channel');
        $currentVersion = $data['version'];
        $phpVersion = $data['php_version'] ?? PHP_VERSION;

        $release = UpdateRelease::query()
            ->where('product', $data['product'])
            ->where('channel', $channel)
            ->where('is_published', true)
            ->get()
            ->filter(function (UpdateRelease $release) use ($currentVersion, $phpVersion) {
                return version_compare($release->version, $currentVersion, '>')
                    && version_compare($phpVersion, $release->min_php_version, '>=');
            })
            ->sort(function (UpdateRelease $a, UpdateRelease $b) {
                return version_compare($b->version, $a->version);
            })
            ->first();

        if (! $release) {
            return response()->json([
                'update_available' => false,
                'latest_version' => $currentVersion,
                'changelog' => '',
                'download_url' => '',
                'file_size' => 0,
                'update_type' => 'patch',
                'min_php_version' => '8.2',
                'checksum' => '',
                'signature' => '',
                'channel' => $channel,
                'product' => $data['product'],
            ]);
        }

        return response()->json([
            'update_available' => true,
            'latest_version' => $release->version,
            'changelog' => $release->changelog ?? '',
            'description' => $release->description,
            'download_url' => URL::temporarySignedRoute(
                'api.updates.download',
                now()->addMinutes(config('version.download_url_expiry_minutes')),
                ['release' => $release->id]
            ),
            'file_size' => $release->file_size,
            'update_type' => $release->type,
            'min_php_version' => $release->min_php_version,
            'checksum' => $release->checksum,
            'signature' => $release->signature,
            'channel' => $release->channel,
            'product' => $release->product,
            'published_at' => optional($release->published_at)->toIso8601String(),
        ]);
    }

    public function download(Request $request, UpdateRelease $release)
    {
        abort_unless($request->hasValidSignature(), 403);
        abort_unless($release->is_published, 404);
        abort_unless(Storage::disk($release->file_disk)->exists($release->file_path), 404);

        return Storage::disk($release->file_disk)->download(
            $release->file_path,
            $release->file_name,
            ['Content-Type' => 'application/zip']
        );
    }

    public function uploadRelease(Request $request, UpdateService $updater)
    {
        if (! $this->releaseApiTokenIsValid($request)) {
            return response()->json([
                'message' => 'Unauthorized release publishing request.',
            ], 401);
        }

        $data = $request->validate([
            'release_file' => 'required|file|mimes:zip|max:204800',
            'product' => 'required|string|max:100',
            'version' => 'required|string|max:50',
            'channel' => 'nullable|string|max:50',
            'type' => 'required|in:major,minor,patch,hotfix',
            'description' => 'nullable|string|max:255',
            'changelog' => 'nullable|string',
            'min_php_version' => 'required|string|max:50',
            'publish' => 'nullable|boolean',
        ]);

        $release = $updater->storeReleasePackage(
            $request->file('release_file'),
            array_merge($data, [
                'channel' => $data['channel'] ?? config('version.channel'),
                'is_published' => (bool) ($data['publish'] ?? false),
            ]),
            auth()->id()
        );

        return response()->json([
            'message' => 'Release uploaded successfully.',
            'release' => [
                'id' => $release->id,
                'product' => $release->product,
                'version' => $release->version,
                'channel' => $release->channel,
                'type' => $release->type,
                'description' => $release->description,
                'changelog' => $release->changelog,
                'min_php_version' => $release->min_php_version,
                'checksum' => $release->checksum,
                'signature' => $release->signature,
                'file_name' => $release->file_name,
                'file_size' => $release->file_size,
                'is_published' => $release->is_published,
                'published_at' => optional($release->published_at)->toIso8601String(),
                'download_url' => $release->is_published
                    ? URL::temporarySignedRoute(
                        'api.updates.download',
                        now()->addMinutes(config('version.download_url_expiry_minutes')),
                        ['release' => $release->id]
                    )
                    : null,
            ],
        ], 201);
    }

    protected function licenseIsValid(?string $licenseKey): bool
    {
        if (! config('version.api_require_license')) {
            return true;
        }

        $allowedKeys = config('version.api_allowed_license_keys', []);

        if (! $licenseKey || empty($allowedKeys)) {
            return false;
        }

        return in_array($licenseKey, $allowedKeys, true);
    }

    protected function releaseApiTokenIsValid(Request $request): bool
    {
        $configuredToken = (string) config('version.release_api_token');
        if ($configuredToken === '') {
            return false;
        }

        $providedToken = (string) ($request->bearerToken() ?: $request->input('api_token', ''));

        return $providedToken !== '' && hash_equals($configuredToken, $providedToken);
    }
}
