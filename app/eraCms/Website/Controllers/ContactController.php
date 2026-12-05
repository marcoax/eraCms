<?php

namespace App\eraCms\Website\Controllers;

use App\eraCms\Domain\Contact\ContactViewModel;
use App\Http\Controllers\Controller;

class ContactController extends Controller
{
    public function __invoke()
    {
        return new ContactViewModel()->handle('contacts');
    }
}
