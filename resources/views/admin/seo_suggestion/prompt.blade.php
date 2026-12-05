{{--
    The user message of the AI SEO Suggestion provider (AiSeoSuggestionProvider): the data of the request only,
    the rules being the instructions of admin.seo_suggestion.prompt_instructions. Sent as plain text:
    use {!! !!}, since {{ }} would HTML-escape the page content.
    $request: SeoSuggestionRequest · $language: the configured name of $request->locale.
--}}
Site name: {!! $request->siteName !!}
Content type: {!! $request->contentType !!}
Language: {!! $language !!} (locale "{!! $request->locale !!}")
Selected tone: {!! $request->tone !!}
@if ($request->guidelines !== '')

<site_guidelines>
{!! $request->guidelines !!}
</site_guidelines>
@endif
Title max length: {!! $request->titleMaxLength !!} characters
Description max length: {!! $request->descriptionMaxLength !!} characters
@if ($request->avoid !== [])

Options already shown:
<shown_options>
@foreach ($request->avoid as $option)
- Title: {!! $option['title'] !!} | Description: {!! $option['description'] !!}
@endforeach
</shown_options>
@endif

<page_content>
@foreach ($request->sources as $field => $text)
- {!! $field !!}: {!! $text !!}
@endforeach
</page_content>
