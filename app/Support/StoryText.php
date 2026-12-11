<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * The text of an Insights story.
 *
 * It is stored as "story lines", one block per line, so old stories and the
 * translation engine keep working unchanged:
 *
 *   ## Heading            a heading            (### for a smaller one)
 *   - Item                a bullet list item
 *   1. Item               a numbered list item
 *   > Quote               a quote
 *   Anything else         a paragraph
 *
 * Inside a line only these marks are kept: <strong>, <em>, <u>, <br> and
 * <a href="...">. Everything else is removed, so the text is safe to print.
 *
 * The admin's rich text editor sends HTML; normalise() turns it into lines
 * when the story is saved, and toHtml() turns lines back into HTML for the
 * website and for the editor.
 */
class StoryText
{
    private const MARK = '/^(#{2,3} |- |> |\d+\. )/';

    private const BLOCK_TAGS = ['p', 'div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'blockquote', 'pre', 'table', 'tr', 'td', 'th', 'thead', 'tbody', 'section', 'article'];

    /** True when the text is the editor's HTML rather than story lines. */
    public static function looksLikeHtml(string $text): bool
    {
        return (bool) preg_match('/^\s*<(p|h[1-6]|ul|ol|li|blockquote|div)\b/i', $text);
    }

    /** Whatever the admin sent (editor HTML or story lines) as clean story lines. */
    public static function normalise(?string $input): string
    {
        $input = trim(str_replace(["\r\n", "\r"], "\n", (string) $input));

        if ($input === '') {
            return '';
        }

        if (self::looksLikeHtml($input)) {
            return self::htmlToLines($input);
        }

        $out = [];

        foreach (explode("\n", $input) as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            [$mark, $text] = self::split($line);
            $text = self::cleanInline($text);

            if ($text !== '') {
                $out[] = $mark . self::protect($mark, $text);
            }
        }

        return implode("\n", $out);
    }

    /**
     * Story lines as HTML.
     *
     * @param (callable(string):string)|null $text  changes the words only (for example to local digits)
     * @param bool $display  true on the website: outside links open in a new tab
     */
    public static function toHtml(?string $lines, ?callable $text = null, bool $display = false): string
    {
        $html = '';
        $open = null; // the list or quote being built: ul, ol or blockquote

        $close = function () use (&$html, &$open): void {
            if ($open !== null) {
                $html .= '</' . $open . '>';
                $open = null;
            }
        };

        foreach (preg_split('/\r\n|\r|\n/', (string) $lines) ?: [] as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            [$mark, $body] = self::split($line);
            $inline = self::inlineFromHtml($body, $text, $display);

            if ($inline === '') {
                continue;
            }

            $kind = match (true) {
                $mark === '- ' => 'ul',
                $mark === '1. ' => 'ol',
                $mark === '> ' => 'blockquote',
                default => null,
            };

            if ($kind !== $open) {
                $close();
            }

            if ($kind !== null) {
                if ($open === null) {
                    $html .= '<' . $kind . '>';
                    $open = $kind;
                }
                $html .= $kind === 'blockquote' ? '<p>' . $inline . '</p>' : '<li>' . $inline . '</li>';
                continue;
            }

            $html .= match ($mark) {
                '## ' => '<h2>' . $inline . '</h2>',
                '### ' => '<h3>' . $inline . '</h3>',
                default => '<p>' . $inline . '</p>',
            };
        }

        $close();

        return $html;
    }

    /** The editor's HTML as story lines. */
    public static function htmlToLines(string $html): string
    {
        $body = self::parse($html);
        $lines = [];

        if ($body) {
            self::blocks($body, $lines);
        }

        return implode("\n", $lines);
    }

    /** @return array{0:string,1:string} the mark ("## ", "- ", "1. ", "> " or "") and the rest of the line */
    private static function split(string $line): array
    {
        if (! preg_match(self::MARK, $line, $m)) {
            return ['', $line];
        }

        $mark = preg_match('/^\d+\. $/', $m[1]) ? '1. ' : $m[1];

        return [$mark, trim(substr($line, strlen($m[1])))];
    }

    /** A paragraph that happens to start like a mark ("1. Intro") must stay a paragraph. */
    private static function protect(string $mark, string $text): string
    {
        if ($mark !== '' || ! preg_match(self::MARK, $text)) {
            return $text;
        }

        $first = $text[0];

        return ($first === '>' ? '&gt;' : '&#' . ord($first) . ';') . substr($text, 1);
    }

    private static function cleanInline(string $fragment): string
    {
        return self::inlineFromHtml($fragment, null, false);
    }

    private static function inlineFromHtml(string $fragment, ?callable $text, bool $display): string
    {
        $body = self::parse($fragment);

        return $body ? self::inline($body, $text, $display) : '';
    }

    private static function parse(string $html): ?DOMNode
    {
        if (trim($html) === '') {
            return null;
        }

        $previous = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML('<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $dom->getElementsByTagName('body')->item(0);
    }

    /** @param list<string> $lines */
    private static function blocks(DOMNode $parent, array &$lines): void
    {
        $loose = []; // inline nodes waiting to become one paragraph

        $flush = function () use (&$loose, &$lines): void {
            $text = self::tidy(self::inlineOf($loose));
            $loose = [];

            if ($text !== '') {
                $lines[] = self::protect('', $text);
            }
        };

        foreach (iterator_to_array($parent->childNodes) as $node) {
            $tag = $node instanceof DOMElement ? strtolower($node->tagName) : '';

            if ($tag === '' || ! in_array($tag, self::BLOCK_TAGS, true)) {
                $loose[] = $node;
                continue;
            }

            $flush();

            match (true) {
                $tag === 'h1' || $tag === 'h2' => self::line($lines, '## ', $node),
                preg_match('/^h[3-6]$/', $tag) === 1 => self::line($lines, '### ', $node),
                $tag === 'ul' || $tag === 'ol' => self::items($node, $tag === 'ol' ? '1. ' : '- ', $lines),
                $tag === 'blockquote' => self::quote($node, $lines),
                $tag === 'p' || $tag === 'pre' => self::paragraph($node, $lines),
                default => self::blocks($node, $lines), // div, table, section...
            };
        }

        $flush();
    }

    /** @param list<string> $lines */
    private static function line(array &$lines, string $mark, DOMNode $node): void
    {
        $text = self::tidy(self::inline($node));

        if ($text !== '') {
            $lines[] = $mark . $text;
        }
    }

    /** @param list<string> $lines */
    private static function paragraph(DOMNode $node, array &$lines): void
    {
        $text = self::tidy(self::inline($node));

        if ($text !== '') {
            $lines[] = self::protect('', $text);
        }
    }

    /** @param list<string> $lines */
    private static function quote(DOMNode $node, array &$lines): void
    {
        $inner = [];
        self::blocks($node, $inner);

        foreach ($inner as $line) {
            $lines[] = '> ' . $line;
        }
    }

    /** A list, nested lists flattened. @param list<string> $lines */
    private static function items(DOMNode $list, string $mark, array &$lines): void
    {
        foreach (iterator_to_array($list->childNodes) as $item) {
            if (! $item instanceof DOMElement || strtolower($item->tagName) !== 'li') {
                continue;
            }

            // The editor can mark the kind on the item itself.
            $itemMark = match ($item->getAttribute('data-list')) {
                'bullet' => '- ',
                'ordered' => '1. ',
                default => $mark,
            };

            $own = [];
            $nested = [];

            foreach (iterator_to_array($item->childNodes) as $child) {
                $tag = $child instanceof DOMElement ? strtolower($child->tagName) : '';
                in_array($tag, ['ul', 'ol'], true) ? $nested[] = $child : $own[] = $child;
            }

            $text = self::tidy(self::inlineOf($own));

            if ($text !== '') {
                $lines[] = $itemMark . $text;
            }

            foreach ($nested as $child) {
                self::items($child, strtolower($child->tagName) === 'ol' ? '1. ' : '- ', $lines);
            }
        }
    }

    /** @param list<DOMNode> $nodes */
    private static function inlineOf(array $nodes): string
    {
        $html = '';

        foreach ($nodes as $node) {
            $html .= self::inlineNode($node, null, false);
        }

        return $html;
    }

    private static function inline(DOMNode $parent, ?callable $text = null, bool $display = false): string
    {
        $html = '';

        foreach (iterator_to_array($parent->childNodes) as $node) {
            $html .= self::inlineNode($node, $text, $display);
        }

        return self::tidy($html);
    }

    private static function inlineNode(DOMNode $node, ?callable $text, bool $display): string
    {
        if ($node instanceof DOMText) {
            $value = preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', (string) $node->nodeValue)) ?? '';

            if ($text !== null) {
                $value = $text($value);
            }

            return htmlspecialchars($value, ENT_NOQUOTES, 'UTF-8');
        }

        if (! $node instanceof DOMElement) {
            return '';
        }

        $tag = strtolower($node->tagName);

        if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'template'], true)) {
            return '';
        }

