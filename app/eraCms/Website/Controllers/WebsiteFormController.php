<?php

namespace App\eraCms\Website\Controllers;

use App\eraCms\Domain\Contact\Action\NewContactAction;
use App\eraCms\Website\Requests\WebsiteFormRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class WebsiteFormController extends Controller
{
    public function getContactUsForm(WebsiteFormRequest $request): RedirectResponse
    {
        $validated = $request->safe();
        new NewContactAction()->handle($validated->all());
        session()->flash('success', trans('website.message.contact_feedback'));

        return back();
    }
}
