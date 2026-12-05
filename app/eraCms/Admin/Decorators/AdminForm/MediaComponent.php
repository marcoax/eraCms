<?php

namespace App\eraCms\Admin\Decorators\AdminForm;

use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\View\ComponentAttributeBag;
use Symfony\Component\Mime\MimeTypes;

class MediaComponent extends AdminFormBaseComponent
{
    public function render($key, mixed $value = ''): Factory|View|\Illuminate\View\View
    {
        if ($this->isCropper()) {
            return view('admin.inputs.cropper', ['properties' => $this->property, 'key' => $key, 'accept' => $this->filePondAccept(), 'control' => $this->uploadAttributes()]);
        }

        return view('admin.inputs.file', ['properties' => $this->property, 'key' => $key, 'value' => $value, 'model' => $this->model, 'accept' => $this->filePondAccept(), 'control' => $this->uploadAttributes()]);
    }

    public function isCropper(): bool
    {
        return isset($this->property['cropper']);
    }

    /**
     * The dropzone replaces the file input and names it after its own drop text,
     * so the input carries the field label for the dropzone to keep. It keeps its
     * own id: the dropzone moves that id to its wrapper, which a label cannot point at.
     */
    private function uploadAttributes(): ComponentAttributeBag
    {
        return $this->controlAttributes()->except('id')->merge(['aria-labelledby' => data_get($this->property, 'label_id')]);
    }

    /** FilePond validates MIME types, while the field spec also supports native accept extensions. */
    private function filePondAccept(): string
    {
        return collect(explode(',', data_get($this->property, 'accept', '')))
            ->map(fn (string $type): string => trim($type))
            ->filter()
            ->flatMap(fn (string $type): array => str_starts_with($type, '.')
                ? MimeTypes::getDefault()->getMimeTypes(substr($type, 1))
                : [$type])
            ->unique()
            ->implode(',');
    }
}
