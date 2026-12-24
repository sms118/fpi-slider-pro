<?php
declare(strict_types=1);

namespace FpiSliderPro\\Site\\Visual\\Renderers;

abstract class AbstractRenderer implements RendererInterface
{
    protected function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    protected function url(string $url): string
    {
        $url = trim($url);

        if ($url === '' || preg_match('/[\\x00-\\x20]/', $url) || preg_match('/^(javascript|data|vbscript):/i', $url)) {
            return '';
        }

        if (str_starts_with($url, '/') || str_starts_with($url, '#') || str_starts_with($url, './') || str_starts_with($url, '../')) {
            return $url;
        }

        return filter_var($url, FILTER_VALIDATE_URL)
            && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)
                ? $url
                : '';
    }

    protected function media(array $s, int $index): string
    {
        $video = $this->url((string) ($s['video'] ?? ''));
        $image = $this->url((string) ($s['image'] ?? ''));
        $poster = $this->url((string) ($s['video_poster'] ?? $image));

        if (($s['type'] ?? '') === 'video' && $video !== '') {
            return '<video class="fpi-engine-media" playsinline preload="metadata" poster="' . $this->e($poster) . '" muted><source src="' . $this->e($video) . '"></video>';
        }

        return $image !== ''
            ? '<img class="fpi-engine-media" src="' . $this->e($image) . '" alt="' . $this->e((string) ($s['image_alt'] ?? $s['title'] ?? '')) . '" loading="' . ($index === 0 ? 'eager' : 'lazy') . '">'
            : '';
    }

    /**
     * Allow a deliberately small formatting subset and remove every attribute.
     * strip_tags() alone is insufficient because it preserves event-handler
     * attributes on allowed elements (for example, onclick on a <span>).
     */
    protected function sanitizeContent(string $html): string
    {
        $html = trim($html);

        if ($html === '') {
            return '';
        }

        if (!class_exists(\\DOMDocument::class)) {
            // Fail closed on hosts without ext-dom rather than retaining
            // potentially executable attributes from user-authored content.
            return htmlspecialchars(strip_tags($html), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        $previous = libxml_use_internal_errors(true);

        try {
            $document = new \\DOMDocument('1.0', 'UTF-8');
            $document->loadHTML(
                '<?xml encoding="UTF-8"><div id="fpi-sanitize-root">' . $html . '</div>',
                LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET
            );

            $root = $document->getElementById('fpi-sanitize-root');

            if (!$root) {
                return '';
            }

            $this->sanitizeChildren($root);

            $result = '';
            foreach ($root->childNodes as $child) {
                $result .= $document->saveHTML($child);
            }

            return $result;
        } catch (\\Throwable $exception) {
            return htmlspecialchars(strip_tags($html), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function sanitizeChildren(\\DOMNode $parent): void
    {
        $allowed = ['p', 'br', 'strong', 'b', 'em', 'i', 'ul', 'ol', 'li', 'span'];
        $removeWithContent = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template'];

        // Snapshot the live NodeList before mutating it.
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof \\DOMComment || $child instanceof \\DOMProcessingInstruction) {
                $parent->removeChild($child);
                continue;
            }

            if (!$child instanceof \\DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, $removeWithContent, true)) {
                $parent->removeChild($child);
                continue;
            }

            $this->sanitizeChildren($child);

            if (!in_array($tag, $allowed, true)) {
                while ($child->firstChild) {
                    $parent->insertBefore($child->firstChild, $child);
                }
                $parent->removeChild($child);
                continue;
            }

            // No attributes are allowed: this strips on*, style, id, class,
            // URL-bearing attributes and namespace declarations uniformly.
            while ($child->attributes->length > 0) {
                $child->removeAttributeNode($child->attributes->item(0));
            }
        }
    }

    protected function copy(array $s): string
    {
        $title = $this->e((string) ($s['title'] ?? ''));
        $content = $this->sanitizeContent((string) ($s['content'] ?? ''));
        $html = '<div class="fpi-engine-copy">';

        if ($title !== '') {
            $html .= '<h2>' . $title . '</h2>';
        }

        if ($content !== '') {
            $html .= '<div class="fpi-engine-description">' . $content . '</div>';
        }

        $link = $this->url((string) ($s['link'] ?? ''));
        $button = $this->e((string) ($s['button_text'] ?? ''));

        if ($link !== '' && $button !== '') {
            $blank = ($s['link_target'] ?? '_self') === '_blank';
            $html .= '<a class="fpi-engine-button" href="' . $this->e($link) . '" target="' . ($blank ? '_blank' : '_self') . '"' . ($blank ? ' rel="noopener noreferrer"' : '') . '>' . $button . '</a>';
        }

        return $html . '</div>';
    }

    protected function article(string $body, int $index, int $total, string $extra = ''): string
    {
        return '<article class="fpi-engine-slide' . ($index === 0 ? ' is-active' : '') . ($extra !== '' ? ' ' . $extra : '') . '" data-fpi-slide="' . $index . '" aria-label="' . ($index + 1) . ' of ' . $total . '" aria-hidden="' . ($index === 0 ? 'false' : 'true') . '">' . $body . '</article>';
    }
}
