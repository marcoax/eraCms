<?php

namespace App\eraCms\Admin;

use App\eraCms\Admin\Contracts\HasFieldSpec;
use App\eraCms\Admin\FormProcessing\AdminFieldCaster;
use App\eraCms\Admin\FormProcessing\AdminFormWriteContext;
use App\eraCms\Admin\FormProcessing\AdminMediaProcessor;
use App\eraCms\Admin\FormProcessing\AdminRelationsSaver;
use App\eraCms\Admin\FormProcessing\AdminSlugAssigner;
use App\eraCms\Admin\FormProcessing\AdminTranslationWriter;
use App\eraCms\Admin\FormProcessing\AdminUserTracker;
use App\eraCms\Tools\Contracts\ClearsCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

readonly class AdminFormFieldsProcessor
{
    public function __construct(private Request $request) {}

    public function requestFieldHandler(Model&HasFieldSpec $model): void
    {
        $context = AdminFormWriteContext::for($this->request, $model);

        (new AdminFieldCaster($context))->castSubmittedFields();
        (new AdminSlugAssigner($context))->assignSlugs();
        (new AdminUserTracker($context))->trackAuthor();
        (new AdminMediaProcessor($context))->uploadMedia();

        $model->getConnection()->transaction(function () use ($model, $context): void {
            $model->save();

            (new AdminRelationsSaver($context))->saveRelations();

            (new AdminTranslationWriter($context))->writeTranslations();
        });

        if ($model instanceof ClearsCache) {
            $model->clearCache();
        }
    }
}
