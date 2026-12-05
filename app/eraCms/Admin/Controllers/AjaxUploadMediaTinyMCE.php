<?php

namespace App\eraCms\Admin\Controllers;

use App\eraCms\Admin\Requests\StoreTinyMceMediaRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AjaxUploadMediaTinyMCE extends Controller
{
    public function __invoke(StoreTinyMceMediaRequest $request): JsonResponse
    {
        $extension = $request->file('file')->extension();
        $filePath = $request->file('file')->storeAs('tinymce', Str::random(20).'.'.$extension, 'images');
        $storage = Storage::disk('images');

        return response()->json([
            'location' => $storage->url($filePath),
        ]);
    }
}
