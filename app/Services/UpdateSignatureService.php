<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class UpdateSignatureService
{
    public function checksumForFile(string $filePath): string
    {
        if (! File::exists($filePath)) {
            throw new RuntimeException('Update package file not found.');
        }

        return hash_file('sha256', $filePath);
    }

    public function signRelease(string $product, string $version, string $checksum): string
    {
        $privateKey = openssl_pkey_get_private($this->getPrivateKey());

        if (! $privateKey) {
            throw new RuntimeException('Unable to load the update signing private key.');
        }

        $signature = '';
        $payload = $this->signaturePayload($product, $version, $checksum);

        if (! openssl_sign($payload, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Unable to sign the update release.');
        }

        return base64_encode($signature);
    }

    public function verifyRelease(string $product, string $version, string $checksum, string $signature): bool
    {
        $publicKey = openssl_pkey_get_public($this->getVerificationPublicKey());

        if (! $publicKey) {
            throw new RuntimeException('Unable to load the update signing public key.');
        }

        $decodedSignature = base64_decode($signature, true);
        if ($decodedSignature === false) {
            return false;
        }

        $payload = $this->signaturePayload($product, $version, $checksum);

        return openssl_verify($payload, $decodedSignature, $publicKey, OPENSSL_ALGO_SHA256) === 1;
    }

    public function verifyPackage(string $filePath, string $product, string $version, string $expectedChecksum, string $signature): array
    {
        $actualChecksum = $this->checksumForFile($filePath);

        if (! hash_equals(strtolower($expectedChecksum), strtolower($actualChecksum))) {
            return [
                'valid' => false,
                'checksum' => $actualChecksum,
                'error' => 'Checksum mismatch. The downloaded package does not match the expected SHA-256 hash.',
            ];
        }

        if (! $this->verifyRelease($product, $version, $actualChecksum, $signature)) {
            return [
                'valid' => false,
                'checksum' => $actualChecksum,
                'error' => 'Signature verification failed. The package could not be trusted.',
            ];
        }

        return [
            'valid' => true,
            'checksum' => $actualChecksum,
            'error' => null,
        ];
    }

    public function getPublicKey(): string
    {
        $this->ensureKeyPairExists();

        $publicKeyPath = config('version.public_key_path');
        if (! File::exists($publicKeyPath)) {
            throw new RuntimeException('Update signing public key file is missing.');
        }

        return File::get($publicKeyPath);
    }

    public function getPrivateKey(): string
    {
        $this->ensureKeyPairExists();

        $privateKeyPath = config('version.private_key_path');
        if (! File::exists($privateKeyPath)) {
            throw new RuntimeException('Update signing private key file is missing.');
        }

        return File::get($privateKeyPath);
    }

    public function getPublicKeyFingerprint(): string
    {
        return hash('sha256', $this->normalizePem($this->getPublicKey()));
    }

    public function hasPublicKey(): bool
    {
        $publicKeyPath = config('version.public_key_path');

        return (bool) ($publicKeyPath && File::exists($publicKeyPath));
    }

    public function hasPrivateKey(): bool
    {
        $privateKeyPath = config('version.private_key_path');

        return (bool) ($privateKeyPath && File::exists($privateKeyPath));
    }

    public function signingIsReady(): bool
    {
        return $this->hasPublicKey() && $this->hasPrivateKey();
    }

    public function getPublicKeyFingerprintOrNull(): ?string
    {
        if (! $this->hasPublicKey()) {
            return null;
        }

        return hash('sha256', $this->normalizePem(File::get(config('version.public_key_path'))));
    }

    public function getPublicKeyOrNull(): ?string
    {
        if (! $this->hasPublicKey()) {
            return null;
        }

        return File::get(config('version.public_key_path'));
    }

    public function getVerificationPublicKey(): string
    {
        $trustedPublicKeyPath = config('version.trusted_public_key_path');
        $localPublicKeyPath = config('version.public_key_path');

        if ($trustedPublicKeyPath && File::exists($trustedPublicKeyPath)) {
            return File::get($trustedPublicKeyPath);
        }

        if (config('version.public_key_url')) {
            $this->fetchTrustedPublicKeyFromServer(config('version.public_key_url'));

            if ($trustedPublicKeyPath && File::exists($trustedPublicKeyPath)) {
                return File::get($trustedPublicKeyPath);
            }
        }

        if ($localPublicKeyPath && File::exists($localPublicKeyPath)) {
            return File::get($localPublicKeyPath);
        }

        throw new RuntimeException('No trusted update verification public key is available.');
    }

    public function getVerificationFingerprint(): string
    {
        return hash('sha256', $this->normalizePem($this->getVerificationPublicKey()));
    }

    public function importTrustedPublicKey(string $publicKey): string
    {
        $trustedPublicKeyPath = config('version.trusted_public_key_path');
        if (! $trustedPublicKeyPath) {
            throw new RuntimeException('Trusted public key path is not configured.');
        }

        $fingerprint = hash('sha256', $this->normalizePem($publicKey));
        $expectedFingerprint = config('version.public_key_fingerprint');

        if ($expectedFingerprint && ! hash_equals(strtolower($expectedFingerprint), strtolower($fingerprint))) {
            throw new RuntimeException('Trusted public key fingerprint mismatch.');
        }

        File::ensureDirectoryExists(dirname($trustedPublicKeyPath));
        File::put($trustedPublicKeyPath, trim($publicKey).PHP_EOL);

        return $fingerprint;
    }

    public function fetchTrustedPublicKeyFromServer(?string $url = null): string
    {
        $endpoint = $url ?: config('version.public_key_url');
        if (! $endpoint) {
            throw new RuntimeException('Public key URL is not configured.');
        }

        $response = Http::timeout(15)->get($endpoint);
        if (! $response->successful()) {
            throw new RuntimeException('Unable to fetch the update public key from the remote server.');
        }

        $data = $response->json();
        if (! is_array($data) || empty($data['public_key'])) {
            throw new RuntimeException('Remote public key response is invalid.');
        }

        $fingerprint = $this->importTrustedPublicKey($data['public_key']);

        if (! empty($data['fingerprint']) && ! hash_equals(strtolower($data['fingerprint']), strtolower($fingerprint))) {
            throw new RuntimeException('Remote public key fingerprint mismatch.');
        }

        return $fingerprint;
    }

    public function ensureKeyPairExists(): void
    {
        $privateKeyPath = config('version.private_key_path');
        $publicKeyPath = config('version.public_key_path');

        if (File::exists($privateKeyPath) && File::exists($publicKeyPath)) {
            return;
        }

        File::ensureDirectoryExists(dirname($privateKeyPath));
        File::ensureDirectoryExists(dirname($publicKeyPath));

        $resource = openssl_pkey_new([
            'private_key_bits' => 4096,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);

        if (! $resource) {
            throw new RuntimeException('Unable to generate the update signing key pair. Please ensure the OpenSSL PHP extension is enabled and the signing key storage path is writable.');
        }

        $privateKey = '';
        openssl_pkey_export($resource, $privateKey);
        $details = openssl_pkey_get_details($resource);

        if (! isset($details['key'])) {
            throw new RuntimeException('Unable to export the update signing public key.');
        }

        File::put($privateKeyPath, $privateKey);
        File::put($publicKeyPath, $details['key']);
    }

    protected function signaturePayload(string $product, string $version, string $checksum): string
    {
        return json_encode([
            'product' => $product,
            'version' => $version,
            'checksum' => strtolower($checksum),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    protected function normalizePem(string $pem): string
    {
        return preg_replace('/\s+/', '', $pem) ?? $pem;
    }
}
