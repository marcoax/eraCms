<?php

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Domain\Admin\AdminSectionContext;
use App\eraCms\Tools\AdminUrl;
use App\eraCms\Tools\Media\ImageGenerator;
use App\eraCms\Tools\Media\ImageVariantRequest;
use App\eraCms\Tools\Media\MediaUploadConstraints;
use App\Models\Article;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

function get_locale(): string
{
    return LaravelLocalization::getCurrentLocale();
}

/**
 * The absolute URL for `$url`, prefixed with `$locale`.
 *
 * The locale defaults to the one being browsed, so callers that build a link for
 * a different language must pass it: the prefix and the path segments have to
 * agree, or the URL points at a page that does not resolve.
 *
 * A null or empty path is the home page of that locale, which is what a content
 * without a translation for it falls back to.
 */
function url_locale(?string $url, ?string $locale = null): false|string
{
    return LaravelLocalization::getLocalizedURL($locale ?: get_locale(), URL::to((string) $url));
}

function page_permalink_by_id($page_id, $locale = '')
{
    return Article::getPermalinkById($page_id, $locale);
}

/**
 * The absolute URL of a media file, built on APP_URL.
 *
 * Media never go through asset(): ASSET_URL is for the build and may be relative
 * (`/`), while a media URL leaves the page — API payloads, e-mails, meta tags —
 * and has to be the same whoever asks, request or queue. `$path` is relative to
 * the document root, so it already carries the ASSET_PUBLIC_PATH prefix where
 * public/ is not the document root; a disk URL that is already absolute is kept.
 */
function era_media_url(string $path): string
{
    if (URL::isValidUrl($path)) {
        return $path;
    }

    return rtrim((string) config('app.url'), '/').'/'.trim($path, '/');
}

function ma_get_doc_path_from_repository($doc): string
{
    $path = config('eraCms.admin.path.doc_repository');

    return public_path($path.$doc);
}

function ma_get_doc_from_repository($doc): string
{
    $path = config('eraCms.admin.path.doc_repository');

    return era_media_url($path.$doc);
}
function ma_get_video_from_repository($doc): string
{
    $path = config('eraCms.admin.path.video_repository');

    return era_media_url($path.$doc);
}

/**
 * Filesystem location of an asset whose configured path may already carry the
 * ASSET_PUBLIC_PATH prefix (hostings where public/ is not the document root).
 */
function ma_public_asset_path(string $relative): string
{
    $prefix = trim((string) config('eraCms.admin.path.assets'), '/');

    return public_path($prefix !== '' ? Str::after($relative, $prefix.'/') : $relative);
}

function ma_get_image_path_from_repository($img, bool $absolute = true): string
{
    $path = config('eraCms.admin.path.img_repository');
    if (file_exists(ma_public_asset_path($path.$img))) {
        return $absolute ? era_media_url($path.$img) : $path.$img;
    } else {
        return $absolute ? era_media_url($path.'placeholder.png') : $path.'placeholder.png';
    }
}

function ma_get_image_from_repository($img, $folder = '', bool $absolute = true): string
{
    $imgPath = ($folder) ? $folder.'/'.$img : $img;

    return ma_get_image_path_from_repository($imgPath, $absolute);
}

function era_image_url(?string $src, array $args = [], ?string $folder = ''): string
{
    return era_media_url(app(ImageGenerator::class)->url(
        (string) $src,
        ImageVariantRequest::fromLegacyArgs($args),
        (string) $folder,
    ));
}

function ma_get_image_on_the_fly($asset, $w, $h, string $type = 'jpg'): ?string
{
    if ($asset == '') {
        return null;
    }

    return app(ImageGenerator::class)->dataUri((string) $asset, ImageVariantRequest::fromLegacyArgs([
        'w' => $w,
        'h' => $h,
        'c' => 'cover',
        'format' => $type,
    ]));
}

function ma_get_image_on_the_fly_cached($asset, $w, $h, string $type = 'jpg', int $fit = 1): string
{
    return app(ImageGenerator::class)->dataUri((string) $asset, ImageVariantRequest::fromLegacyArgs([
        'w' => $w,
        'h' => $h,
        'c' => ($fit == 1) ? 'fill' : 'cover',
        'format' => $type,
    ]));
}

function is_image($mimeType): bool
{
    return Str::startsWith($mimeType, 'image/');
}

function ma_get_upload_from_repository($doc): string
{
    $path = config('eraCms.admin.path.user_upload');

    return era_media_url($path.$doc);
}

/**
 * @param  array<array-key, mixed>  $validation
 * @return array{drop: string, browse: string, extensions: list<string>, hint: string, photo: string, error: string}
 */
