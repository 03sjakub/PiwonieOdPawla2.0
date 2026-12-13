<?php

namespace App\Helpers;

class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup',
        'ol', 'ul', 'li', 'h1', 'h2', 'h3', 'blockquote', 'pre', 'a', 'span',
    ];

    private const DROPPED_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed', 'template', 'noscript',
        'svg', 'math', 'form', 'input', 'button', 'textarea', 'select', 'link', 'meta',
    ];

    public static function clean(?string $html): string
    {
        $html = (string) $html;

        if (trim($html) === '') {
            return '';
        }

        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="UTF-8"><div id="sanitizer-root">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('sanitizer-root');

        if (!$root) {
            return htmlspecialchars($html, ENT_QUOTES, 'UTF-8');
        }

        self::normalizeLists($document, $root);
        self::cleanChildren($root);

        $result = '';

        foreach ($root->childNodes as $child) {
            $result .= $document->saveHTML($child);
        }

        return $result;
    }

    private static function cleanChildren(\DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof \DOMText) {
                continue;
            }

            if (!$child instanceof \DOMElement) {
                $node->removeChild($child);
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROPPED_TAGS, true) || self::hasClass($child, 'ql-ui')) {
                $node->removeChild($child);
                continue;
            }

            self::cleanChildren($child);

            if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }

                $node->removeChild($child);
                continue;
            }

            self::cleanAttributes($child, $tag);
        }
    }

    private static function hasClass(\DOMElement $element, string $class): bool
    {
        return in_array($class, preg_split('/\s+/', $element->getAttribute('class')) ?: [], true);
    }

    private static function normalizeLists(\DOMDocument $document, \DOMElement $root): void
    {
        $lists = [];

        foreach (['ol', 'ul'] as $tag) {
            foreach ($root->getElementsByTagName($tag) as $list) {
                $lists[] = $list;
            }
        }

        foreach ($lists as $list) {
            $runs = [];

            foreach (iterator_to_array($list->childNodes) as $item) {
                if (!$item instanceof \DOMElement || strtolower($item->tagName) !== 'li') {
                    continue;
                }

                $type = match ($item->getAttribute('data-list')) {
                    'bullet', 'checked', 'unchecked' => 'ul',
                    'ordered' => 'ol',
                    default => strtolower($list->tagName),
                };

                if (!$runs || $runs[count($runs) - 1]['type'] !== $type) {
                    $runs[] = ['type' => $type, 'items' => []];
                }

                $runs[count($runs) - 1]['items'][] = $item;
            }

            if (count($runs) === 1 && $runs[0]['type'] === strtolower($list->tagName)) {
                continue;
            }

            foreach ($runs as $run) {
                $replacement = $document->createElement($run['type']);

                foreach ($run['items'] as $item) {
                    $replacement->appendChild($item);
                }

                $list->parentNode->insertBefore($replacement, $list);
            }

            $list->parentNode->removeChild($list);
        }
    }

    private static function cleanAttributes(\DOMElement $element, string $tag): void
    {
        $href = null;
        $classes = [];

        if ($tag === 'a' && $element->hasAttribute('href')) {
            $href = self::safeHref($element->getAttribute('href'));
        }

        if ($element->hasAttribute('class')) {
            foreach (preg_split('/\s+/', $element->getAttribute('class')) ?: [] as $class) {
                if (preg_match('/^ql-[a-z0-9-]{1,40}$/', $class)) {
                    $classes[] = $class;
                }
            }
        }

        foreach (iterator_to_array($element->attributes) as $attribute) {
            $element->removeAttribute($attribute->nodeName);
        }

        if ($classes) {
            $element->setAttribute('class', implode(' ', array_unique($classes)));
        }

        if ($tag === 'a' && $href !== null) {
            $element->setAttribute('href', $href);
            $element->setAttribute('target', '_blank');
            $element->setAttribute('rel', 'noopener noreferrer nofollow');
        }
    }

    private static function safeHref(string $href): ?string
    {
        $href = trim($href);

        if ($href === '' || preg_match('/[\x00-\x1F\x7F]/', $href)) {
            return null;
        }

        $scheme = parse_url($href, PHP_URL_SCHEME);

        if ($scheme === null || $scheme === false) {
            return str_starts_with($href, '//') ? null : $href;
        }

        return in_array(strtolower($scheme), ['http', 'https', 'mailto'], true) ? $href : null;
    }
}