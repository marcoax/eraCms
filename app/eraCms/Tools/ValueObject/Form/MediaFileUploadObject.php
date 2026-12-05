<?php

namespace App\eraCms\Tools\ValueObject\Form;

use App\eraCms\Admin\Dictionary\FormInputType;
use App\eraCms\Admin\Dictionary\MediaType;
use App\eraCms\Tools\Media\MediaUploadConstraints;
use App\eraCms\Tools\ValueObject\MediaDisk;

class MediaFileUploadObject extends DataFormObject implements FormObjectContract
{
    public string $type;

    public bool $required;

    public int $hidden;

    public string $label;

    public string $placeholder;

    public int $display;

    public string $lang;

    public string $extraMsg;

    public string $hint;

    public string|float|int $default_value;

    public string $mediaType;

    public string $disk;

    public ?string $folder;

    public array $validation;

    public string $accept;

    /** @var array{drop: string, browse: string, extensions: list<string>, hint: string, photo: string, error: string} */
    public array $uploadTexts;

    /**
     * @throws \Exception
     */
    public function __construct(
        bool $required = false,
        int $hidden = 0,
        string $label = '',
        int $display = 1,
        string $lang = '',
        string $extraMsg = '',
        string $hint = '',
        string $default_value = '',
        ?string $mediaType = null,
        string $disk = '',
        ?string $folder = null,
        array $validation = [],
        string $accept = '',
        ?MediaUploadConstraints $policy = null,
    ) {
        $this->type = FormInputType::value(FormInputType::FILEUPLOAD);
        $this->required = $required;
        $this->hidden = $hidden;
        $this->label = $label ?: trans('admin.label.image');
        $this->display = $display;
        $this->lang = $lang;
        $this->extraMsg = $extraMsg;
        $this->hint = $hint;
        $this->default_value = $default_value;
        $this->mediaType = $mediaType ?? MediaType::Image->value;
        $this->disk = $disk;
        $this->folder = $folder;
        $this->validation = $validation;
        $this->accept = $accept;
        $this->initMedia($policy);
    }

    /**
     * @throws \Exception
     */
    private function initMedia(?MediaUploadConstraints $policy): void
    {
        $this->setDisk();

        $policy ??= MediaUploadConstraints::forMediaType($this->mediaType);
        $this->accept = $this->accept ?: $policy->accept();
        $this->validation = $this->validation ?: $policy->validationRules();
        $this->uploadTexts = admin_upload_texts($policy, $this->hint);
    }

    /**
     * @throws \Exception
     */
    private function setDisk(): void
    {
        if (! $this->disk) {
            $this->disk = MediaDisk::fromString($this->mediaType)->value;
        }
    }
}
