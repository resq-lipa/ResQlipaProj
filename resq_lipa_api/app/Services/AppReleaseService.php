<?php

namespace App\Services;

/**
 * The Android APK offered on the landing page and to the app's update prompt.
 *
 * The APK itself is uploaded by hand to public/downloads/resq-lipa.apk (not in
 * git). `php artisan app:release <build-number>` then records which build that
 * file is, in storage/app/app-release.json.
 */
class AppReleaseService
{
    public const APK_PATH = 'downloads/resq-lipa.apk';

    public function apkExists(): bool
    {
        return is_file(public_path(self::APK_PATH));
    }

    /** @return array{version_code: int, min_version_code: int, notes: string, released_at: ?string} */
    public function current(): array
    {
        $path = $this->releaseFile();
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return [
            'version_code' => (int) ($data['version_code'] ?? 0),
            'min_version_code' => (int) ($data['min_version_code'] ?? 0),
            'notes' => (string) ($data['notes'] ?? ''),
            'released_at' => $data['released_at'] ?? null,
        ];
    }

    public function save(int $versionCode, int $minVersionCode, string $notes): void
    {
        file_put_contents($this->releaseFile(), json_encode([
            'version_code' => $versionCode,
            'min_version_code' => $minVersionCode,
            'notes' => $notes,
            'released_at' => now()->toIso8601String(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    /**
     * Null until an APK has been uploaded. The ?v= suffix stops browsers from
     * handing out a cached copy of the previous APK.
     */
    public function downloadUrl(): ?string
    {
        if (! $this->apkExists()) {
            return null;
        }

        return url(self::APK_PATH) . '?v=' . $this->current()['version_code'];
    }

    private function releaseFile(): string
    {
        return storage_path('app/app-release.json');
    }
}
