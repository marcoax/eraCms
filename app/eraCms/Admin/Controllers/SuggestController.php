<?php

namespace App\eraCms\Admin\Controllers;

use App\eraCms\Admin\Requests\SuggestFormRequest;
use App\eraCms\Domain\Admin\AdminSuggestField;
use App\eraCms\Domain\Admin\Service\SuggestSearcher;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class SuggestController extends Controller
{
    public function __construct(private readonly SuggestSearcher $searcher) {}

    public function __invoke(SuggestFormRequest $request): JsonResponse
    {
        $field = AdminSuggestField::resolve(
            section: $request->string('section')->toString(),
            field: $request->string('field')->toString(),
        );

        if ($field === null) {
            throw new NotFoundHttpException('Unknown suggest field.');
        }

        return response()->json(
            $this->searcher->search($field, $request->string('q')->toString())
        );
    }
}
