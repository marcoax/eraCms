<?php

namespace App\eraCms\Domain\Media\Action;

use App\eraCms\Tools\Media\ImageStorage;
use App\Models\Media;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class DeleteMediaFromDisk
{
    private Media $media;

    private $storage;

    private string $disk = 'media';

    private string $path;

    protected bool $log;

    public function __construct(Media $media, $log = true)
    {
        $this->media = $media;
        $this->init()->resolvePath();
        $this->log = $log;
    }

    public function execute()
    {
        return $this->delete();
    }

    protected function init(): static
    {
        $this->disk = ($this->media->disk) ? $this->media->disk : $this->disk;
        $this->storage = Storage::disk($this->disk);

        return $this;
    }

    public function delete()
    {
        if ($this->storage->exists($this->path)) {
            $this->logDelete();

            if ($deleted = $this->storage->delete($this->path)) {
                $this->purgeImageVariants();
            }

            return $deleted;
        }

        return false;
    }

    /**
     * Cached variants must not outlive their original.
     */
    protected function purgeImageVariants(): void
    {
        if ($this->media->collection_name === 'images') {
            ImageStorage::fromConfig()->purgeVariants($this->media->file_name);
        }
    }

    protected function resolvePath(): static
    {
        $this->path = $this->media->collection_name.'/'.$this->media->file_name;

        return $this;
    }

    protected function logDelete(): void
    {
        if (auth_user('admin') && $this->log) {
            Log::info('Delete media by:', ['user_id' => auth_user('admin')->id, 'media' => $this->media]);
        }
    }
}