        if ($tag === 'br') {
            return '<br>';
        }

        $inner = '';

        foreach (iterator_to_array($node->childNodes) as $child) {
            $inner .= self::inlineNode($child, $text, $display);
        }

        // A block inside an inline run (a <p> in a list item) ends with a space so words do not run together.
        if (in_array($tag, self::BLOCK_TAGS, true)) {
            return $inner . ' ';
        }

        if (trim(strip_tags($inner)) === '' && ! str_contains($inner, '<br>')) {
            return $inner;
        }

        return match ($tag) {
            'strong', 'b' => '<strong>' . $inner . '</strong>',
            'em', 'i' => '<em>' . $inner . '</em>',
            'u' => '<u>' . $inner . '</u>',
            'a' => self::link($node, $inner, $display),
            default => $inner,
        };
    }

    private static function link(DOMElement $node, string $inner, bool $display): string
    {
        $href = preg_replace('/[\x00-\x20\x7f]+/u', '', (string) $node->getAttribute('href')) ?? '';

        if (! preg_match('~^(https?://|mailto:|tel:|/(?!/)|#)~i', $href)) {
            return $inner;
        }

        $extra = $display && preg_match('~^https?://~i', $href) ? ' target="_blank" rel="noopener noreferrer"' : '';

        return '<a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '"' . $extra . '>' . $inner . '</a>';
    }

    /** Single spaces, no spaces or line breaks at the ends. */
    private static function tidy(string $html): string
    {
        $html = preg_replace('/ {2,}/', ' ', $html) ?? $html;
        $html = preg_replace('/^(?:\s|<br>)+|(?:\s|<br>)+$/', '', $html) ?? $html;

        return trim($html);
    }
}
