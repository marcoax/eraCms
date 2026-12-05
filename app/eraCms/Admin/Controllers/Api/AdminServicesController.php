<?php

namespace App\eraCms\Admin\Controllers\Api;

use App\eraCms\Admin\DashBoardComponent;
use App\eraCms\Admin\NavBarComponent;
use App\eraCms\Admin\Requests\GeneratorFormRequest;
use App\eraCms\Admin\Requests\PlaceholderContentFormRequest;
use App\eraCms\Admin\Requests\SeoSuggestionFormRequest;
use App\eraCms\Admin\Requests\TextRevisionFormRequest;
use App\eraCms\Api\Support\JsonApiResponse;
use App\eraCms\Domain\Admin\AdminGeneratedField;
use App\eraCms\Domain\Admin\PlaceholderContent\Contracts\PlaceholderContentProvider;
use App\eraCms\Domain\Admin\PlaceholderContent\LocalPlaceholderContentProvider;
use App\eraCms\Domain\Admin\PlaceholderContent\PlaceholderContentFailedException;
use App\eraCms\Domain\Admin\PlaceholderContent\PlaceholderContentSection;
use App\eraCms\Domain\Admin\PlaceholderContent\PlaceholderContentSize;
use App\eraCms\Domain\Admin\Resource\AdminSectionResource;
use App\eraCms\Domain\Admin\SeoSuggestion\Contracts\SeoSuggestionProvider;
use App\eraCms\Domain\Admin\SeoSuggestion\SeoGuidelines;
use App\eraCms\Domain\Admin\SeoSuggestion\SeoSuggestionFailedException;
use App\eraCms\Domain\Admin\SeoSuggestion\SeoSuggestionRequest;
use App\eraCms\Domain\Admin\SeoSuggestion\SeoSuggestionSection;
use App\eraCms\Domain\Admin\TextRevision\TextRevisionFailedException;
use App\eraCms\Domain\Admin\TextRevision\TextRevisionMode;
use App\eraCms\Domain\Admin\TextRevision\TextRevisionSection;
use App\eraCms\Tools\Ai\AiGenerator;
use App\eraCms\Tools\CodeGeneratorHelper;
use App\eraCms\Translatable\TranslatedField;
use App\Models\Domain;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class AdminServicesController
{
    use JsonApiResponse;

    public function dashboard(Request $request): JsonResponse
    {
        $items = (new DashBoardComponent($request))->getData();

        return $this->setData($items)->responseWithSuccess();
    }

    public function navbar(Request $request): JsonResponse
    {
        $items = (new NavBarComponent($request))->getData();

        return $this->setData($items)->responseWithSuccess();
    }

    public function sections(): JsonResponse
    {
        $items = AdminSectionResource::collection(Domain::byDomain('context')->get());

        return $this->setData($items)->responseWithSuccess();
    }

    public function generator(GeneratorFormRequest $request): JsonResponse
    {
        $field = AdminGeneratedField::resolve(
            section: $request->string('section')->toString(),
            field: $request->string('field')->toString(),
        );

        if ($field === null) {
            throw new NotFoundHttpException('Unknown generated field.');
        }

        $data = (new CodeGeneratorHelper)->handleGenerator($field->recipe, $request->input('value'));

        return $this->setData($data)->responseWithSuccess();
    }

    /**
     * Three SEO Suggestions for one locale, drawn from the current, unsaved form
     * values of the section's configured sources. Empty sources or Placeholder
     * Content stop the request before the provider is called.
     */
    public function seoSuggestion(SeoSuggestionFormRequest $request, SeoSuggestionProvider $provider): JsonResponse
    {
        $section = SeoSuggestionSection::forSection($request->validated('section'))
            ?? throw new NotFoundHttpException('The section offers no SEO Suggestions.');
        $sources = $section->sources($request->validated('sources', []));

        if ($sources->isEmpty()) {
            throw ValidationException::withMessages(['sources' => trans('admin.seo_suggestion.empty_sources')]);
        }

        if ($sources->hasPlaceholderContent()) {
            throw ValidationException::withMessages(['sources' => trans('admin.seo_suggestion.placeholder_content')]);
        }

        try {
            $result = $provider->suggest(new SeoSuggestionRequest(
                sources: $sources->texts,
                locale: $request->validated('locale'),
                avoid: $request->validated('avoid', []),
                titleMaxLength: $section->titleMaxLength(),
                descriptionMaxLength: $section->descriptionMaxLength(),
                siteName: (string) config('eraCms.website.option.app.name'),
                section: $section->context->section,
                contentType: $section->contentType(),
                tone: $request->validated('tone', app(SeoGuidelines::class)->defaultTone()),
                guidelines: app(SeoGuidelines::class)->forSection($section->context->section),
            ));
        } catch (SeoSuggestionFailedException $failure) {
            report($failure);

            return $this->setMsg(trans('admin.seo_suggestion.failed'))
                ->setHttpStatus(Response::HTTP_BAD_GATEWAY)
                ->apiResponse();
        }

        return $this->setData($result->toArray())->responseWithSuccess();
    }

    public function seoNextToFix(Request $request): JsonResponse
    {
        $data = $request->validate([
            'section' => ['required', 'string'],
            'locale' => ['required', 'string', Rule::in(array_keys(TranslatedField::locales()))],
            'recordId' => ['nullable', 'string'],
        ]);
        $section = SeoSuggestionSection::forSection($data['section'])
            ?? throw new NotFoundHttpException('The section offers no SEO Suggestions.');

        return $this->setData($section->nextToFix($data['locale'], $data['recordId'] ?? null, $request))->responseWithSuccess();
    }

    public function seoGuidelines(Request $request, SeoGuidelines $guidelines): JsonResponse
    {
        $data = $request->validate(['section' => ['required', 'string']]);

        return $this->setData($guidelines->settings($data['section']))->responseWithSuccess();
    }

    public function saveSeoGuidelines(Request $request, SeoGuidelines $guidelines): JsonResponse
    {
        $data = $request->validate([
            'section' => ['required', 'string'],
            'guidelines' => ['present', 'nullable', 'string'],
        ]);
        $guidelines->save($data['guidelines'] ?? '');

        return $this->setData($guidelines->settings($data['section']))->responseWithSuccess();
    }

    public function resetSeoGuidelines(Request $request, SeoGuidelines $guidelines): JsonResponse
    {
        $data = $request->validate(['section' => ['required', 'string']]);
        $guidelines->reset();

        return $this->setData($guidelines->settings($data['section']))->responseWithSuccess();
    }

    public function saveSeoDefaultTone(Request $request, SeoGuidelines $guidelines): JsonResponse
    {
        $data = $request->validate([
            'section' => ['required', 'string'],
            'tone' => ['required', 'string', Rule::in(array_keys($guidelines->tones()))],
        ]);
        $guidelines->saveDefaultTone($data['tone']);

        return $this->setData($guidelines->settings($data['section']))->responseWithSuccess();
    }

    /**
     * Placeholder Content for the empty required text fields of the form, in every
     * active locale; nothing is saved and filled fields are left out of the answer.
     * A failure of the AI provider answers 502 with no value at all.
     */
    public function placeholderContent(PlaceholderContentFormRequest $request, PlaceholderContentProvider $provider): JsonResponse
    {
        $section = PlaceholderContentSection::forSection($request->validated('section'));

        if ($section === null || ! $provider->isAvailable()) {
            throw new NotFoundHttpException('The section offers no Placeholder Content.');
        }

        try {
            $values = $section->fill($provider, $request->validated('values', []), PlaceholderContentSize::from($request->validated('size')));
        } catch (PlaceholderContentFailedException $failure) {
            report($failure);

            return $this->setMsg(trans('admin.placeholder_content.failed'))
                ->setHttpStatus(Response::HTTP_BAD_GATEWAY)
                ->apiResponse();
        }

        return $this->setData(['values' => $values])->responseWithSuccess();
    }

    /**
     * One unpublished item of Placeholder Content, always from the local provider:
     * the list dialog calls it once per item, in sequence.
     */
    public function placeholderContentItem(PlaceholderContentFormRequest $request, LocalPlaceholderContentProvider $provider): JsonResponse
    {
        $section = PlaceholderContentSection::forSection($request->validated('section'))
            ?? throw new NotFoundHttpException('The section offers no Placeholder Content.');

        if (! $section->canCreate()) {
            throw new AccessDeniedHttpException('The section does not allow creating items.');
        }

        $item = $section->createItem($provider, PlaceholderContentSize::from($request->validated('size')));

        return $this->setData(['id' => (string) $item->getKey()])->setHttpStatus(Response::HTTP_CREATED)->responseWithSuccess();
    }

    /**
     * The proposal of a Text Revision for one filled text field of the form, in the
     * locale of the field; nothing is saved. A failure of the AI provider, or a proposal the
     * field cannot take, answers 502 with no proposal.
     */
    public function textRevision(TextRevisionFormRequest $request, AiGenerator $ai): JsonResponse
    {
        $section = TextRevisionSection::forSection($request->validated('section'))
            ?? throw new NotFoundHttpException('The section offers no Text Revision.');
        $field = $section->field($request->validated('field'));

        if ($field === null) {
            throw ValidationException::withMessages(['field' => trans('admin.text_revision.unknown_field')]);
        }

        $length = $section->textLength($field, $request->validated('text'));

        if ($length === 0) {
            throw ValidationException::withMessages(['text' => trans('admin.text_revision.no_text')]);
        }

        if ($length > $field['maxLength']) {
            throw ValidationException::withMessages(['text' => trans('admin.text_revision.too_long', ['max' => $field['maxLength']])]);
        }

        try {
            $proposal = $section->revise($ai, $field, TextRevisionMode::from($request->validated('mode')), $request->validated('text'));
        } catch (TextRevisionFailedException $failure) {
            report($failure);

            return $this->setMsg(trans('admin.text_revision.failed'))
                ->setHttpStatus(Response::HTTP_BAD_GATEWAY)
                ->apiResponse();
        }

        return $this->setData(['proposal' => $proposal])->responseWithSuccess();
    }
}
