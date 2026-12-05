<?php

namespace App\eraCms\Admin\FormProcessing;

use App\eraCms\Admin\Dictionary\UploadDestination;
use App\eraCms\Tools\Media\CroppedImageUpload;
use App\eraCms\Tools\Media\MediaFileUpload;
use Illuminate\Http\UploadedFile;

final readonly class AdminMediaProcessor
{
    public function __construct(private AdminFormWriteContext $context) {}

    public function uploadMedia(): void
    {
        $formUploads = $this->context->fieldSpecs
            ->where('type', 'media')
            ->filter(fn (array $spec): bool => UploadDestination::of($spec) === UploadDestination::Form);

        foreach ($formUploads->all() as $field => $spec) {
            $disk = data_get($spec, 'disk', '');
            $folder = data_get($spec, 'folder', '');

            if ($this->context->isTranslatedAttribute($field)) {
                foreach ($this->context->localeCodes() as $locale) {
                    $this->storeTranslatedFile($field, $disk, $folder, $locale);
                }

                continue;
            }

            isset($spec['cropper'])
                ? $this->storeCroppedFile($field, $disk, $folder)
                : $this->storeFile($field, $disk, $folder);
        }
    }

    private function storeFile(string $field, string $disk, string $folder): void
    {
        $model = $this->context->model;
        $uploaded = $this->storeUpload($field, $disk, $folder);

        $model->$field = $uploaded ?: $model->$field;
    }

    private function storeTranslatedFile(string $field, string $disk, string $folder, string $locale): void
    {
        // Assigned even when nothing was uploaded: the write marks the new translation dirty,
        // which is what gives every locale its row.
        $translation = $this->context->model->translateOrNew($locale);
        $uploaded = $this->storeUpload($this->context->localizedField($field, $locale), $disk, $folder);

        $translation->$field = $uploaded ?: $translation->$field;
    }

    private function storeUpload(string $field, string $disk, string $folder): ?string
    {
        $file = $this->context->request->file($field);

        if (! $file instanceof UploadedFile) {
            return null;
        }

        return (new MediaFileUpload)->store($file, $disk, $folder)['fullName'];
    }

    private function storeCroppedFile(string $field, string $disk, string $folder): void
    {
        $request = $this->context->request;
        $data = $request->$field;

        if (! $data) {
            return;
        }

        $model = $this->context->model;
        $cropperConfig = collect(data_get($this->context->fieldSpec($field), 'cropper'));

        $file = (new CroppedImageUpload)->store(
            $data,
            $request->{$field.'-filename'},
            $cropperConfig,
            $disk ?: 'media',
            $folder ?: 'images',
        );

        $model->$field = $file['fullName'] ?: $model->$field;
    }
}
