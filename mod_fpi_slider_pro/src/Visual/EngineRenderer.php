<?php
declare(strict_types=1);
namespace FpiSliderPro\Site\Visual;
defined('_JEXEC') or die;

$rendererDir = __DIR__ . '/Renderers/';
foreach (['RendererInterface.php','AbstractRenderer.php','CinematicHeroRenderer.php','EditorialSplitRenderer.php','ProductShowcaseRenderer.php','Coverflow3DRenderer.php','BentoShowcaseRenderer.php','LuxuryMinimalRenderer.php','HorizontalCardsRenderer.php','VerticalStoryRenderer.php','ThumbnailGalleryRenderer.php','FullscreenGalleryRenderer.php','VideoShowcaseRenderer.php','PortfolioSliderRenderer.php','RendererRegistry.php'] as $rendererFile) {
    require_once $rendererDir . $rendererFile;
}

/** Server-side renderer for the new independent visual engines. */
final class EngineRenderer
{
    private const ENGINES = ['cinematic_hero','editorial_split','product_showcase','coverflow_3d','bento_showcase','luxury_minimal','horizontal_cards','vertical_story','thumbnail_gallery','fullscreen_gallery','video_showcase','portfolio_slider'];
    private const SKINS = ['dark_luxury','clean_minimal','glass_modern','bold_editorial','corporate_premium','neon_creative'];
    private const MOTIONS = ['slide','fade','parallax','zoom','morph','three_d'];
    public static function render(array $slides, string $engine, string $skin, string $motion, string $id, array $options = []): string
    {
        if (!in_array($engine, self::ENGINES, true)) $engine = 'cinematic_hero';
        if (!in_array($skin, self::SKINS, true)) $skin = 'dark_luxury';
        if (!in_array($motion, self::MOTIONS, true)) $motion = 'fade';
        $requestedHeightMode = $options['heightMode'] ?? 'fixed';
        $heightMode = in_array($requestedHeightMode, ['fixed', 'auto', 'aspect'], true) ? $requestedHeightMode : 'fixed';
        $height = max(180, min(1600, (int) ($options['height'] ?? 500)));
        $heightTablet = max(160, min(1200, (int) ($options['heightTablet'] ?? 400)));
        $heightMobile = max(140, min(900, (int) ($options['heightMobile'] ?? 300)));
        $maxWidth = max(0, min(2400, (int) ($options['maxWidth'] ?? 0)));
        $speed = max(1500, min(30000, (int) ($options['speed'] ?? 5000)));
        $autoplay = filter_var($options['autoplay'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $pauseOnHover = filter_var($options['pauseOnHover'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $videoAutoplay = filter_var($options['videoAutoplay'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $objectFit = in_array(($options['objectFit'] ?? 'cover'), ['cover', 'contain'], true) ? $options['objectFit'] : 'cover';
        $mediaEdge = in_array(($options['mediaEdge'] ?? 'none'), ['none', 'wave'], true) ? $options['mediaEdge'] : 'none';
        // Skin tokens are controlled by the selected skin class, not inline overrides.
        $style = '--fpi-engine-height:' . $height . 'px;--fpi-engine-height-tablet:' . $heightTablet . 'px;--fpi-engine-height-mobile:' . $heightMobile . 'px;--fpi-engine-max-width:' . ($maxWidth > 0 ? $maxWidth . 'px' : 'none') . ';--fpi-engine-object-fit:' . $objectFit . ';';
        $html = '<section id="' . self::e($id) . '" class="fpi-visual-engine fpi-engine-height-' . self::e($heightMode) . ' fpi-engine-edge-' . self::e($mediaEdge) . ' fpi-engine-' . self::e($engine) . ' fpi-skin-' . self::e($skin) . ' fpi-motion-' . self::e($motion) . '" style="' . self::e($style) . '" data-fpi-engine="' . self::e($engine) . '" data-autoplay="' . (!empty($options['autoplay']) ? '1' : '0') . '" data-speed="' . (int)($options['speed'] ?? 5000) . '" data-pause-on-hover="' . (!empty($options['pauseOnHover']) ? '1' : '0') . '" data-video-autoplay="' . (!empty($options['videoAutoplay']) ? '1' : '0') . '" aria-roledescription="carousel">';
        $html .= '<div class="fpi-engine-track" data-fpi-track>';
        foreach ($slides as $i => $slide) {
            if (!is_array($slide)) continue;
            $html .= self::renderSlide($slide, $engine, (int)$i, count($slides));
        }
        $html .= '</div>';
        if ($engine === 'thumbnail_gallery' && count($slides) > 1) {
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
        if (count($slides) > 1) {
            $html .= '<div class="fpi-engine-controls"><button type="button" data-fpi-prev aria-label="Previous slide">‹</button><span data-fpi-counter>01 / ' . sprintf('%02d', count($slides)) . '</span><button type="button" data-fpi-next aria-label="Next slide">›</button></div>';
        }
        $html .= '</section>';
        return $html;
    }

    private static function renderSlide(array $s, string $engine, int $index, int $total): string
    {
        $renderer = \FpiSliderPro\Site\Visual\Renderers\RendererRegistry::get($engine);
        if (!$renderer) {
            return '';
        }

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
