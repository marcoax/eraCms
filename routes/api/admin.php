<?php

use App\eraCms\Api\Admin\V1\OpenApiDocumentController;
use App\eraCms\Api\Admin\V1\PostmanCollectionController;
use App\eraCms\Api\Admin\V1\SectionReadController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| ADMIN API
|--------------------------------------------------------------------------
|
| Operators with a token of the `admin-api` guard, under /api/admin/v1.
| Mounted by routes/api.php when eraCms.api.routes.admin.enabled is on. Controllers
| live in App\eraCms\Api\Admin\V1.
|
*/
// Before `{section}`, which would take them for section keys.
Route::get('openapi.json', OpenApiDocumentController::class)->name('openapi');
Route::get('postman.json', PostmanCollectionController::class)->name('postman');

Route::get('{section}', SectionReadController::class)->name('sections.index');
Route::get('{section}/{id}', SectionReadController::class)
    ->where('id', '[0-9]+|[\da-fA-F]{8}-[\da-fA-F]{4}-[\da-fA-F]{4}-[\da-fA-F]{4}-[\da-fA-F]{12}')
    ->name('sections.show');
