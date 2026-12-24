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
    private const COMPATIBILITY = [
        'cinematic_hero'=>self::SKINS,
        'editorial_split'=>['clean_minimal','bold_editorial','corporate_premium','dark_luxury'],
        'product_showcase'=>['clean_minimal','glass_modern','corporate_premium','dark_luxury','neon_creative'],
        'coverflow_3d'=>['dark_luxury','glass_modern','neon_creative'],
        'bento_showcase'=>['clean_minimal','glass_modern','bold_editorial','corporate_premium','neon_creative'],
        'luxury_minimal'=>['dark_luxury','clean_minimal','corporate_premium'],
        'horizontal_cards'=>['clean_minimal','glass_modern','corporate_premium','bold_editorial'],
        'vertical_story'=>['dark_luxury','clean_minimal','bold_editorial','neon_creative'],
        'thumbnail_gallery'=>['clean_minimal','dark_luxury','corporate_premium'],
        'fullscreen_gallery'=>['dark_luxury','clean_minimal','glass_modern'],
        'video_showcase'=>['dark_luxury','glass_modern','corporate_premium','neon_creative'],
        'portfolio_slider'=>['dark_luxury','clean_minimal','bold_editorial','corporate_premium','neon_creative'],
    ];

    public static function render(array $slides, string $engine, string $skin, string $motion, string $id, array $options = []): string
    {
        if (!in_array($engine, self::ENGINES, true)) $engine = 'cinematic_hero';
        if (!in_array($skin, self::COMPATIBILITY[$engine] ?? [], true)) $skin = (self::COMPATIBILITY[$engine][0] ?? 'clean_minimal');
        $motion = preg_match('/^[a-z0-9_-]{1,32}$/', $motion) ? $motion : 'fade';
        $skinTokens = self::tokens($skin);
        $requestedHeightMode = $options['heightMode'] ?? 'fixed';
        $heightMode = in_array($requestedHeightMode, ['fixed', 'auto', 'aspect'], true) ? $requestedHeightMode : 'fixed';
        $height = max(180, min(1600, (int) ($options['height'] ?? 500)));
        $heightTablet = max(160, min(1200, (int) ($options['heightTablet'] ?? 400)));
        $heightMobile = max(140, min(900, (int) ($options['heightMobile'] ?? 300)));
        $maxWidth = max(0, min(2400, (int) ($options['maxWidth'] ?? 0)));
        $objectFit = in_array(($options['objectFit'] ?? 'cover'), ['cover', 'contain'], true) ? $options['objectFit'] : 'cover';
        $mediaEdge = in_array(($options['mediaEdge'] ?? 'none'), ['none', 'wave'], true) ? $options['mediaEdge'] : 'none';
        $style = '--fpi-v-surface:' . $skinTokens[0] . ';--fpi-v-surface-alt:' . $skinTokens[1] . ';--fpi-v-text:' . $skinTokens[2] . ';--fpi-v-muted:' . $skinTokens[3] . ';--fpi-v-accent:' . $skinTokens[4] . ';--fpi-v-radius:' . $skinTokens[5] . ';--fpi-v-shadow:' . $skinTokens[6] . ';--fpi-engine-height:' . $height . 'px;--fpi-engine-height-tablet:' . $heightTablet . 'px;--fpi-engine-height-mobile:' . $heightMobile . 'px;--fpi-engine-max-width:' . ($maxWidth > 0 ? $maxWidth . 'px' : 'none') . ';--fpi-engine-object-fit:' . $objectFit . ';';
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
        return $renderer ? $renderer->render($s, $index, $total) : '';
    }

    private static function tokens(string $skin): array
    {
        return match ($skin) {
            'dark_luxury' => ['#111111','#211d17','#f8f4eb','#b8ad9c','#c9a96e','4px','0 24px 70px rgba(0,0,0,.34)'],
            'glass_modern' => ['rgba(20,25,40,.62)','rgba(255,255,255,.13)','#ffffff','#d5d9e3','#9b8cff','22px','0 18px 55px rgba(0,0,0,.22)'],
            'bold_editorial' => ['#f2efe8','#e5dfd2','#171512','#5f5a51','#e34b32','0px','none'],
            'corporate_premium' => ['#101d35','#1a2d4c','#f7f9fc','#b8c4d6','#68a5ff','12px','0 18px 48px rgba(4,14,32,.24)'],
            'neon_creative' => ['#090b18','#15152b','#f6f3ff','#b7b2d3','#b65cff','16px','0 0 34px rgba(182,92,255,.24)'],
            default => ['#ffffff','#f4f5f7','#17191d','#737983','#2563eb','10px','0 12px 32px rgba(20,30,50,.08)'],
        };
    }
    private static function safeMedia(string $url): string { return self::safeUrl($url); }
    private static function safeUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '' || preg_match('/[\x00-\x20]/', $url) || preg_match('/^(javascript|data|vbscript):/i', $url)) return '';
        if (str_starts_with($url, '/') || str_starts_with($url, '#') || str_starts_with($url, './') || str_starts_with($url, '../')) return $url;
        return filter_var($url, FILTER_VALIDATE_URL) && in_array(strtolower((string)parse_url($url, PHP_URL_SCHEME)), ['http','https'], true) ? $url : '';
    }
    private static function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
}
