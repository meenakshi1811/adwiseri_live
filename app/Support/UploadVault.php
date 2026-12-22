<?php

namespace App\Support;

/**
 * A safe copy of everything users upload (profile pictures, logos, client documents, invoice uploads,
 * broadcast attachments, ticket images, the admin's site images).
 *
 * Uploads are saved under public/, and a deployment that replaces the code folder deleted them, so
 * pictures and documents went missing again and again. Every upload is now also kept in the vault
 * (storage/app/upload-vault, or UPLOAD_VAULT_PATH in .env for a folder outside the project), and:
 * - a file missing from public/ is put back from the vault the first time it is asked for;
 * - `php artisan uploads:sync` (scheduled every 5 minutes) copies new uploads into the vault and puts
 *   back anything missing; `uploads:restore` after a deployment puts everything back at once.
 *
 * Links do not change: files are still served from public/ as before.
 */
class UploadVault
{
    /** Folders under public/ that hold uploaded files (not code). */
    public const DIRS = [
        'web_assets/users',
        'admin_assets/banners',
        'admin_assets/features/icon',
        'admin_assets/about_advisori',
        'admin_assets/contactus',
    ];

    public static function root(): string
    {
        $configured = trim((string) config('filesystems.upload_vault', ''));

        return rtrim($configured !== '' ? $configured : storage_path('app/upload-vault'), '/\\');
    }

    /** A public-relative path ("web_assets/users/user91/logo.png"), cleaned, or null if not allowed. */
    public static function clean(string $relative): ?string
    {
        $relative = str_replace('\\', '/', rawurldecode(ltrim($relative, '/')));
        if ($relative === '' || str_contains($relative, "\0")) {
            return null;
        }
        foreach (explode('/', $relative) as $part) {
            if ($part === '..' || $part === '.') {
                return null;
            }
        }
        foreach (self::DIRS as $dir) {
            if (str_starts_with($relative, $dir . '/')) {
                return $relative;
            }
        }

        return null;
    }

    /** Copy one uploaded file (public-relative path or absolute path under public/) into the vault. */
    public static function keep(string $path): bool
    {
        $publicRoot = rtrim(str_replace('\\', '/', public_path()), '/') . '/';
        $normalized = str_replace('\\', '/', $path);
        $relative = str_starts_with($normalized, $publicRoot) ? substr($normalized, strlen($publicRoot)) : $normalized;
        $relative = self::clean($relative);
        if ($relative === null || !is_file(public_path($relative))) {
            return false;
        }

        return self::copy(public_path($relative), self::root() . '/' . $relative);
    }

    /**
     * Put one file back into public/ from the vault. Returns its public path, or null when the vault
     * does not have it either.
     */
    public static function restore(string $relative): ?string
    {
        $relative = self::clean($relative);
        if ($relative === null) {
            return null;
        }
        $public = public_path($relative);
        if (is_file($public)) {
            return $public;
        }
        $saved = self::root() . '/' . $relative;
        if (!is_file($saved) || !self::copy($saved, $public)) {
            return null;
        }

        return $public;
    }

    /**
     * Copy new or changed uploads into the vault, and put back files missing from public/.
     *
     * @return array{kept: int, restored: int}
     */
    public static function sync(bool $keep = true, bool $restore = true): array
    {
        $kept = 0;
        $restored = 0;
        $root = self::root();

        foreach (self::DIRS as $dir) {
            if ($keep) {
                foreach (self::files(public_path($dir)) as $file => $relativeInDir) {
                    $target = $root . '/' . $dir . '/' . $relativeInDir;
                    if (!is_file($target) || filesize($target) !== filesize($file)) {
                        $kept += self::copy($file, $target) ? 1 : 0;
                    }
                }
            }
            if ($restore) {
                foreach (self::files($root . '/' . $dir) as $file => $relativeInDir) {
                    $target = public_path($dir . '/' . $relativeInDir);
                    if (!is_file($target)) {
                        $restored += self::copy($file, $target) ? 1 : 0;
                    }
                }
            }
        }

        return ['kept' => $kept, 'restored' => $restored];
    }

    /** @return array<string, string> absolute path => path relative to $dir */
    private static function files(string $dir): array
    {
        if (!is_dir($dir)) {
            return [];
        }
        $files = [];
        $base = rtrim(str_replace('\\', '/', $dir), '/') . '/';
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $item) {
            if ($item->isFile()) {
                $path = str_replace('\\', '/', $item->getPathname());
                $files[$path] = substr($path, strlen($base));
            }
        }

        return $files;
    }

    private static function copy(string $from, string $to): bool
    {
        $dir = dirname($to);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            return false;
        }

        return @copy($from, $to);
    }
}
