<?php
declare(strict_types=1);
namespace FpiSliderPro\Site\Visual;
defined('_JEXEC') or die;

$rendererDir = __DIR__ . '/Renderers/';
foreach (['RendererInterface.php','AbstractRenderer.php','CinematicHeroRenderer.php','EditorialSplitRenderer.php','ProductShowcaseRenderer.php','Coverflow3DRenderer.php','BentoShowcaseRenderer.php','LuxuryMinimalRenderer.php','HorizontalCardsRenderer.php','VerticalStoryRenderer.php','ThumbnailGalleryRenderer.php','FullscreenGalleryRenderer.php','VideoShowcaseRenderer.php','PortfolioSliderRenderer.php','RendererRegistry.php'] as $rendererFile) {
    $rendererPath = $rendererDir . $rendererFile;
    if (!is_file($rendererPath)) {
        \Joomla\CMS\Log\Log::add('FPI Slider Pro renderer file is missing: ' . $rendererFile, \Joomla\CMS\Log\Log::ERROR, 'fpi_slider');
        return;
    }
    require_once $rendererPath;
}

/** Server-side renderer for the new independent visual engines. */
final class EngineRenderer
{
    public static function render(array $slides, string $engine, string $skin, string $motion, string $id, array $options = []): string
    {
        $slides = array_values(array_filter($slides, 'is_array'));
        if ($slides === []) {
            return '';
        }

        if (!class_exists(\FpiSliderPro\Library\Visual\VisualConfiguration::class)) {
            return '';
        }
        $visualConfig = \FpiSliderPro\Library\Visual\VisualConfiguration::normalize([
            'engine' => $engine,
            'skin' => $skin,
            'motion' => $motion,
            'engine_settings' => is_array($options['engineSettings'] ?? null) ? $options['engineSettings'] : [],
        ]);
        $engine = $visualConfig['engine'];
        $skin = $visualConfig['skin'];
        $motion = $visualConfig['motion'];
        $requestedHeightMode = $options['heightMode'] ?? 'fixed';
        $heightMode = in_array($requestedHeightMode, ['fixed', 'auto', 'aspect'], true) ? $requestedHeightMode : 'fixed';
        $height = max(180, min(1600, (int) ($options['height'] ?? 500)));
        $heightTablet = max(160, min(1200, (int) ($options['heightTablet'] ?? 400)));
        $heightMobile = max(140, min(900, (int) ($options['heightMobile'] ?? 300)));
        $maxWidth = max(0, min(2400, (int) ($options['maxWidth'] ?? 0)));
        $speed = max(1000, min(30000, (int) ($options['speed'] ?? 5000)));
        $autoplay = filter_var($options['autoplay'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $pauseOnHover = filter_var($options['pauseOnHover'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $videoAutoplay = filter_var($options['videoAutoplay'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $videoControls = filter_var($options['videoControls'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $videoMuted = filter_var($options['videoMuted'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $videoLoop = filter_var($options['videoLoop'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $loop = filter_var($options['loop'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $drag = filter_var($options['drag'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $mousewheel = filter_var($options['mousewheel'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $showNavigation = filter_var($options['showNavigation'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $showPagination = filter_var($options['showPagination'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $requestedPaginationType = $options['paginationType'] ?? 'dots';
        $paginationType = in_array($requestedPaginationType, ['dots', 'fraction', 'thumbnails'], true) ? $requestedPaginationType : 'dots';
        $showProgress = filter_var($options['showProgress'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $showPlayPause = filter_var($options['showPlayPause'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $showFullscreen = filter_var($options['showFullscreen'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $requestedNavStyle = $options['navStyle'] ?? 'glass';
        $navStyle = in_array($requestedNavStyle, ['glass', 'solid', 'minimal', 'square'], true) ? $requestedNavStyle : 'glass';
        $requestedPaginationStyle = $options['paginationStyle'] ?? 'dots';
        $paginationStyle = in_array($requestedPaginationStyle, ['dots', 'pill', 'line', 'numbers'], true) ? $requestedPaginationStyle : 'dots';
        $transitionSpeed = max(100, min(3000, (int) ($options['transitionSpeed'] ?? 800)));
        $kenBurns = filter_var($options['kenBurns'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $hoverZoom = filter_var($options['hoverZoom'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $mouseParallax = filter_var($options['mouseParallax'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $requestedObjectFit = $options['objectFit'] ?? 'cover';
        $objectFit = in_array($requestedObjectFit, ['cover', 'contain'], true) ? $requestedObjectFit : 'cover';
        $requestedMediaEdge = $options['mediaEdge'] ?? 'none';
        $mediaEdge = in_array($requestedMediaEdge, ['none', 'wave'], true) ? $requestedMediaEdge : 'none';
        // Skin tokens are controlled by the selected skin class, not inline overrides.
        $style = '--fpi-engine-height:' . $height . 'px;--fpi-engine-height-tablet:' . $heightTablet . 'px;--fpi-engine-height-mobile:' . $heightMobile . 'px;--fpi-engine-max-width:' . ($maxWidth > 0 ? $maxWidth . 'px' : 'none') . ';--fpi-engine-object-fit:' . $objectFit . ';--fpi-engine-transition-speed:' . $transitionSpeed . 'ms;';
        $effectClasses = [];
        if ($kenBurns) $effectClasses[] = 'fpi-kenburns';
        if ($hoverZoom) $effectClasses[] = 'fpi-hover-zoom';
        if ($mouseParallax) $effectClasses[] = 'fpi-mouse-parallax';
        $effectClass = $effectClasses ? ' ' . implode(' ', $effectClasses) : '';
        $html = '<section id="' . self::e($id) . '" class="fpi-visual-engine fpi-engine-height-' . self::e($heightMode) . ' fpi-engine-edge-' . self::e($mediaEdge) . ' fpi-engine-' . self::e($engine) . ' fpi-skin-' . self::e($skin) . ' fpi-motion-' . self::e($motion) . ' fpi-nav-style-' . self::e($navStyle) . ' fpi-pagination-style-' . self::e($paginationStyle) . $effectClass . '" style="' . self::e($style) . '" data-fpi-engine="' . self::e($engine) . '" data-autoplay="' . ($autoplay ? '1' : '0') . '" data-speed="' . $speed . '" data-pause-on-hover="' . ($pauseOnHover ? '1' : '0') . '" data-video-autoplay="' . ($videoAutoplay ? '1' : '0') . '" data-video-controls="' . ($videoControls ? '1' : '0') . '" data-video-muted="' . ($videoMuted ? '1' : '0') . '" data-video-loop="' . ($videoLoop ? '1' : '0') . '" data-loop="' . ($loop ? '1' : '0') . '" data-drag="' . ($drag ? '1' : '0') . '" data-mousewheel="' . ($mousewheel ? '1' : '0') . '" aria-roledescription="carousel">';
        $html .= '<div class="fpi-engine-track" data-fpi-track>';
        foreach ($slides as $i => $slide) {
            if (!is_array($slide)) continue;
            $html .= self::renderSlide($slide, $engine, (int)$i, count($slides), $options);
        }
        $html .= '</div>';
        if (($engine === 'thumbnail_gallery' || ($showPagination && $paginationType === 'thumbnails')) && count($slides) > 1) {
            $html .= '<nav class="fpi-thumbnail-nav" aria-label="Slide thumbnails">';
            foreach ($slides as $thumbIndex => $thumbSlide) {
                if (!is_array($thumbSlide)) { continue; }
                $thumbImage = self::safeUrl((string) ($thumbSlide['image'] ?? $thumbSlide['video_poster'] ?? ''));
                $thumbTitle = self::e((string) ($thumbSlide['title'] ?? ('Slide ' . ($thumbIndex + 1))));
                $html .= '<button type="button" class="fpi-thumbnail-button' . ($thumbIndex === 0 ? ' is-active' : '') . '" data-fpi-thumb="' . (int) $thumbIndex . '" aria-label="' . $thumbTitle . '" aria-pressed="' . ($thumbIndex === 0 ? 'true' : 'false') . '">';
                if ($thumbImage !== '') {
                    $html .= '<img src="' . self::e($thumbImage) . '" alt="" loading="lazy">';
                } else {
                    $html .= '<span>' . sprintf('%02d', $thumbIndex + 1) . '</span>';
                }
                $html .= '</button>';
            }
            $html .= '</nav>';
        }
        if (count($slides) > 1 && ($showNavigation || $showPagination || $showPlayPause || $showFullscreen)) {
            $html .= '<div class="fpi-engine-controls">';
            if ($showNavigation) $html .= '<button type="button" data-fpi-prev aria-label="Previous slide">‹</button>';
            if ($showPagination && $paginationType === 'fraction') $html .= '<span data-fpi-counter>01 / ' . sprintf('%02d', count($slides)) . '</span>';
            if ($showPagination && $paginationType === 'dots') {
                $html .= '<nav class="fpi-engine-pagination" aria-label="Slide pagination">';
                foreach ($slides as $dotIndex => $_slide) {
                    $dotLabel = $paginationStyle === 'numbers' ? (string) ($dotIndex + 1) : '';
                    $html .= '<button type="button" data-fpi-dot="' . (int) $dotIndex . '" aria-label="Go to slide ' . (int) ($dotIndex + 1) . '" aria-pressed="' . ($dotIndex === 0 ? 'true' : 'false') . '">' . $dotLabel . '</button>';
                }
                $html .= '</nav>';
            }
            if ($showPlayPause) $html .= '<button type="button" data-fpi-playpause aria-label="Pause autoplay" aria-pressed="false">Ⅱ</button>';
            if ($showFullscreen) $html .= '<button type="button" data-fpi-fullscreen aria-label="Toggle fullscreen">⛶</button>';
            if ($showNavigation) $html .= '<button type="button" data-fpi-next aria-label="Next slide">›</button>';
            $html .= '</div>';
        }
        if ($showProgress && count($slides) > 1) {
            $html .= '<div class="fpi-engine-progress" role="progressbar" aria-label="Slide progress" aria-valuemin="0" aria-valuemax="' . count($slides) . '" aria-valuenow="1"><span data-fpi-progress></span></div>';
        }
        $html .= '</section>';
        return $html;
    }

    private static function renderSlide(array $s, string $engine, int $index, int $total, array $options = []): string
    {
        $renderer = \FpiSliderPro\Site\Visual\Renderers\RendererRegistry::get($engine);
        if (!$renderer) {
            return '';
        }

        $renderer->setMediaOptions($options);
        $html = $renderer->render($s, $index, $total);
        $layers = $renderer->renderLayers($s);
        if ($layers !== '') {
            $closingTag = strrpos($html, '</article>');
            if ($closingTag !== false) {
                $html = substr($html, 0, $closingTag) . $layers . substr($html, $closingTag);
            }
        }

        return $html;
    }

    private static function safeMedia(string $url): string { return self::safeUrl($url); }
    private static function safeUrl(string $url): string
    {
        return \FpiSliderPro\Library\Security\UrlValidator::validateMedia($url);
    }
    private static function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
}
