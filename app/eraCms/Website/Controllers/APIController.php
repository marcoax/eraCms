<?php

namespace App\eraCms\Website\Controllers;

use App\eraCms\Api\Support\JsonApiResponse;
use App\eraCms\Domain\Newsletter\Action\NotifyNewSubscriberAction;
use App\eraCms\Domain\Newsletter\Contract\SubscribesNewsletter;
use App\eraCms\Website\Requests\AjaxFormRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class APIController extends Controller
{
    use JsonApiResponse;

    public function subscribeNewsletter(AjaxFormRequest $request, SubscribesNewsletter $subscribeNewsletter): JsonResponse
    {
        $newsletter = $subscribeNewsletter->execute($request);
        if ($newsletter) {
            new NotifyNewSubscriberAction($newsletter)->execute();
        }

        return $this->responseWithSuccess(__('website.mail_message.subscribe_newsletter_feedback'));
    }
}
