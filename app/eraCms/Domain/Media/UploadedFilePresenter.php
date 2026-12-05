<?php

namespace App\eraCms\Domain\Media;

use App\eraCms\Admin\Dictionary\FormInputType;

trait UploadedFilePresenter
{
    /**
     * The public URL of the file an upload field stored on this record (R10), or
     * null when the field is empty. File uploads live on the disk and folder the
     * field declares, as the admin list serves them; document uploads under the
     * document repository, as getDocUrl() serves `doc`.
     *
     * @param  array<string, mixed>  $field  the field's spec from getFieldSpec()
     */
    public function uploadedFileUrl(string $key, array $field): ?string
    {
        $file = $this->getAttribute($key);

        if (! is_string($file) || $file === '') {
            return null;
        }

        $folder = (string) ($field['folder'] ?? '');

        if (($field['type'] ?? null) === FormInputType::FILEUPLOAD->value) {
            return ma_get_file_from_storage($file, (string) ($field['disk'] ?? ''), $folder);
        }

        return ma_get_doc_from_repository($folder !== '' ? $folder.'/'.$file : $file);
    }
}
