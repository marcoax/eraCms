<?php

namespace App\eraCms\Admin\Helpers;

use App\ActionTracker;
use Illuminate\Database\Eloquent\Model;

trait Trackerable
{
    protected $value;

    protected $model;

    protected $original;

    public static function bootTrackerableTrait()
    {
        static::created(function ($item) {});
    }

    public function modelTracker(Model $model)
    {
        $this->model = $model;
        $this->original = $this->model->getOriginal();

        if (! isset($this->model->trackerable)) {
            return;
        }
        foreach ($this->model->trackerable as $attribute) {
            if ($this->isChanged($attribute)) {
                $this->saveChange($attribute);
            }
        }
    }

    protected function isChanged($attribute)
    {
        return $this->original[$attribute] != $this->model->$attribute;
    }

    protected function saveChange($attribute)
    {
        $action = new ActionTracker;
        $action->title = $attribute;
        $action->action = 'update';
        $action->oldvalue = $this->original[$attribute];
        $action->newvalue = $this->model->$attribute;
        $action->created_by = auth('admin')->user()->id;
        $this->model->actiontracker()->save($action);
    }
}
