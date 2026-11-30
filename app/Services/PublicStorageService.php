<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class PublicStorageService
{
    /**
     * Disk aktif untuk upload. Default 'public' (lokal); set UPLOAD_DISK=s3
     * di environment produksi (mis. Vercel + Supabase Storage).
     */
    public static function disk(): string
    {
        return (string) config('filesystems.upload_disk', 'public');
    }

    /**
     * Simpan file ke disk upload dan salin ke public/storage jika disk lokal.
     */
    public static function store(UploadedFile $file, string $directory): string
    {
        $disk = static::disk();
        $path = $file->store($directory, $disk);

        if ($disk === 'public' && is_writable(public_path())) {
            $publicStorageDir = public_path('storage');
            if (! is_link($publicStorageDir)) {
                $targetPath = $publicStorageDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
                File::ensureDirectoryExists(dirname($targetPath));
                File::copy(Storage::disk('public')->path($path), $targetPath);
            }
        }

        return $path;
    }

    /**
     * Hapus file dari disk upload dan salinan di public/storage.
     */
    public static function delete(?string $path): void
    {
        if (! $path) {
            return;
        }

        Storage::disk(static::disk())->delete($path);

        $publicTarget = public_path('storage/' . ltrim($path, '/'));
        if (static::disk() === 'public' && ! is_link(public_path('storage')) && File::exists($publicTarget)) {
            File::delete($publicTarget);
        }
    }

    /**
     * URL publik untuk file upload. Bila UPLOADS_PUBLIC_BASE_URL diset
     * (mis. https://<project>.supabase.co/storage/v1/object/public/<bucket>),
     * file di disk s3 diakses lewat base URL tersebut; selain itu fallback
     * ke asset('storage/...') seperti biasa.
     */
    public static function url(?string $path): string
    {
        if (! $path) {
            return '';
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $base = config('filesystems.uploads_public_base_url');
        if ($base) {
            return rtrim($base, '/') . '/' . ltrim($path, '/');
        }

        return asset('storage/' . ltrim($path, '/'));
    }
}
