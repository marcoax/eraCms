<?php

use App\eraCms\Admin\Controllers\AdminApiTokenDestroyAllController;
use App\eraCms\Admin\Controllers\AdminApiTokenDestroyController;
use App\eraCms\Admin\Controllers\AdminApiTokenIndexController;
use App\eraCms\Admin\Controllers\AdminApiTokenStoreController;
use App\eraCms\Admin\Controllers\AjaxController;
use App\eraCms\Admin\Controllers\AjaxImageCropperController;
use App\eraCms\Admin\Controllers\AjaxImageFilePondController;
use App\eraCms\Admin\Controllers\AjaxMediaListController;
use App\eraCms\Admin\Controllers\AjaxUploadifiveController;
use App\eraCms\Admin\Controllers\AjaxUploadifiveMediaController;
use App\eraCms\Admin\Controllers\AjaxUploadMediaTinyMCE;
use App\eraCms\Admin\Controllers\Api\AdminAttachedMediaController;
use App\eraCms\Admin\Controllers\Api\AdminCrudController;
use App\eraCms\Admin\Controllers\Api\AdminFileMangerController;
use App\eraCms\Admin\Controllers\Api\AdminProductAttributeGroupController;
use App\eraCms\Admin\Controllers\Api\AdminProductDiscountRulesController;
use App\eraCms\Admin\Controllers\Api\AdminProductVariantController;
use App\eraCms\Admin\Controllers\Api\AdminServicesController;
use App\eraCms\Admin\Controllers\SuggestController;
use App\eraCms\Admin\Middleware\AdminCrudRole;
use App\eraCms\Admin\Middleware\AdminGeneratorRole;
use App\eraCms\Admin\Middleware\AdminImagePublicationRole;
use App\eraCms\Admin\Middleware\AdminJsonDeleteRole;
use App\eraCms\Admin\Middleware\AdminJsonStoreRole;
use App\eraCms\Admin\Middleware\AdminParentRecordRole;
use App\eraCms\Admin\Middleware\AdminPlaceholderContentRole;
use App\eraCms\Admin\Middleware\AdminProfileApiTokenRole;
use App\eraCms\Admin\Middleware\AdminSelectRole;
use App\eraCms\Admin\Middleware\AdminSeoGuidelinesRole;
use App\eraCms\Admin\Middleware\AdminSeoSuggestionRole;
use App\eraCms\Admin\Middleware\AdminSuggestRole;
use App\eraCms\Admin\Middleware\AdminTextRevisionRole;
use App\eraCms\Middleware\AdvancedProductEnabled;