function admin_upload_texts(MediaUploadConstraints $policy, string $hint = '', array $validation = []): array
{
    return [
        'drop' => __('admin.media.drop_files'),
        'browse' => __('admin.media.browse'),
        'extensions' => $policy->extensions($validation),
        'hint' => $hint,
        'photo' => $policy->acceptsImages($validation) ? __('admin.media.take_photos') : '',
        'error' => __('js.generic_error_occurred'),
    ];
}

function image_upload_accept(): string
{
    return MediaUploadConstraints::images()->accept();
}

function admin_resolve_path(): string
{
    return (new AdminUrl)->basePath();
}

function admin_resolve_route($segment): string
{
    return (new AdminUrl)->action($segment);
}

/**
 * The query string parameters configured for the admin section of the current request.
 *
 * Empty when the request does not resolve to a configured section, as on the
 * dashboard, the login screen and any route without a `section` parameter.
 *
 * @return array<int, string>
 */
function admin_list_query_string_parameters(): array
{
    return AdminSectionContext::fromRoute(request())?->listQueryStringParameters() ?? [];
}

/**
 * The URL of one admin action on the section the caller names, for the pages that
 * already resolved it: a section sharing its model with another keeps its own key.
 *
 * @param  array<int, string>  $extraParameters
 */
function ma_get_admin_section_url(string $segment, string $section, array $extraParameters = [], string|int $id = ''): string
{
    return new AdminUrl()->toSection($segment, $section, $extraParameters, $id);
}

function ma_get_admin_list_url($model, $extraParameters = []): string
{
    return (new AdminUrl)->to('/list', $model, $extraParameters);
}

function ma_get_admin_create_url($model, $extraParameters = []): string
{
    return (new AdminUrl)->to('/create', $model, $extraParameters);
}

function ma_get_admin_edit_url($model, $extraParameters = []): string
{
    return (new AdminUrl)->to('/edit', $model, $extraParameters, id: $model?->id ?? '');
}

function ma_get_admin_edit_file_manager_url($model): string
{
    $path = admin_resolve_route('/api/file-manager/edit');

    if ((! is_object($model))) {
        $modelName = strtolower($model);

        return URL::to($path.'/'.Str::plural($modelName));
    }

    $modelName = strtolower(class_basename($model));

    return URL::to($path.'/'.$model->id);
}

function ma_get_admin_delete_url($model, $extraParameters = []): string
{
    return new AdminUrl()->to('/api/delete', $model, $extraParameters, id: $model->id);
}

function ma_get_admin_impersonate_url(Model $model): string
{
    $path = admin_resolve_route('/impersonate');
    $modelName = strtolower(class_basename($model));

    return URL::to($path.'/'.Str::plural($modelName).'/'.$model->getKey());
}

/**
 * The website URL an operator previews from the administration.
 *
 * The locale is the content's, not the operator's: the ordinary fields of an
 * edit form hold the default locale, while `App::getLocale()` follows the
 * language the panel itself is displayed in.
 */
function ma_get_admin_preview_url(Model $model, ?string $locale = null): string
{
    $locale ??= config('app.locale');

    if (method_exists($model, 'getPermalink')) {
        return $model->getPermalink($locale);
    }

    $modelName = strtolower(class_basename($model));
    $slug = (string) $model->getAttribute('slug');
    $resourcePath = ($modelName != 'article') ? Str::plural($modelName).'/'.$slug : $slug;

    return (string) url_locale($resourcePath, $locale);
}

function ma_get_admin_copy_url($model, $extraParameters = []): string
{
    return (new AdminUrl)->to('/duplicate', $model, $extraParameters, id: $model->id);
}

function ma_sluggy($stringa, $separator = '-', $locale = '')
{
    $locale = ($locale) ?: app()->getLocale();
    if ($locale == 'zh') {
        return $stringa;
    }

    return Slugify::slugify($stringa, $separator);
}

function ma_get_file_from_storage($file, $disk = '', $folder = ''): string
{
    if ($disk) {
        $storage = Storage::disk($disk);
    } else {
        $storage = Storage::disk('media');
    }
    if ($folder) {
        $image = era_media_url($storage->url($folder.'/'.$file));
    } else {
        $image = era_media_url($storage->url('images/'.$file));
    }

    return $image;
}

function getModelFromString(string $model): Model
{
    $namespace = (string) config('eraCms.admin.option.model');
    $modelClass = str_starts_with($model, $namespace)
        ? $model
        : $namespace.ucfirst($model);

    if (! is_subclass_of($modelClass, Model::class)) {
        throw new InvalidArgumentException("Invalid model [{$model}].");
    }

    return app($modelClass);
}

function getAdminModelFromString(string $model): Model&HasFieldSpec
{
    $item = getModelFromString($model);

    if (! $item instanceof HasFieldSpec) {
        throw new InvalidArgumentException("Model [{$model}] declares no field spec.");
    }

    return $item;
}
