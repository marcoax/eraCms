{{--
    The user message of the Text Revision agent (TextRevisionSection::revise()): the data of the request only,
    the rules being the instructions of admin.text_revision.prompt_instructions. Sent as plain text: use {!! !!}.
    Plain text is encoded so it cannot close its delimiter; the answer is decoded the same way. The markup of a
    wysiwyg is sent as it is, only its <text> tags neutralised: TextRevisionMarkup restricts the answer.
    $text: the operator's text · $html: whether it is the markup of a wysiwyg · $language: the configured name
    of the locale · $locale · $maxLength.
--}}
Language: {!! $language !!} (locale "{!! $locale !!}")
Maximum characters: {!! $maxLength !!}{!! $html ? ' (text only, markup excluded)' : '' !!}

<text>
{!! $html ? preg_replace('#<(/?text)(?=[\s/>])#i', '&lt;$1', $text) : htmlspecialchars($text, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8') !!}
</text>