Route::group([], function () {
    /*
    |--------------------------------------------------------------------------
    | MEDIA LIBRARY
    |--------------------------------------------------------------------------
    */
    Route::post('uploadifiveSingle/{model}/{id?}', '\\'.AjaxUploadifiveController::class)
        ->middleware(AdminCrudRole::class);
    Route::post('uploadifiveMedia/{section}/{id}', '\\'.AjaxUploadifiveMediaController::class)
        ->middleware(AdminParentRecordRole::class);
    Route::post('cropperMedia/{section}/{id}', '\\'.AjaxImageCropperController::class)
        ->middleware(AdminParentRecordRole::class);
    Route::post('filePond/{model}/{field}/{id?}', '\\'.AjaxImageFilePondController::class)
        ->middleware(AdminCrudRole::class);
    Route::get('updateHtml/{section}/{id}/{mediaType}', [AjaxMediaListController::class, 'updateMediaList'])
        ->middleware(AdminParentRecordRole::class)
        ->whereIn('mediaType', ['images', 'docs'])
        ->name('admin.api.media_gallery');
    Route::post('updateMediaSortList/{section}/{id}/{mediaType}', [AjaxMediaListController::class, 'updateMediaSortList'])
        ->middleware(AdminParentRecordRole::class)
        ->whereIn('mediaType', ['images', 'docs'])
        ->name('admin.api.media_sort');
    Route::patch('image-publication/{section}/{id}', [AjaxMediaListController::class, 'updateImagePublication'])
        ->middleware(AdminImagePublicationRole::class)
        ->name('admin.api.image_publication');
    Route::post('upload-media-tinymce/', '\\'.AjaxUploadMediaTinyMCE::class);
    Route::prefix('attached-media/{section}/{id}/{media}')
        ->as('admin.api.attached_media.')
        ->middleware(AdminParentRecordRole::class)
        ->whereNumber('media')
        ->group(function () {
            Route::get('', [AdminAttachedMediaController::class, 'edit'])->name('edit');
            Route::post('', [AdminAttachedMediaController::class, 'update'])->name('update');
            Route::delete('', [AdminAttachedMediaController::class, 'destroy'])->name('destroy');
        });

    /*
    |--------------------------------------------------------------------------
    | API LIBRARY
    |--------------------------------------------------------------------------
    */

    Route::get('suggest', '\\'.SuggestController::class)
        ->middleware(AdminSuggestRole::class)
        ->name('admin.api.suggest');
    Route::get('dashboard', [AdminServicesController::class, 'dashboard'])->name('admin.api.dashboard');
    Route::get('sections', [AdminServicesController::class, 'sections'])->name('admin.api.sections');
    Route::get('nav-bar', [AdminServicesController::class, 'navbar'])->name('admin.api.navbar');

    /*
    |--------------------------------------------------------------------------
    | API FILE MANAGER
    |--------------------------------------------------------------------------
    */

    Route::get('file-manager/grid/{id?}', [AdminFileMangerController::class, 'index'])
        ->defaults('section', 'media')
        ->whereNumber('id')
        ->middleware(AdminSelectRole::class);

    Route::prefix('file-manager')->middleware(AdminJsonStoreRole::class)->group(function () {
        Route::get('edit/{id}', [AdminFileMangerController::class, 'edit'])->defaults('section', 'media')->whereNumber('id');

        Route::post('edit/{id}', [AdminFileMangerController::class, 'update'])->defaults('section', 'media')->whereNumber('id');
        Route::delete('delete/{id}', [AdminFileMangerController::class, 'deleteMedia'])->defaults('section', 'media')->whereNumber('id');
    });

    Route::post('filemanager/upload', [AjaxController::class, 'uploadFileManager'])
        ->defaults('section', 'media')
        ->middleware(AdminJsonStoreRole::class);
    /*
    |--------------------------------------------------------------------------
    | API SERVICES LIBRARY
    |--------------------------------------------------------------------------
    */
    Route::post('services/generator', [AdminServicesController::class, 'generator'])
        ->middleware(AdminGeneratorRole::class)
        ->name('admin.api.generator');
    Route::post('services/seo-suggestion', [AdminServicesController::class, 'seoSuggestion'])
        ->middleware([AdminSeoSuggestionRole::class, 'throttle:seo-suggestion'])
        ->name('admin.api.seo_suggestion');
    Route::get('services/seo-next-to-fix', [AdminServicesController::class, 'seoNextToFix'])
        ->middleware(AdminSeoSuggestionRole::class)->name('admin.api.seo_next_to_fix');
    Route::get('services/seo-guidelines', [AdminServicesController::class, 'seoGuidelines'])
        ->middleware(AdminSeoSuggestionRole::class)->name('admin.api.seo_guidelines');
    Route::put('services/seo-guidelines', [AdminServicesController::class, 'saveSeoGuidelines'])
        ->middleware(AdminSeoGuidelinesRole::class)->name('admin.api.seo_guidelines.save');
    Route::delete('services/seo-guidelines', [AdminServicesController::class, 'resetSeoGuidelines'])
        ->middleware(AdminSeoGuidelinesRole::class)->name('admin.api.seo_guidelines.reset');
    Route::patch('services/seo-guidelines/tone', [AdminServicesController::class, 'saveSeoDefaultTone'])
        ->middleware(AdminSeoGuidelinesRole::class)->name('admin.api.seo_guidelines.tone');
    Route::post('services/placeholder-content', [AdminServicesController::class, 'placeholderContent'])
        ->middleware([AdminPlaceholderContentRole::class, 'throttle:placeholder-content'])->name('admin.api.placeholder_content');
    Route::post('services/placeholder-content/item', [AdminServicesController::class, 'placeholderContentItem'])
        ->middleware(AdminPlaceholderContentRole::class)->name('admin.api.placeholder_content.item');
    Route::post('services/text-revision', [AdminServicesController::class, 'textRevision'])
        ->middleware([AdminTextRevisionRole::class, 'throttle:text-revision'])->name('admin.api.text_revision');
    /*
    |--------------------------------------------------------------------------
    | API Advanced Product
    |--------------------------------------------------------------------------
    */
    Route::prefix('advanced-product')->middleware([AdvancedProductEnabled::class, AdminParentRecordRole::class])->group(function () {
        Route::get('attribute_group/{id?}', [AdminProductAttributeGroupController::class, 'index'])
            ->defaults('section', 'products')
            ->name('admin.attributegroup.index');
        Route::get('product/{product_id}/variant', [AdminProductVariantController::class, 'findByProductId'])
            ->defaults('section', 'products')
            ->name('admin.product.variant');
        // The route used to generate the variants associated to a product.
        Route::post('product/{product_id}/generate_variant', [AdminProductVariantController::class, 'generate'])
            ->defaults('section', 'products')
            ->name('admin.product.generate_variant');
        Route::delete('product/{product_id}/variant/{variant}', [AdminProductVariantController::class, 'destroy'])
            ->defaults('section', 'products')
            ->whereNumber('variant')
            ->name('admin.product.variant.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | API Product Discount rules
    |--------------------------------------------------------------------------
    */

    Route::prefix('product-discount')
        ->as('api.product-discount.')
        ->middleware(AdminParentRecordRole::class)
        ->group(function () {
            Route::get('product_rules/{product_code}', [AdminProductDiscountRulesController::class, 'index'])->defaults('section', 'products')->name('product_rules');
            Route::post('create', [AdminProductDiscountRulesController::class, 'store'])->defaults('section', 'products')->name('store');
            Route::post('update/{id}', [AdminProductDiscountRulesController::class, 'update'])->defaults('section', 'products')->name('update');
            Route::delete('delete/{id}', [AdminProductDiscountRulesController::class, 'destroy'])->defaults('section', 'products')->name('delete');
        });

    /*
    |--------------------------------------------------------------------------
    | ADMIN API TOKENS
    |--------------------------------------------------------------------------
    | An operator's tokens, from their profile form. Not section actions: see AdminProfileApiTokenRole.
    */
    Route::prefix('api-tokens/{adminUser}')
        ->as('admin.api.api_tokens.')
        ->whereNumber(['adminUser', 'token'])
        ->group(function () {
            Route::get('', '\\'.AdminApiTokenIndexController::class)->middleware(AdminProfileApiTokenRole::class.':manage')->name('index');
            Route::post('', '\\'.AdminApiTokenStoreController::class)->middleware(AdminProfileApiTokenRole::class.':create')->name('store');
            Route::delete('', '\\'.AdminApiTokenDestroyAllController::class)->middleware(AdminProfileApiTokenRole::class.':manage')->name('destroy_all');
            Route::delete('{token}', '\\'.AdminApiTokenDestroyController::class)->middleware(AdminProfileApiTokenRole::class.':manage')->name('destroy');
        });

    /*
    |--------------------------------------------------------------------------
    | CRUD LIBRARY
    |--------------------------------------------------------------------------
    */

    Route::patch('list-field/{section}/{id}', [AjaxController::class, 'update'])
        ->middleware(AdminJsonStoreRole::class)
        ->name('admin.api.list_field');
    Route::delete('delete/{section}/{id}', [AjaxController::class, 'delete'])
        ->middleware(AdminJsonDeleteRole::class)
        ->name('admin.api.delete');

    Route::prefix('')
        ->as('admin.crud.')
        ->middleware(AdminCrudRole::class)
        ->group(function () {
            Route::post('create/{model}', [AdminCrudController::class, 'create'])->name('create');
            Route::post('update/{model}/{id}', [AdminCrudController::class, 'update'])->name('update');
            Route::get('edit/{model}/{id}', [AdminCrudController::class, 'edit'])->name('edit');
            Route::get('duplicate/{model}/{id}', fn (): never => abort(405, '', ['Allow' => 'POST']))->withoutMiddleware(AdminCrudRole::class);
            Route::post('duplicate/{model}/{id}', [AdminCrudController::class, 'duplicate'])->name('duplicate');
        });
});
