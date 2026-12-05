<?php

namespace Tests\Unit\Core;

use App\eraCms\Tools\StringHelper;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MapCollectionTest extends TestCase
{
    #[Test]
    public function highlights_every_occurrence_of_the_requested_words(): void
    {
        $sentence = 'La casa è bella. La mia abitazione è a roma casa';
        $highlight_words = ['casa', 'abitazione'];

        $highlighted_sentence = StringHelper::highlightMultiKeywordsInString(sentence: $sentence, highlight_words: $highlight_words);

        $this->assertSame(
            'La <mark>casa</mark> è bella. La mia <mark>abitazione</mark> è a roma <mark>casa</mark>',
            $highlighted_sentence
        );
    }

    /**
     * A word carrying regular expression characters is quoted, so it neither breaks
     * the pattern nor stops the remaining words from being highlighted. The word
     * itself stays untouched: `\b` requires a word character on the boundary.
     */
    #[Test]
    public function a_word_carrying_regular_expression_characters_leaves_the_sentence_intact(): void
    {
        $highlighted_sentence = StringHelper::highlightMultiKeywordsInString(
            sentence: 'Sconto (50%) sulla casa',
            highlight_words: ['(50%)', 'casa']
        );

        $this->assertSame('Sconto (50%) sulla <mark>casa</mark>', $highlighted_sentence);
    }

    #[Test]
    public function an_empty_word_list_leaves_the_sentence_untouched(): void
    {
        $this->assertSame(
            'La casa è bella',
            StringHelper::highlightMultiKeywordsInString(sentence: 'La casa è bella', highlight_words: [])
        );
    }
}
