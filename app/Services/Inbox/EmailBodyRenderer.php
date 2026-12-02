<?php

namespace App\Services\Inbox;

use App\Support\EmailImageProxy;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

/**
 * Safe rendering of email/message bodies. The raw body is never modified: the
 * methods return new strings. Anything that could run code (scripts, iframes,
 * event handlers, javascript: URLs) is removed before a body reaches the page.
 */
class EmailBodyRenderer
{
    private const ALLOWED_TAGS = [
        'p', 'div', 'span', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li',
        'table', 'thead', 'tbody', 'tr', 'td', 'th', 'blockquote', 'a', 'img',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
    ];

    private const DROPPED_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed', 'applet', 'form', 'input', 'button', 'select', 'option',
        'textarea', 'link', 'meta', 'base', 'title', 'noscript', 'svg', 'math', 'audio', 'video', 'source', 'track',
        'canvas', 'frame', 'frameset', 'noframes', 'xml', 'head',
    ];

    private const ALLOWED_ATTRIBUTES = [
        'a' => ['href', 'title'],
        'img' => ['src', 'alt', 'title', 'width', 'height'],
        'td' => ['colspan', 'rowspan', 'align'],
        'th' => ['colspan', 'rowspan', 'align'],
    ];

    private const QUOTE_XPATH = [
        '//blockquote',
        "//*[contains(concat(' ', normalize-space(@class), ' '), ' gmail_quote ')]",
        "//*[contains(concat(' ', normalize-space(@class), ' '), ' gmail_attr ')]",
        "//*[contains(concat(' ', normalize-space(@class), ' '), ' gmail_signature ')]",
        "//*[@id='divRplyFwdMsg']",
        "//*[contains(concat(' ', normalize-space(@class), ' '), ' yahoo_quoted ')]",
        "//*[contains(concat(' ', normalize-space(@class), ' '), ' moz-cite-prefix ')]",
    ];

    private const HEADER_LABELS = ['from', 'sent', 'to', 'cc', 'subject', 'date'];

    public function looksLikeHtml(string $body): bool
    {
        return preg_match('/<\s*[a-z][a-z0-9]*(\s[^>]*)?>/i', $body) === 1;
    }

    /**
     * @param  ?string  $messageId  kept for callers that scope images per message
     */
    public function sanitizeHtml(string $raw, ?string $messageId = null): string
    {
        $dom = $this->load($this->extractBodyContent($raw));
        $root = $dom->getElementById('__root');

        if ($root === null) {
            return '';
        }

        $this->sanitizeChildren($root);

        return $this->innerHtml($root);
    }

    /**
     * Takes out the white space that only pads a body without being part of what the sender wrote: empty
     * paragraphs and divs (`<p>&nbsp;</p>`), runs of `<br>`, repeated `&nbsp;`, and the empty lines before the first
     * and after the last visible content. Text, links and images are left as they are.
     */
    public function normalizeHtmlSpacing(string $html): string
    {
        $empty = '(?:\s|&nbsp;|\x{00A0}|<br\s*\/?>)*';
        $html = str_replace("\u{00A0}", '&nbsp;', $html);

        // Empty blocks; repeated so that blocks that only held empty blocks go too.
        do {
            $before = $html;
            $html = preg_replace('#<(p|div|span)>'.$empty.'</\1>#iu', '', $html) ?? $html;
        } while ($html !== $before);

        $html = preg_replace('#(?:&nbsp;\s*){2,}#i', '&nbsp;', $html) ?? $html;
        $html = preg_replace('#(?:<br\s*/?>\s*){3,}#i', '<br><br>', $html) ?? $html;
        $html = preg_replace('#^(?:\s|&nbsp;|<br\s*/?>)+#i', '', $html) ?? $html;
        $html = preg_replace('#(?:\s|&nbsp;|<br\s*/?>)+$#i', '', $html) ?? $html;

        return $html;
    }

    /**
     * Whether a URL (or a file name) points at an image the browser shows by itself.
     */
    public function isImageUrl(string $url): bool
    {
        $path = (string) parse_url($url, PHP_URL_PATH);

        return preg_match('/\.(png|jpe?g|gif|webp|bmp|avif)$/i', $path) === 1;
    }

    /**
     * A full HTML document for an iframe `srcdoc`. The caller must still use
     * `sandbox` on the iframe; the CSP here is a second line of defence.
     */
    public function toIframeSrcdoc(string $sanitizedHtml): string
    {
        return '<!DOCTYPE html><html><head><meta charset="utf-8">'
            .'<meta http-equiv="Content-Security-Policy" content="default-src \'none\'; img-src * data:; style-src \'unsafe-inline\'">'
            .'<base target="_blank">'
            .'<style>body{margin:0;padding:.5rem;font:14px/1.5 -apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;color:#333;word-wrap:break-word;overflow-wrap:anywhere}'
            .'img{max-width:100%;height:auto}table{max-width:100%}p{margin:.5rem 0}body>:first-child{margin-top:0}body>:last-child{margin-bottom:0}blockquote{margin:.5rem 0;padding-left:.75rem;border-left:3px solid #ccc;color:#666}a{color:#0d6efd}</style>'
            .'</head><body>'.$sanitizedHtml.'</body></html>';
    }

    /**
     * Split the HTML at the first quoted-history element (blockquote, Gmail,
     * Outlook, Yahoo and Thunderbird quote markers).
     *
     * @return array{0: string, 1: ?string} main part and quoted part
     */
    public function splitQuotedHistory(string $html): array
    {
        $dom = $this->load($this->extractBodyContent($html));
        $root = $dom->getElementById('__root');

        if ($root === null) {
            return [$html, null];
        }

        $inner = $this->innerHtml($root);
        $xpath = new DOMXPath($dom);
        $first = null;

        foreach ($xpath->query('//*[@id="__root"]//*[self::blockquote or @class or @id]') ?: [] as $node) {
            if ($node instanceof DOMElement && $this->isQuoteMarker($xpath, $node)) {
                $first = $node;

                break;
            }
        }

        if ($first === null) {
            return [$inner, null];
        }

        $outer = $dom->saveHTML($first);
        $position = $outer === false ? false : strpos($inner, $outer);

        if ($position === false) {
            return [$inner, null];
        }

        $quoted = substr($inner, $position);
        $main = substr($inner, 0, $position);

        return [$main, trim($quoted) === '' ? null : $quoted];
    }

    /**
     * Cut a plain-text body at one clear marker: "-----Original Message-----",
     * "On … wrote:" or a cluster of at least two header labels. A single
     * "From:" never cuts.
     *
     * @return array{0: string, 1: ?string}
     */
    public function splitQuotedPlainText(string $text): array
    {
        $lines = preg_split('/\R/', $text) ?: [];

        foreach ($lines as $index => $line) {
            $isMarker = preg_match('/^\s*-{2,}\s*Original Message\s*-{2,}\s*$/i', $line) === 1
                || preg_match('/^\s*On\s.+\swrote:\s*$/i', $line) === 1
                || $this->startsHeaderCluster($lines, $index);

            if ($isMarker) {
                $main = trim(implode("\n", array_slice($lines, 0, $index)));
                $quoted = trim(implode("\n", array_slice($lines, $index)));

                return [$main, $quoted === '' ? null : $quoted];
            }
        }

        return [trim($text), null];
    }

    /**
     * Plain text of an HTML body: blocks become paragraphs, <br> becomes a
     * line break, links become "text (url)" and table rows become lines.
     * The result is meant for an escaped Blade `{{ }}` only.
     */
    public function toPlainText(string $html): string
    {
        $dom = $this->load($this->extractBodyContent($html));
        $root = $dom->getElementById('__root');

        if ($root === null) {
            return '';
        }

        return $this->normalizeEmailText($this->textOf($root));
    }

    /**
     * Collapse runs of spaces and tabs, trim lines, and reduce three or more
     * line breaks to two.
     */
    public function normalizeEmailText(string $text): string
    {
        $text = str_replace(["\r\n", "\r", "\u{00A0}"], ["\n", "\n", ' '], $text);
        $text = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
        $text = implode("\n", array_map('trim', explode("\n", $text)));
        $text = preg_replace('/\n{3,}/', "\n\n", $text) ?? $text;

        return trim($text);
    }

    /**
     * Escaped HTML for a plain-text body: URLs and Markdown links become anchors.
     */
    public function formatPlainTextToHtml(string $text): string
    {
        return nl2br($this->linkifyPlainText($text), false);
    }

    /**
     * Escape the text and turn http(s) URLs into links. Markdown links
     * `[label](url)`, the doubled form `[[url]](url)` and a stray `\&` are
     * understood. Everything that is not a link is escaped.
     */
    public function linkifyPlainText(string $text): string
    {
        $text = str_replace('\\&', '&', $text);
        $text = preg_replace('/\[\[(https?:\/\/[^\]\s]+)\]\]\(\1\)/', '$1', $text) ?? $text;

        $pattern = '/\[([^\]\n]+)\]\((https?:\/\/[^\s)]+)\)|(https?:\/\/[^\s<>"\']+)/';
        $output = '';
        $offset = 0;

        if (preg_match_all($pattern, $text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE) !== false) {
            foreach ($matches as $match) {
                $start = $match[0][1];
                $output .= e(substr($text, $offset, $start - $offset));

                if (isset($match[2]) && $match[2][0] !== '') {
                    $output .= $this->anchor($match[2][0], $match[1][0]);
                } else {
                    $url = rtrim($match[3][0], '.,;:!?)');
                    $output .= $this->anchor($url, $url).e(substr($match[3][0], strlen($url)));
                }

                $offset = $start + strlen($match[0][0]);
            }
        }

        return $output.e(substr($text, $offset));
    }

    private function anchor(string $url, string $label): string
    {
        return '<a href="'.e($url).'" target="_blank" rel="noopener noreferrer nofollow">'.e($label).'</a>';
    }

    private function extractBodyContent(string $raw): string
    {
        if (preg_match('/<body[^>]*>(.*)<\/body>/is', $raw, $matches) === 1) {
            return $matches[1];
        }

        if (preg_match('/<body[^>]*>(.*)$/is', $raw, $matches) === 1) {
            return $matches[1];
        }

        return $raw;
    }

    private function load(string $html): DOMDocument
    {
        $dom = new DOMDocument;
        $previous = libxml_use_internal_errors(true);

        $dom->loadHTML(
            '<?xml encoding="utf-8" ?><div id="__root">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET,
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $dom;
    }

    private function innerHtml(DOMNode $node): string
    {
        $html = '';

        foreach ($node->childNodes as $child) {
            $html .= $node->ownerDocument->saveHTML($child);
        }

        return $html;
    }

    private function sanitizeChildren(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                $this->sanitizeElement($child);

                continue;
            }

            // Comments and processing instructions (e.g. Outlook conditionals) are dropped.
            if ($child->nodeType !== XML_TEXT_NODE && $child->nodeType !== XML_CDATA_SECTION_NODE) {
                $parent->removeChild($child);
            }
        }
    }

    private function sanitizeElement(DOMElement $element): void
    {
        $tag = strtolower($element->tagName);

        if (in_array($tag, self::DROPPED_TAGS, true)) {
            $element->parentNode?->removeChild($element);

            return;
        }

        $this->sanitizeChildren($element);

        if (! in_array($tag, self::ALLOWED_TAGS, true)) {
            $this->unwrap($element);

            return;
        }

        $this->sanitizeAttributes($element, $tag);

        if ($tag === 'img' && ! $element->hasAttribute('src')) {
            $element->parentNode?->removeChild($element);
        }
    }

    private function unwrap(DOMElement $element): void
    {
        $parent = $element->parentNode;

        if ($parent === null) {
            return;
        }

        while ($element->firstChild !== null) {
            $parent->insertBefore($element->firstChild, $element);
        }

        $parent->removeChild($element);
    }

    private function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $allowed = self::ALLOWED_ATTRIBUTES[$tag] ?? [];

        foreach (iterator_to_array($element->attributes) as $attribute) {
            if (! in_array(strtolower($attribute->name), $allowed, true)) {
                $element->removeAttribute($attribute->name);
            }
        }

        if ($tag === 'a') {
            $href = $this->safeLink($element->getAttribute('href'));

            if ($href === null) {
                $element->removeAttribute('href');
            } else {
                $element->setAttribute('href', $href);
                $element->setAttribute('target', '_blank');
                $element->setAttribute('rel', 'noopener noreferrer nofollow');
            }
        }

        if ($tag === 'img') {
            $src = $this->safeImageSource($element->getAttribute('src'));

            if ($src === null) {
                $element->removeAttribute('src');
            } else {
                $element->setAttribute('src', $src);
            }
        }
    }

    private function safeLink(string $href): ?string
    {
        $href = trim($href);
        $normalized = strtolower(preg_replace('/[\x00-\x20]+/', '', $href) ?? '');

        if ($normalized === '') {
            return null;
        }

        if (preg_match('/^(https?:|mailto:|tel:|\/\/|#)/', $normalized) !== 1) {
            return null;
        }

        return $href;
    }

    private function safeImageSource(string $src): ?string
    {
        $src = trim($src);
        $normalized = strtolower(preg_replace('/[\x00-\x20]+/', '', $src) ?? '');

        if ($normalized === '') {
            return null;
        }

        if (preg_match('#^(https?:)?//#', $normalized) === 1) {
            return EmailImageProxy::proxiedSrc($src);
        }

        if (preg_match('#^data:image/(png|jpe?g|gif|webp);base64,[a-z0-9+/=]+$#', $normalized) === 1 || str_starts_with($normalized, 'cid:')) {
            return $src;
        }

        // Relative paths, javascript:, vbscript:, data:text/html and anything else.
        return null;
    }

    private function isQuoteMarker(DOMXPath $xpath, DOMElement $node): bool
    {
        if (strtolower($node->tagName) === 'blockquote') {
            return true;
        }

        $classes = ' '.preg_replace('/\s+/', ' ', strtolower($node->getAttribute('class'))).' ';

        foreach (['gmail_quote', 'gmail_attr', 'gmail_signature', 'yahoo_quoted', 'moz-cite-prefix'] as $class) {
            if (str_contains($classes, " {$class} ")) {
                return true;
            }
        }

        return $node->getAttribute('id') === 'divRplyFwdMsg';
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function startsHeaderCluster(array $lines, int $index): bool
    {
        $labels = [];

        for ($i = $index; $i < min($index + 6, count($lines)); $i++) {
            if (preg_match('/^\s*(From|Sent|To|Cc|Subject|Date)\s*:/i', $lines[$i], $match) !== 1) {
                break;
            }

            $labels[strtolower($match[1])] = true;
        }

        return count($labels) >= 2 && preg_match('/^\s*(From|Sent|To|Cc|Subject|Date)\s*:/i', $lines[$index]) === 1;
    }

    private function textOf(DOMNode $node): string
    {
        $text = '';

        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE || $child->nodeType === XML_CDATA_SECTION_NODE) {
                $text .= $child->nodeValue;

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROPPED_TAGS, true)) {
                continue;
            }

            $text .= match (true) {
                $tag === 'br' => "\n",
                $tag === 'a' => $this->linkText($child),
                $tag === 'tr' => $this->rowText($child),
                in_array($tag, ['p', 'div', 'blockquote', 'ul', 'ol', 'table', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true) => "\n\n".$this->textOf($child)."\n\n",
                $tag === 'li' => "\n- ".$this->textOf($child),
                default => $this->textOf($child),
            };
        }

        return $text;
    }

    private function linkText(DOMElement $anchor): string
    {
        $label = trim($this->textOf($anchor));
        $href = trim($anchor->getAttribute('href'));

        if ($href === '' || ! preg_match('#^(https?:|mailto:|tel:)#i', $href) || $label === $href || $label === '') {
            return $label !== '' ? $label : ($href !== '' && preg_match('#^(https?:|mailto:|tel:)#i', $href) ? $href : '');
        }

        return "{$label} ({$href})";
    }

    /**
     * A row with two cells reads as "label: value", otherwise the cells are joined with " | ".
     */
    private function rowText(DOMElement $row): string
    {
        $cells = [];

        foreach ($row->childNodes as $cell) {
            if ($cell instanceof DOMElement && in_array(strtolower($cell->tagName), ['td', 'th'], true)) {
                $value = trim(preg_replace('/\s+/', ' ', $this->textOf($cell)) ?? '');

                if ($value !== '') {
                    $cells[] = $value;
                }
            }
        }

        if ($cells === []) {
            return '';
        }

        return "\n".(count($cells) === 2 ? "{$cells[0]}: {$cells[1]}" : implode(' | ', $cells))."\n";
    }
}
