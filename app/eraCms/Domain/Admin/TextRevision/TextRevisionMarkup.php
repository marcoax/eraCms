<?php

namespace App\eraCms\Domain\Admin\TextRevision;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Dom\XPath;

/**
 * The markup of a wysiwyg field under Text Revision: the proposal may only use the tags, and per tag
 * the attributes, of the original, and must keep the addresses of its links and images.
 */
final class TextRevisionMarkup
{
    /**
     * New elements removed with their content; any other new element is removed keeping its content.
     */
    private const DROPPED_WITH_CONTENT = ['embed', 'iframe', 'noscript', 'object', 'script', 'style', 'template', 'textarea'];

    /**
     * The text of the markup, tags removed and whitespace collapsed: empty when the field holds only markup.
     */
    public static function text(string $html): string
    {
        $text = self::body($html)->textContent ?? '';

        return trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $text));
    }

    /**
     * The proposal with the tags and attributes the original lacks removed.
     *
     * @throws TextRevisionFailedException When the proposal loses, changes or adds a link or image address.
     */
    public static function restrict(string $original, string $proposal): string
    {
        $source = self::body($original);
        $allowed = [];

        foreach ($source->getElementsByTagName('*') as $element) {
            foreach ($element->getAttributeNames() as $attribute) {
                $allowed[$element->localName][$attribute] = true;
            }

            $allowed[$element->localName] ??= [];
        }

        $body = self::body($proposal);

        foreach (iterator_to_array($body->getElementsByTagName('*')) as $element) {
            if (! $element->isConnected) {
                continue;
            }

            if (! isset($allowed[$element->localName])) {
                in_array($element->localName, self::DROPPED_WITH_CONTENT, true)
                    ? $element->remove()
                    : $element->replaceWith(...iterator_to_array($element->childNodes));

                continue;
            }

            foreach ($element->getAttributeNames() as $attribute) {
                if (! isset($allowed[$element->localName][$attribute])) {
                    $element->removeAttribute($attribute);
                }
            }
        }

        if (self::comments($source) === []) {
            foreach (self::comments($body) as $comment) {
                $comment->parentNode?->removeChild($comment);
            }
        }

        if (self::addresses($body) !== self::addresses($source)) {
            throw new TextRevisionFailedException('The proposal does not keep the links and images of the original.');
        }

        return trim($body->innerHTML);
    }

    private static function body(string $html): Element
    {
        $document = HTMLDocument::createFromString('<!DOCTYPE html><body>'.$html.'</body>', LIBXML_NOERROR, 'UTF-8');

        return $document->body ?? $document->createElement('body');
    }

    /**
     * The `href` of every link and `src` of every image, sorted.
     *
     * @return list<string>
     */
    private static function addresses(Element $body): array
    {
        $addresses = [];

        foreach ($body->querySelectorAll('a[href], img[src]') as $element) {
            $addresses[] = $element->localName === 'a' ? 'a '.$element->getAttribute('href') : 'img '.$element->getAttribute('src');
        }

        sort($addresses);

        return $addresses;
    }

    /**
     * @return list<Node>
     */
    private static function comments(Element $body): array
    {
        return iterator_to_array(new XPath($body->ownerDocument)->query('.//comment()', $body), false);
    }
}
