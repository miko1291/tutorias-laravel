<?php

namespace App\Support;

use DOMDocument;
use DOMNode;

final class RichTextSanitizer
{
    private const ALLOWED_TAGS = ['p', 'div', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'h3', 'blockquote'];

    private const DROP_CONTENT_TAGS = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math'];

    public static function clean(?string $html): string
    {
        $html = trim($html ?? '');
        if ($html === '') {
            return '';
        }

        if (! preg_match('/<\s*\/?\s*[a-z][^>]*>/i', $html)) {
            $plainText = htmlspecialchars($html, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
            return '<p>'.nl2br($plainText, false).'</p>';
        }

        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument('1.0', 'UTF-8');
        $document->loadHTML('<!doctype html><html><head><meta charset="UTF-8"></head><body><div id="rich-text-root">'.$html.'</div></body></html>', LIBXML_HTML_NODEFDTD);
        $root = $document->getElementById('rich-text-root');
        $clean = $root ? self::cleanChildren($root) : '';
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return trim($clean);
    }

    private static function cleanChildren(DOMNode $parent): string
    {
        $clean = '';
        foreach ($parent->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $clean .= htmlspecialchars($child->nodeValue ?? '', ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
                continue;
            }

            if ($child->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }

            $tag = strtolower($child->nodeName);
            if (in_array($tag, self::DROP_CONTENT_TAGS, true)) {
                continue;
            }

            $content = self::cleanChildren($child);
            if ($tag === 'br') {
                $clean .= '<br>';
            } elseif (in_array($tag, self::ALLOWED_TAGS, true)) {
                $clean .= '<'.$tag.'>'.$content.'</'.$tag.'>';
            } else {
                $clean .= $content;
            }
        }

        return $clean;
    }
}
