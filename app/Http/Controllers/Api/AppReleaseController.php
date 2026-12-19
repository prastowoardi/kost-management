<?php

namespace App\Http\Controllers\Api;

use App\Helpers\LogHelper;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AppReleaseController extends Controller
{
    public const SETTING_KEY = 'mobile_app_release';

    public function show()
    {
        $raw = Setting::get(self::SETTING_KEY);
        $release = $raw ? json_decode($raw, true) : null;

        if (! is_array($release)) {
            return response()->json([
                'platform' => 'android',
                'version' => null,
                'version_code' => 0,
                'min_version' => null,
                'force_update' => false,
                'apk_url' => null,
                'changelog' => null,
                'file_size' => null,
                'updated_at' => null,
            ]);
        }

        $apkUrl = $release['apk_url'] ?? null;
        if (! $apkUrl && ! empty($release['apk_path'])) {
            $apkUrl = $this->resolveStorageUrl($release['apk_path']);
        }

        return response()->json([
            'platform' => 'android',
            'version' => $release['version'] ?? null,
            'version_code' => isset($release['version_code']) ? (int) $release['version_code'] : 0,
            'min_version' => $release['min_version'] ?? null,
            'force_update' => (bool) ($release['force_update'] ?? false),
            'apk_url' => $apkUrl,
            'changelog' => $release['changelog'] ?? null,
            'file_size' => isset($release['file_size']) ? (int) $release['file_size'] : null,
            'updated_at' => $release['updated_at'] ?? null,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'version' => 'required|string|max:50',
            'version_code' => 'required|integer|min:1',
            'min_version' => 'nullable|string|max:50',
            'force_update' => 'nullable|boolean',
            'changelog' => 'nullable|string|max:2000',
            'apk_url' => ['nullable', 'url', 'max:1000', function ($attribute, $value, $fail) {
                if ($value && app()->environment('production') && ! str_starts_with(strtolower($value), 'https://')) {
                    $fail('URL APK harus menggunakan protokol HTTPS di production.');
                }
            }],
            'apk_file' => 'nullable|file|max:102400',
        ]);

        if (! $request->hasFile('apk_file') && empty($validated['apk_url'])) {
            return response()->json([
                'status' => 'error',
                'message' => 'Harap unggah file APK atau sertakan apk_url.',
            ], 422);
        }

        $apkPath = null;

        try {
            $apkUrl = $validated['apk_url'] ?? null;
            $fileSize = null;

            if ($request->hasFile('apk_file')) {
                $file = $request->file('apk_file');
                $ext = strtolower($file->getClientOriginalExtension() ?: 'apk');
                $mime = strtolower((string) $file->getMimeType());
                $allowedMimes = ['application/vnd.android.package-archive', 'application/zip', 'application/java-archive', 'application/octet-stream'];
                if ($ext !== 'apk' || ($mime !== '' && ! in_array($mime, $allowedMimes, true))) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'File yang diunggah harus berupa paket APK yang valid.',
                    ], 422);
                }

                $safeVersion = preg_replace('/[^a-zA-Z0-9._-]/', '', $validated['version']);
                $filename = "SerrataKost-v{$safeVersion}-{$validated['version_code']}.apk";
                $apkPath = $file->storeAs('releases', $filename);
                $fileSize = $file->getSize();
                $apkUrl = $this->resolveStorageUrl($apkPath);
            }

            $payload = [
                'platform' => 'android',
                'version' => $validated['version'],
                'version_code' => (int) $validated['version_code'],
                'min_version' => $validated['min_version'] ?? null,
                'force_update' => (bool) ($validated['force_update'] ?? false),
                'apk_path' => $apkPath,
                'apk_url' => $apkUrl,
                'changelog' => $validated['changelog'] ?? null,
                'file_size' => $fileSize,
                'updated_at' => now()->toIso8601String(),
            ];

            Setting::set(self::SETTING_KEY, json_encode($payload));

            LogHelper::log(
                'PUBLISH_APP_RELEASE',
                "Mempublikasikan rilis APK v{$payload['version']} (versionCode: {$payload['version_code']})",
                null,
                $payload
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Rilis APK berhasil dipublikasikan.',
                'data' => $payload,
            ]);
        } catch (Throwable $e) {
            if ($apkPath) {
                Storage::delete($apkPath);
            }

            LogHelper::logError('PUBLISH_APP_RELEASE_FAILED', 'Gagal mempublikasikan rilis APK', $e);

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menyimpan rilis APK.',
            ], 500);
        }
    }

    private function resolveStorageUrl(string $path): string
    {
        $defaultDisk = config('filesystems.default', 'public');

        if ($defaultDisk === 's3') {
            return Storage::disk('s3')->url($path);
        }

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->url($path);
        }

        if (filled(config('filesystems.disks.s3.bucket')) && filled(config('filesystems.disks.s3.key'))) {
            return Storage::disk('s3')->url($path);
        }

        return Storage::url($path);
    }
}
