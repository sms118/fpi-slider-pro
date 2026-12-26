<?php
declare(strict_types=1);

namespace FpiSliderPro\Site\Visual\Renderers;

defined('_JEXEC') or die;

abstract class AbstractRenderer implements RendererInterface
{
    private bool $videoAutoplay = false;
    private bool $videoControls = true;
    private bool $videoMuted = true;
    private bool $videoLoop = true;
    private array $engineSettings = [];

    public function setMediaOptions(array $options): void
    {
        $this->videoAutoplay = filter_var($options['videoAutoplay'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $this->videoControls = filter_var($options['videoControls'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $this->videoMuted = filter_var($options['videoMuted'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $this->videoLoop = filter_var($options['videoLoop'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $this->engineSettings = is_array($options['engineSettings'] ?? null) ? $options['engineSettings'] : [];
        if (array_key_exists('show_controls', $this->engineSettings)) {
            $this->videoControls = (bool) $this->engineSettings['show_controls'];
        }
        if (array_key_exists('mute_default', $this->engineSettings)) {
            $this->videoMuted = (bool) $this->engineSettings['mute_default'];
        }
    }

    protected function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    protected function url(string $url): string
    {
        return \FpiSliderPro\Library\Security\UrlValidator::validate($url);
    }

    protected function mediaUrl(string $url): string
    {
        $validated = \FpiSliderPro\Library\Security\UrlValidator::validateMedia(trim($url));

        if ($validated === '') {
            return '';
        }

        // Joomla media fields commonly store paths such as "images/slide.jpg".
        // Emitting those paths unchanged makes the browser resolve them against
        // the current menu/article URL (for example /news/item/images/...).
        // Resolve local media against Joomla's actual root, including subfolders.
        $parts = parse_url($validated);

        if ($parts === false) {
            return '';
        }

        if (isset($parts['scheme'])) {
            return $validated;
        }

        $root = rtrim(\\Joomla\\CMS\\Uri\\Uri::root(true), '/');
        $path = (string) ($parts['path'] ?? '');

        if ($path === '') {
            return '';
        }

        // getMediaUrl() can already return an installation-root path. Avoid
        // prefixing the Joomla subdirectory twice when normalizing it again.
        $rootPrefix = $root . '/';
        $alreadyRooted = $root !== '' && ($path === $root || str_starts_with($path, $rootPrefix));
        $resolved = $alreadyRooted ? $path : $root . '/' . ltrim($path, '/');

        if (isset($parts['query'])) {
            $resolved .= '?' . $parts['query'];
        }

        if (isset($parts['fragment'])) {
            $resolved .= '#' . $parts['fragment'];
        }

        return $resolved;
    }

    protected function media(array $s, int $index): string
    {
        $video = $this->mediaUrl((string) ($s['video'] ?? ''));
        $image = $this->mediaUrl((string) ($s['image'] ?? ''));
        $poster = $this->mediaUrl((string) ($s['video_poster'] ?? $image));

        if (($s['type'] ?? '') === 'video') {
            if ($video !== '') {
                $attributes = ($this->videoControls ? ' controls' : '') . ($this->videoMuted ? ' muted' : '') . ($this->videoLoop ? ' loop' : '');
                return '<video class="fpi-engine-media" playsinline preload="metadata" poster="' . $this->e($poster) . '"' . $attributes . '><source src="' . $this->e($video) . '"></video>';
            }

            $embed = $this->embedUrl((string) ($s['video_url'] ?? ''));
            if ($embed !== '') {
                return '<iframe class="fpi-engine-media fpi-engine-video-embed" data-fpi-embed-src="' . $this->e($embed) . '" title="' . $this->e((string) ($s['title'] ?? 'Video')) . '" loading="lazy" sandbox="allow-scripts allow-same-origin allow-presentation" allow="autoplay; fullscreen; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>';
            }
        }

        return $image !== ''
            ? '<img class="fpi-engine-media" src="' . $this->e($image) . '" alt="' . $this->e((string) ($s['image_alt'] ?? $s['title'] ?? '')) . '" loading="' . ($index === 0 ? 'eager' : 'lazy') . '">'
            : '';
    }

    /** Convert only known video-provider URLs to fixed HTTPS embed endpoints. */
    private function embedUrl(string $url): string
    {
        $url = \FpiSliderPro\Library\Security\UrlValidator::validateHttpUrl($url);
        if ($url === '') {
            return '';
        }

        $parts = parse_url($url);
        if (!is_array($parts)) {
            return '';
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');
        $query = (string) ($parts['query'] ?? '');

        if (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtu.be', 'youtube-nocookie.com', 'www.youtube-nocookie.com'], true)) {
            $id = '';
            if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
                $id = explode('/', trim($path, '/'))[0] ?? '';
            } elseif (preg_match('~/(?:embed|v|shorts|live)/([A-Za-z0-9_-]{6,20})~', $path, $match)) {
                $id = $match[1];
            } else {
                parse_str($query, $queryValues);
                $id = is_scalar($queryValues['v'] ?? null) ? (string) $queryValues['v'] : '';
            }

            if (preg_match('/^[A-Za-z0-9_-]{6,20}$/', $id)) {
                $params = ['autoplay' => '0', 'controls' => $this->videoControls ? '1' : '0', 'mute' => $this->videoMuted ? '1' : '0', 'playsinline' => '1', 'rel' => '0'];
                if ($this->videoLoop) { $params['loop'] = '1'; $params['playlist'] = $id; }
                return 'https://www.youtube-nocookie.com/embed/' . $id . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
            }
        }

        if (in_array($host, ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'], true)
            && preg_match('~/(?:video/)?([0-9]+)(?:/([A-Za-z0-9]+))?$~', rtrim($path, '/'), $match)) {
            $params = [];
            $privateHash = $match[2] ?? '';
            if ($privateHash === '' && $query !== '') {
                parse_str($query, $queryValues);
                $privateHash = is_scalar($queryValues['h'] ?? null) ? (string) $queryValues['h'] : '';
            }
            if ($privateHash !== '' && preg_match('/^[A-Za-z0-9]{4,64}$/', $privateHash)) {
                $params['h'] = $privateHash;
            }
            $params = array_merge(['autoplay' => '0', 'controls' => $this->videoControls ? '1' : '0', 'muted' => $this->videoMuted ? '1' : '0', 'playsinline' => '1', 'loop' => $this->videoLoop ? '1' : '0'], $params);
            return 'https://player.vimeo.com/video/' . $match[1] . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        }

        if (in_array($host, ['aparat.com', 'www.aparat.com'], true)
            && preg_match('~/(?:v|embed)/([A-Za-z0-9]+)~', $path, $match)) {
            return 'https://www.aparat.com/embed/' . $match[1];
        }

        if (in_array($host, ['namasha.com', 'www.namasha.com'], true)
            && preg_match('~/(?:v|embed)/([A-Za-z0-9]+)~', $path, $match)) {
            return 'https://www.namasha.com/embed/' . $match[1];
        }

        return '';
    }

    /** Render the legacy layer data model inside any independent visual engine. */
    public function renderLayers(array $slide): string
    {
        $layers = $slide['layers'] ?? [];
        if (!is_array($layers) || $layers === [] || !class_exists(\FpiSliderPro\Library\Responsive\LayerModel::class)) {
            return '';
        }

        $html = '<div class="fpi-slider-pro__layers" aria-label="Slide content">';
        foreach (array_slice($layers, 0, 30) as $layer) {
            if (!is_array($layer)) {
                continue;
            }

            $type = in_array(($layer['type'] ?? 'text'), ['text', 'heading', 'button', 'image', 'video', 'shape'], true)
                ? (string) $layer['type']
                : 'text';
            $content = $this->sanitizeContent((string) ($layer['content'] ?? ''));
            $link = $this->url((string) ($layer['link'] ?? ''));
            $model = is_array($layer['responsiveModel'] ?? null) ? $layer['responsiveModel'] : [];
            $deviceVariables = \FpiSliderPro\Library\Responsive\LayerModel::cssVariables($model);

            $x = max(0, min(100, (float) ($layer['x'] ?? 5)));
            $y = max(0, min(100, (float) ($layer['y'] ?? 5)));
            $zIndex = max(0, min(1000, (int) ($layer['z_index'] ?? 5)));
            $weight = in_array((string) ($layer['weight'] ?? '400'), ['400', '500', '600', '700', '800', '900'], true) ? (string) $layer['weight'] : '400';
            $lineHeight = max(0.8, min(3, (float) ($layer['line_height'] ?? 1.4)));
            $style = 'inset-inline-start:' . $x . '%;top:' . $y . '%;z-index:' . $zIndex . ';font-weight:' . $weight . ';line-height:' . $lineHeight . ';';

            foreach (($deviceVariables['desktop'] ?? []) as $name => $value) {
                $style .= '--fpi-layer-' . $name . ':' . $this->e((string) $value) . ';';
            }
            foreach (['tablet', 'mobile'] as $device) {
                foreach (($deviceVariables[$device] ?? []) as $name => $value) {
                    $style .= '--fpi-' . $device . '-' . $name . ':' . $this->e((string) $value) . ';';
                }
            }

            $delay = max(0, min(10000, (int) ($layer['delay'] ?? 0)));
            if ($delay > 0) { $style .= 'animation-delay:' . $delay . 'ms;'; }
            $color = preg_match('/^#[0-9a-f]{6}$/i', (string) ($layer['color'] ?? '')) ? (string) $layer['color'] : '';
            $size = max(0, min(200, (int) ($layer['size'] ?? 0)));
            $width = max(0, min(2000, (int) ($layer['width'] ?? 0)));
            $height = max(0, min(2000, (int) ($layer['height'] ?? 0)));
            $opacity = max(0, min(1, (float) ($layer['opacity'] ?? 1)));
            $rotate = max(-180, min(180, (int) ($layer['rotate'] ?? 0)));
            $padding = max(0, min(60, (int) ($layer['padding'] ?? 0)));
            $radius = max(0, min(100, (int) ($layer['radius'] ?? 0)));
            $background = preg_match('/^#[0-9a-f]{6}$/i', (string) ($layer['background'] ?? '')) ? (string) $layer['background'] : '';
            $borderWidth = max(0, min(20, (int) ($layer['borderWidth'] ?? 0)));
            $borderColor = preg_match('/^#[0-9a-f]{6}$/i', (string) ($layer['borderColor'] ?? '')) ? (string) $layer['borderColor'] : '';
            $shadow = in_array(($layer['shadow'] ?? 'none'), ['none', 'soft', 'strong'], true) ? (string) $layer['shadow'] : 'none';

            if ($color !== '' && $type !== 'shape') { $style .= 'color:' . $color . ';'; }
            if ($size > 0) { $style .= 'font-size:' . $size . 'px;'; }
            if ($width > 0) { $style .= 'width:' . $width . 'px;'; }
            if ($height > 0) { $style .= 'height:' . $height . 'px;'; }
            // Keep the layer's configured opacity independent from the entrance
            // animation, whose keyframes also animate the CSS opacity property.
            if ($opacity < 1) { $style .= 'filter:opacity(' . $opacity . ');'; }
            if ($rotate !== 0) { $style .= 'rotate:' . $rotate . 'deg;'; }
            if ($padding > 0) { $style .= 'padding:' . $padding . 'px;'; }
            if ($radius > 0) { $style .= 'border-radius:' . $radius . 'px;'; }
            if ($background !== '') { $style .= 'background-color:' . $background . ';'; }
            if ($borderWidth > 0 && $borderColor !== '') { $style .= 'border:' . $borderWidth . 'px solid ' . $borderColor . ';'; }
            if ($shadow === 'soft') { $style .= 'box-shadow:0 4px 14px rgba(0,0,0,.22);'; }
            elseif ($shadow === 'strong') { $style .= 'box-shadow:0 8px 26px rgba(0,0,0,.38);'; }
            if ($type === 'shape' && $color !== '') { $style .= 'background-color:' . $color . ';'; }

            $animation = in_array(($layer['anim'] ?? 'fade'), ['none', 'fade', 'up', 'down', 'start', 'end', 'zoom'], true) ? (string) ($layer['anim'] ?? 'fade') : 'fade';
            $classes = 'fpi-slider-pro__layer fpi-anim-' . $animation;
            foreach (['desktop', 'tablet', 'mobile'] as $device) {
                if (empty($layer[$device])) { $classes .= ' fpi-layer-hide-' . $device; }
            }
            if (($layer['responsive']['tablet']['anim'] ?? '') === 'none') { $classes .= ' fpi-layer-tablet-anim-none'; }
            if (($layer['responsive']['mobile']['anim'] ?? '') === 'none') { $classes .= ' fpi-layer-mobile-anim-none'; }

            $styleAttribute = ' style="' . $this->e($style) . '"';
            $classAttribute = $this->e($classes);
            $linkAttribute = $link !== '' ? ' href="' . $this->e($link) . '" rel="noopener noreferrer"' : '';
            $alt = $this->e(strip_tags($content));

            if ($type === 'button') {
                $buttonClass = $classAttribute . ' fpi-slider-pro__button';
                $html .= $link !== ''
                    ? '<a' . $linkAttribute . ' class="' . $buttonClass . '"' . $styleAttribute . '>' . $content . '</a>'
                    : '<span class="' . $buttonClass . '"' . $styleAttribute . '>' . $content . '</span>';
            } elseif ($type === 'heading') {
                $heading = '<h3 class="fpi-slider-pro__layer-heading">' . $content . '</h3>';
                $html .= $link !== ''
                    ? '<a' . $linkAttribute . ' class="' . $classAttribute . ' fpi-slider-pro__layer-link"' . $styleAttribute . '>' . $heading . '</a>'
                    : '<h3 class="' . $classAttribute . ' fpi-slider-pro__layer-heading"' . $styleAttribute . '>' . $content . '</h3>';
            } elseif ($type === 'image') {
                $image = $this->mediaUrl((string) ($layer['image'] ?? ''));
                if ($image !== '') {
                    $imageTag = '<img src="' . $this->e($image) . '" alt="' . $alt . '" class="fpi-layer-img" loading="lazy" decoding="async">';
                    $html .= $link !== ''
                        ? '<a' . $linkAttribute . ' class="' . $classAttribute . ' fpi-slider-pro__layer-link"' . $styleAttribute . '>' . $imageTag . '</a>'
                        : '<img src="' . $this->e($image) . '" alt="' . $alt . '" class="' . $classAttribute . ' fpi-layer-img"' . $styleAttribute . ' loading="lazy" decoding="async">';
                }
            } elseif ($type === 'video') {
                $video = $this->mediaUrl((string) ($layer['video'] ?? ''));
                if ($video !== '') {
                    $videoTag = '<video src="' . $this->e($video) . '" class="fpi-layer-video" controls playsinline preload="metadata" muted></video>';
                    $html .= $link !== ''
                        ? '<a' . $linkAttribute . ' class="' . $classAttribute . ' fpi-slider-pro__layer-link"' . $styleAttribute . '>' . $videoTag . '</a>'
                        : '<video src="' . $this->e($video) . '" class="' . $classAttribute . ' fpi-layer-video"' . $styleAttribute . ' controls playsinline preload="metadata" muted></video>';
                }
            } elseif ($type === 'shape') {
                $html .= $link !== ''
                    ? '<a' . $linkAttribute . ' class="' . $classAttribute . ' fpi-layer-shape fpi-slider-pro__layer-link"' . $styleAttribute . ' aria-label="' . $alt . '"></a>'
                    : '<div class="' . $classAttribute . ' fpi-layer-shape"' . $styleAttribute . ' aria-hidden="true"></div>';
            } else {
                $html .= $link !== ''
                    ? '<a' . $linkAttribute . ' class="' . $classAttribute . ' fpi-slider-pro__layer-link"' . $styleAttribute . '>' . $content . '</a>'
                    : '<div class="' . $classAttribute . '"' . $styleAttribute . '>' . $content . '</div>';
            }
        }

        return $html . '</div>';
    }

    /**
     * Allow a deliberately small formatting subset and remove every attribute.
     * strip_tags() alone is insufficient because it preserves event-handler
     * attributes on allowed elements (for example, onclick on a <span>).
     */
    protected function sanitizeContent(string $html): string
    {
        $html = trim($html);
        if (strlen($html) > 65536) {
            $html = substr($html, 0, 65536);
        }

        if ($html === '') {
            return '';
        }

        if (!class_exists(\DOMDocument::class)) {
            // Fail closed on hosts without ext-dom rather than retaining
            // potentially executable attributes from user-authored content.
            return htmlspecialchars(strip_tags($html), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        $previous = libxml_use_internal_errors(true);

        try {
            $document = new \DOMDocument('1.0', 'UTF-8');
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
        } catch (\Throwable $exception) {
            return htmlspecialchars(strip_tags($html), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function sanitizeChildren(\DOMNode $parent): void
    {
        $allowed = ['p', 'br', 'strong', 'b', 'em', 'i', 'ul', 'ol', 'li', 'span'];
        $removeWithContent = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template'];

        // Snapshot the live NodeList before mutating it.
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof \DOMComment || $child instanceof \DOMProcessingInstruction) {
                $parent->removeChild($child);
                continue;
            }

            if (!$child instanceof \DOMElement) {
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
        $buttonText = (string) ($s['button_text'] ?? '');
        if ($buttonText === 'MOD_FPI_SLIDER_PRO_READ_MORE') {
            $buttonText = \Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_READ_MORE');
        }
        $button = $this->e($buttonText);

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
