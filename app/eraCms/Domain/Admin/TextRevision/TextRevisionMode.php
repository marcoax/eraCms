<?php

namespace App\eraCms\Domain\Admin\TextRevision;

/**
 * What a Text Revision may change: `Grammar` only spelling, grammar and punctuation,
 * `Improve` also the wording, for clarity and style.
 */
enum TextRevisionMode: string
{
    case Grammar = 'grammar';
    case Improve = 'improve';
}
