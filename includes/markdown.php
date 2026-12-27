<?php

declare(strict_types=1);

/**
 * Render a lightweight, XSS-safe subset of Markdown to HTML.
 * Supports fenced code blocks, headings (#-####), blockquotes, lists,
 * horizontal rules, inline code, bold, italic, and safe links.
 */
function markdown_to_html(string $markdown): string
{
    $text = str_replace(["\r\n", "\r"], "\n", trim($markdown));
    if ($text === '') {
        return '';
    }

    // 1. Extract fenced code blocks first so their contents are never parsed as Markdown.
    $codeBlocks = [];
    $text = preg_replace_callback(
        '/^```([a-zA-Z0-9_-]*)\n(.*?)^```[ \t]*$/ms',
        static function (array $matches) use (&$codeBlocks): string {
            $lang = trim($matches[1]);
            $code = htmlspecialchars($matches[2], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $classAttr = $lang !== '' ? ' class="language-' . htmlspecialchars($lang, ENT_QUOTES, 'UTF-8') . '"' : '';
            $key = '%%CODEBLOCK_' . count($codeBlocks) . '%%';
            $codeBlocks[$key] = '<pre><code' . $classAttr . '>' . rtrim($code, "\n") . '</code></pre>';
            return "\n" . $key . "\n";
        },
        $text
    ) ?? $text;

    $lines = explode("\n", $text);
    $html = [];
    $paragraph = [];
    $listType = null; // 'ul' | 'ol'
    $quoteLines = [];

    $flushParagraph = static function () use (&$paragraph, &$html): void {
        if ($paragraph === []) {
            return;
        }
        $joined = implode("<br>\n", array_map('markdown_inline', $paragraph));
        $html[] = '<p>' . $joined . '</p>';
        $paragraph = [];
    };

    $flushList = static function () use (&$listType, &$html): void {
        if ($listType === null) {
            return;
        }
        $html[] = '</' . $listType . '>';
        $listType = null;
    };

    $flushQuote = static function () use (&$quoteLines, &$html): void {
        if ($quoteLines === []) {
            return;
        }
        $joined = implode("<br>\n", array_map('markdown_inline', $quoteLines));
        $html[] = '<blockquote><p>' . $joined . '</p></blockquote>';
        $quoteLines = [];
    };

    foreach ($lines as $line) {
        $trimmed = trim($line);

        // Blank line flushes open blocks.
        if ($trimmed === '') {
            $flushParagraph();
            $flushList();
            $flushQuote();
            continue;
        }

        // Fenced code block placeholder.
        if (isset($codeBlocks[$trimmed])) {
            $flushParagraph();
            $flushList();
            $flushQuote();
            $html[] = $codeBlocks[$trimmed];
            continue;
        }

        // Horizontal rule.
        if (preg_match('/^(?:---+|\*\*\*+|___+)$/', $trimmed) === 1) {
            $flushParagraph();
            $flushList();
            $flushQuote();
            $html[] = '<hr>';
            continue;
        }

        // Headings (# to ####).
        if (preg_match('/^(#{1,4})\s+(.+)$/', $trimmed, $m) === 1) {
            $flushParagraph();
            $flushList();
            $flushQuote();
            $level = strlen($m[1]);
            // Demote # to h2 inside article body to preserve single h1 hierarchy.
            $tagLevel = min(5, $level + 1);
            $html[] = '<h' . $tagLevel . '>' . markdown_inline($m[2]) . '</h' . $tagLevel . '>';
            continue;
        }

        // Blockquote.
        if (preg_match('/^>\s?(.*)$/', $trimmed, $m) === 1) {
            $flushParagraph();
            $flushList();
            $quoteLines[] = $m[1];
            continue;
        }

        // Unordered list item.
        if (preg_match('/^[-*+]\s+(.+)$/', $trimmed, $m) === 1) {
            $flushParagraph();
            $flushQuote();
            if ($listType !== 'ul') {
                $flushList();
                $listType = 'ul';
                $html[] = '<ul>';
            }
            $html[] = '<li>' . markdown_inline($m[1]) . '</li>';
            continue;
        }

        // Ordered list item.
        if (preg_match('/^\d+\.\s+(.+)$/', $trimmed, $m) === 1) {
            $flushParagraph();
            $flushQuote();
            if ($listType !== 'ol') {
                $flushList();
                $listType = 'ol';
                $html[] = '<ol>';
            }
            $html[] = '<li>' . markdown_inline($m[1]) . '</li>';
            continue;
        }

        // Regular paragraph line.
        $flushList();
        $flushQuote();
        $paragraph[] = $line;
    }

    $flushParagraph();
    $flushList();
    $flushQuote();

    return implode("\n", $html);
}

function markdown_inline(string $text): string
{
    // Escape all raw HTML first.
    $escaped = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    // Protect inline code spans before applying emphasis/link rules.
    $inlineCodes = [];
    $escaped = preg_replace_callback(
        '/`([^`]+)`/',
        static function (array $m) use (&$inlineCodes): string {
            $key = '%%INLINECODE_' . count($inlineCodes) . '%%';
            $inlineCodes[$key] = '<code>' . $m[1] . '</code>';
            return $key;
        },
        $escaped
    ) ?? $escaped;

    // Safe links: [label](url) — allow only http://, https://, or relative / paths.
    $escaped = preg_replace_callback(
        '/\[([^\]]+)\]\(([^)\s]+)\)/',
        static function (array $m): string {
            $label = $m[1];
            $rawUrl = html_entity_decode($m[2], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            if (!is_safe_markdown_url($rawUrl)) {
                return $label;
            }
            $safeUrl = htmlspecialchars($rawUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $external = preg_match('#^https?://#i', $rawUrl) === 1;
            $attrs = $external ? ' target="_blank" rel="noopener noreferrer"' : '';
            return '<a href="' . $safeUrl . '"' . $attrs . '>' . $label . '</a>';
        },
        $escaped
    ) ?? $escaped;

    // Bold (**text**) and italic (*text*).
    $escaped = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $escaped) ?? $escaped;
    $escaped = preg_replace('/(?<!\*)\*([^*]+)\*(?!\*)/', '<em>$1</em>', $escaped) ?? $escaped;

    // Restore inline code spans.
    if ($inlineCodes !== []) {
        $escaped = strtr($escaped, $inlineCodes);
    }

    return $escaped;
}

function is_safe_markdown_url(string $url): bool
{
    $trimmed = trim($url);
    if ($trimmed === '') {
        return false;
    }
    if (str_starts_with($trimmed, '/') && !str_starts_with($trimmed, '//')) {
        return true;
    }
    return preg_match('#^https?://#i', $trimmed) === 1;
}
