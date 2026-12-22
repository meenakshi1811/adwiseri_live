<?php

use Illuminate\Support\Facades\Route;

/*
| Uploaded files missing from public/ (e.g. after a deployment replaced the code folder): put back from
| the upload vault and served (App\Support\UploadVault). Loaded without the "web" middleware, so file
| requests are not logged as activity or redirected like pages.
*/
Route::get('/web_assets/users/{path}', App\Http\Controllers\UploadRestoreController::class)->where('path', '.*')->name('upload_restore');
Route::get('/admin_assets/{path}', App\Http\Controllers\UploadRestoreController::class)->where('path', '(banners|features/icon|about_advisori|contactus)/.*')->name('upload_restore_admin');
