<?php

namespace App\Http\Controllers;

use App\Support\UploadVault;

/**
 * A request for an uploaded file reaches Laravel only when the file is missing from public/ (the web
 * server serves files that exist). Put it back from the upload vault and serve it; 404 otherwise.
 */
class UploadRestoreController extends Controller
{
    public function __invoke(string $path)
    {
        $relative = request()->path(); // e.g. web_assets/users/user91/logo.png
        $restored = UploadVault::restore($relative);
        if ($restored === null) {
            abort(404);
        }

        return response()->file($restored, ['Cache-Control' => 'public, max-age=86400']);
    }
}
