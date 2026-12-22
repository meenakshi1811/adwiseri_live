<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * A user's own uploaded images (profile picture, organisation logo) in public/web_assets/users/user{id}/.
 *
 * url() gives the image's link only when the file is really on the server, so pages can show their
 * placeholder instead of a broken image (for example after an account was restored from the database
 * without its files). The file name is encoded, so names with spaces or symbols (#, %, ?) still load.
 */
class UserUpload
{
    public static function dir(int|string $userId): string
    {
        return 'web_assets/users/user' . $userId;
    }

    /** Public link to the user's file, or null when the name is empty or the file is missing. */
    public static function url($user, string $field): ?string
    {
        $name = $user ? trim((string) ($user->{$field} ?? '')) : '';
        if ($name === '' || !isset($user->id)) {
            return null;
        }

        // Missing (e.g. removed by a deployment): put it back from the upload vault if it is kept there.
        if (!is_file(public_path(self::dir($user->id) . '/' . $name))
            && UploadVault::restore(self::dir($user->id) . '/' . $name) === null) {
            return null;
        }

        return asset(self::dir($user->id) . '/' . rawurlencode($name));
    }

    /**
     * Save an uploaded image for the user under a clean, unique name (time + slug of the original name,
     * original extension) and return that name for the database.
     */
    public static function store(UploadedFile $file, int|string $userId): string
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'png');
        $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'image';
        $filename = time() . '-' . Str::limit($base, 60, '') . '.' . $extension;

        $file->move(public_path(self::dir($userId)), $filename);
        // Keep a safe copy straight away, so a deployment cannot lose it.
        UploadVault::keep(self::dir($userId) . '/' . $filename);

        return $filename;
    }
}
