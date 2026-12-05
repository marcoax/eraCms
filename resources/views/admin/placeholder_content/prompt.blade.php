{{--
    The user message of the AI Placeholder Content provider (AiPlaceholderContentProvider): the data of the request only,
    the rules being the instructions of admin.placeholder_content.prompt_instructions. Sent as plain text: use {!! !!}.
    The texts the operator already wrote ($request->written) arrive as plain text, already cut.
    Encode angle brackets in content blocks so decoded text cannot close their delimiters.
    $request: PlaceholderContentRequest · $marker: the configured marker · $languages: locale to its configured name.
--}}
Site name: {!! $request->siteName !!}
Content type: {!! $request->contentType !!}
Marker: {!! $marker !!}
@if ($request->activity !== '')

<site_activity>
{!! str_replace(['<', '>'], ['&lt;', '&gt;'], $request->activity) !!}
</site_activity>
@endif
@if ($request->written !== [])

<page_content>
@foreach ($request->written as $locale => $texts)
Language: {!! $languages[$locale] ?? $locale !!} (locale "{!! $locale !!}")
@foreach ($texts as $field => $text)
- {!! $field !!}: {!! str_replace(['<', '>'], ['&lt;', '&gt;'], $text) !!}
@endforeach
@endforeach
</page_content>
@endif
@foreach ($request->fields as $locale => $fields)

Language: {!! $languages[$locale] ?? $locale !!} (locale "{!! $locale !!}")
@foreach ($fields as $field)
@if ($field->isLong)
- {!! $field->name !!}: long {!! $field->isHtml ? 'HTML' : 'plain' !!} text, about {!! $field->size->words() !!} words
@else
- {!! $field->name !!}: short plain text, at most {!! $field->maxLength !!} characters
@endif
@endforeach
@endforeach
