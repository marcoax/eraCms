<?php

namespace App\eraCms\Domain\Newsletter\Action;

use App\eraCms\Domain\Newsletter\Contract\SubscribesNewsletter;
use App\Models\Newsletter;
use Illuminate\Support\Facades\Validator;

class SubscribeNewsletterAction extends SubscribeNewsletter implements SubscribesNewsletter
{
    public function execute($attributes): mixed
    {
        $validator = Validator::make($attributes->all(), $attributes->rules());
        $this->addLocale();
        $validated = $validator->safe()->merge($this->attributes_bag);

        return Newsletter::create($validated->all());
    }
}
