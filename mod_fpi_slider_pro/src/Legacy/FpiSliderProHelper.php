<?php
/**
 * FPI Slider Pro Helper Class
 * 
 * @package     FPI Slider Pro
 * @subpackage  Site.Helper
 * @author      Seyed Abdolrashid Hosseini
 * @copyright   (C) 2026 Fasle Paeiz Iranian
 * @license     GNU General Public License version 2 or later
 * @version     13.0.3
 * @since       1.0.0
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Filter\InputFilter;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

class FpiSliderProHelper
{
    protected static array $ogAdded = ['image' => false, 'title' => false, 'type' => false, 'description' => false];
    protected $app;

    public function __construct($app = null) { 
        $this->app = $app ?? Factory::getApplication(); 
    }

    public function isAmpRequest(Registry $params): bool {
        if (!(bool) $params->get('amp_support', 0)) { return false; }
        $ampVar = $this->app->getInput()->getInt('amp', 0);
        $path = (string) Uri::getInstance()->getPath();
        return $ampVar === 1 || strpos($path, '/amp/') !== false || substr($path, -4) === '/amp';
    }

    public function getSlides(Registry $params): array {
        try {
            $slides = $params->get('source_type', 'custom') === 'articles'
                ? $this->getArticleSlides($params)
                : $this->getCustomSlides($params);

            if ((bool) $params->get('random', 0) && count($slides) > 1) {
                shuffle($slides);
            }

            return $slides;
        } catch (\Throwable $e) {
            Log::add('FPI getSlides: ' . $e->getMessage(), Log::ERROR, 'fpi_slider');
            return [];
        }
    }

    public function getSettings(Registry $params): array {
        $sz = static function ($v, $f) {
            $v = trim((string) $v);
            if (!preg_match('/^(?:\d+(?:\.\d+)?)(?:px|vh|vw|svh|lvh|dvh|rem|em|%)$/i', $v)) {
                return $f;
            }
            $number = (float) preg_replace('/(?:px|vh|vw|svh|lvh|dvh|rem|em|%)$/i', '', $v);
            return $number >= 0 && $number <= 10000 ? $v : $f;
        };
        
        return [
            'autoplay' => (bool)$params->get('autoplay', 1),
            'videoAutoplay' => (bool)$params->get('video_autoplay', 0),
            'videoControls' => (bool)$params->get('video_controls', 1),
            'videoMuted' => (bool)$params->get('video_muted', 1),
            'videoLoop' => (bool)$params->get('video_loop', 1),
            'speed' => max(1000, min(30000, (int)$params->get('speed', 5000))),
            'transitionSpeed' => max(100, min(3000, (int)$params->get('transition_speed', 800))),
            'animation' => in_array($params->get('animation','fade'), ['fade','slide','zoom','clip','curtain','flip'], true) ? $params->get('animation') : 'fade',
            'layoutMode' => in_array($params->get('layout_mode','slider'), ['slider','carousel','coverflow','vertical','stack','showcase'], true) ? $params->get('layout_mode') : 'slider',
            'slidesPerView' => max(1, min(5, (float)$params->get('slides_per_view', 2))),
            'slidesPerViewTablet' => max(1, min(4, (float)$params->get('slides_per_view_tablet', 2))),
            'slidesPerViewMobile' => max(1, min(2, (float)$params->get('slides_per_view_mobile', 1))),
            'spaceBetween' => max(0, min(80, (int)$params->get('space_between', 12))),
            'spaceBetweenTablet' => max(0, min(60, (int)$params->get('space_between_tablet', 12))),
            'spaceBetweenMobile' => max(0, min(40, (int)$params->get('space_between_mobile', 8))),
            'divider' => in_array($params->get('divider','none'), ['none','wave','slant','curve'], true) ? $params->get('divider') : 'none',
            'splitText' => (bool)$params->get('split_text', 0),
            'kenBurns' => (bool)$params->get('kenburns', 0),
            'hoverZoom' => (bool)$params->get('hover_zoom', 0),
            'loop' => (bool)$params->get('loop', 1),
            'random' => (bool)$params->get('random', 0),
            'pauseOnHover' => (bool)$params->get('pause_on_hover', 1),
            'drag' => (bool)$params->get('drag', 1),
            'mouseParallax' => (bool)$params->get('mouse_parallax', 0),
            'showNavigation' => (bool)$params->get('show_navigation', 1),
            'showPagination' => (bool)$params->get('show_pagination', 1),
            'paginationType' => in_array($params->get('pagination_type','dots'), ['dots','fraction','thumbnails'], true) ? $params->get('pagination_type') : 'dots',
            'showProgress' => (bool)$params->get('show_progress', 0),
            'showPlayPause' => (bool)$params->get('show_playpause', 0),
            'showFullscreen' => (bool)$params->get('show_fullscreen', 0),
            'mousewheel' => (bool)$params->get('mousewheel', 0),
            'design' => in_array($params->get('design','classic'), ['classic','minimal','hero','modern','magazine','neon','aurora','brutalism','cinematic','split','polaroid','luxury','swiss'], true) ? $params->get('design') : 'classic',
            'darkMode' => in_array($params->get('dark_mode','off'), ['auto','on','off'], true) ? $params->get('dark_mode') : 'off',
            'fontMode' => in_array($params->get('font_mode','inherit'), ['inherit','system','custom'], true) ? $params->get('font_mode') : 'inherit',
            'fontFamily' => preg_replace('/[^\p{L}\p{N}\s,._\'-]/u', '', trim((string)$params->get('font_family',''))),
            'navStyle' => in_array($params->get('nav_style','glass'), ['glass','solid','minimal','square'], true) ? $params->get('nav_style') : 'glass',
            'paginationStyle' => in_array($params->get('pagination_style','dots'), ['dots','pill','line','numbers'], true) ? $params->get('pagination_style') : 'dots',
            'accentColor' => preg_match('/^#[0-9a-f]{6}$/i', (string)$params->get('accent_color','#2563eb')) ? $params->get('accent_color') : '#2563eb',
            'accentColor2' => preg_match('/^#[0-9a-f]{6}$/i', (string)$params->get('accent_color_2','#7c3aed')) ? $params->get('accent_color_2') : '#7c3aed',
            'textColor' => preg_match('/^#[0-9a-f]{6}$/i', (string)$params->get('text_color','#ffffff')) ? $params->get('text_color') : '#ffffff',
            'mutedColor' => preg_match('/^#[0-9a-f]{6}$/i', (string)$params->get('muted_color','#d1d5db')) ? $params->get('muted_color') : '#d1d5db',
            'titleSize' => max(1.2, min(6, (float)$params->get('title_size',3.7))),
            'descriptionSize' => max(.75, min(2, (float)$params->get('description_size',1.25))),
            'contentMaxWidth' => max(280, min(1400, (int)$params->get('content_max_width',900))),
            'titleWeight' => max(300, min(900, (int)$params->get('title_weight',800))),
            'heightMode' => in_array($params->get('height_mode','fixed'), ['fixed','auto','aspect'], true) ? $params->get('height_mode') : 'fixed',
            'height' => $sz($params->get('height','500px'), '500px'),
            'heightTablet' => $sz($params->get('height_tablet','400px'), '400px'),
            'heightMobile' => $sz($params->get('height_mobile','300px'), '300px'),
            'objectFit' => in_array($params->get('object_fit','cover'), ['cover','contain'], true) ? $params->get('object_fit') : 'cover',
            'overlayColor' => preg_match('/^#[0-9a-f]{6}$/i', (string)$params->get('overlay_color','#000000')) ? $params->get('overlay_color') : '#000000',
            'overlayOpacity' => max(0, min(90, (int)$params->get('overlay_opacity', 40))) / 100,
            'contentPosition' => in_array($params->get('content_position','middle-center'), ['top-start','top-center','top-end','middle-start','middle-center','middle-end','bottom-start','bottom-center','bottom-end'], true) ? $params->get('content_position') : 'middle-center',
            'textAlign' => in_array($params->get('text_align','center'), ['start','center','end'], true) ? $params->get('text_align') : 'center',
            'buttonStyle' => in_array($params->get('button_style','solid'), ['solid','outline','rounded'], true) ? $params->get('button_style') : 'solid',
            'radius' => max(0, min(100, (int)$params->get('radius', 0))),
            'shadow' => (bool)$params->get('shadow', 0),
            'customClass' => $this->sanitizeClassTokens((string) $params->get('custom_class', '')), 
            'moduleClassSfx' => $this->sanitizeClassTokens((string) $params->get('moduleclass_sfx', '')),
        ];
    }

    protected function normalizeArray($raw): array {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) { return $decoded; }
            return [];
        }
        if ($raw instanceof Registry) { return $raw->toArray(); }
        if (is_object($raw)) {
            $json = json_encode($raw);
            if (!is_string($json)) { return []; }
            $decoded = json_decode($json, true);
            return is_array($decoded) ? $decoded : [];
        }
        if (is_array($raw)) { return $raw; }
        return [];
    }

    protected function isEmptyAfterNormalize($data): bool {
        return empty($this->normalizeArray($data));
    }

    protected function scalarString($value): string {
        return is_scalar($value) ? (string) $value : '';
    }

    protected function scalarNumber($value, float $default = 0): float {
        return is_scalar($value) && is_numeric($value) ? (float) $value : $default;
    }

    protected function getCustomSlides(Registry $params): array {
        $raw = $this->normalizeArray($params->get('slides', []));
        if (empty($raw)) { return []; }

        $slides = [];
        foreach ($raw as $item) {
            if (count($slides) >= 50) { break; }
            if ($this->isEmptyAfterNormalize($item)) { continue; }
            $item = $this->normalizeArray($item);

            $title = $this->truncateText(strip_tags($this->scalarString($item['title'] ?? '')), 255);
            $typeValue = $this->scalarString($item['type'] ?? 'image');
            $type = in_array($typeValue, ['image', 'video', 'text'], true) ? $typeValue : 'image';
            $image = $this->getMediaUrl(\FpiSliderPro\Library\Security\UrlValidator::validateMedia($this->scalarString($item['image'] ?? '')));
            $imageAlt = $this->truncateText(strip_tags($this->scalarString($item['image_alt'] ?? '')), 250);
            $video = $this->getMediaUrl(\FpiSliderPro\Library\Security\UrlValidator::validateMedia($this->scalarString($item['video'] ?? '')));
            $videoPoster = $this->getMediaUrl(\FpiSliderPro\Library\Security\UrlValidator::validateMedia($this->scalarString($item['video_poster'] ?? '')));
            $videoUrl = \FpiSliderPro\Library\Security\UrlValidator::validateHttpUrl($this->scalarString($item['video_url'] ?? ''));
            $content = $this->sanitizeRichText($this->scalarString($item['content'] ?? ''), 5000);
            $link = \FpiSliderPro\Library\Security\UrlValidator::validate($this->scalarString($item['link'] ?? ''));
            $buttonText = $this->truncateText(strip_tags($this->scalarString($item['button_text'] ?? '')), 100);
            $layers = $this->processLayers($item['layers'] ?? []);

            // A slide must contain renderable content. A button is meaningful only with a destination.
            $has = $image !== '' || $video !== '' || $videoUrl !== '' || $title !== '' || $content !== ''
                || !empty($layers) || ($buttonText !== '' && $link !== '');
            if (!$has) { continue; }

            $delayValue = $item['delay'] ?? 0;
            $delay = is_numeric($delayValue) ? max(0, min(30000, (int) $delayValue)) : 0;
            $target = $this->scalarString($item['link_target'] ?? '_self');

            // Optional per-slide appearance overrides; invalid or empty values inherit module settings.
            $slideObjectFit = $this->scalarString($item['slide_object_fit'] ?? 'inherit');
            $slideObjectFit = in_array($slideObjectFit, ['cover', 'contain'], true) ? $slideObjectFit : '';
            $useSlideOverlayColor = in_array(strtolower($this->scalarString($item['slide_overlay_use_custom'] ?? '0')), ['1', 'true', 'yes', 'on'], true);
            $slideOverlayColor = $useSlideOverlayColor ? $this->scalarString($item['slide_overlay_color'] ?? '') : '';
            $slideOverlayColor = preg_match('/^#[0-9a-f]{6}$/i', $slideOverlayColor) ? strtolower($slideOverlayColor) : '';
            $slideOverlayOpacityRaw = $item['slide_overlay_opacity'] ?? '';
            $slideOverlayOpacity = ($slideOverlayOpacityRaw !== '' && is_numeric($slideOverlayOpacityRaw))
                ? max(0, min(90, (int) $slideOverlayOpacityRaw)) : null;
            $slideContentPosition = $this->scalarString($item['slide_content_position'] ?? 'inherit');
            $slideContentPosition = in_array($slideContentPosition, ['top-start','top-center','top-end','middle-start','middle-center','middle-end','bottom-start','bottom-center','bottom-end'], true) ? $slideContentPosition : '';
            $slideTextAlign = $this->scalarString($item['slide_text_align'] ?? 'inherit');
            $slideTextAlign = in_array($slideTextAlign, ['start','center','end'], true) ? $slideTextAlign : '';
            $slideButtonStyle = $this->scalarString($item['slide_button_style'] ?? 'inherit');
            $slideButtonStyle = in_array($slideButtonStyle, ['solid','outline','rounded'], true) ? $slideButtonStyle : '';
            $slideTitleColorCustom = in_array(strtolower($this->scalarString($item['slide_title_color_custom'] ?? '0')), ['1','true','yes','on'], true);
            $slideTitleColor = $slideTitleColorCustom ? strtolower($this->scalarString($item['slide_title_color'] ?? '')) : '';
            if (!preg_match('/^#[0-9a-f]{6}$/', $slideTitleColor)) { $slideTitleColor = ''; }
            $slideTitleSizeRaw = $item['slide_title_size'] ?? '';
            $slideTitleSize = ($slideTitleSizeRaw !== '' && is_numeric($slideTitleSizeRaw)) ? max(8, min(120, (int) $slideTitleSizeRaw)) : null;
            $slideContentColorCustom = in_array(strtolower($this->scalarString($item['slide_content_color_custom'] ?? '0')), ['1','true','yes','on'], true);
            $slideContentColor = $slideContentColorCustom ? strtolower($this->scalarString($item['slide_content_color'] ?? '')) : '';
            if (!preg_match('/^#[0-9a-f]{6}$/', $slideContentColor)) { $slideContentColor = ''; }
            $slideContentSizeRaw = $item['slide_content_size'] ?? '';
            $slideContentSize = ($slideContentSizeRaw !== '' && is_numeric($slideContentSizeRaw)) ? max(8, min(80, (int) $slideContentSizeRaw)) : null;
            $slideTitleWeight = $this->scalarString($item['slide_title_weight'] ?? 'inherit');
            $slideTitleWeight = in_array($slideTitleWeight, ['400','500','600','700','800','900'], true) ? $slideTitleWeight : '';
            $slideContentLineHeightRaw = $item['slide_content_line_height'] ?? '';
            $slideContentLineHeight = ($slideContentLineHeightRaw !== '' && is_numeric($slideContentLineHeightRaw)) ? max(1.1, min(2.5, (float) $slideContentLineHeightRaw)) : null;
            $slideContentMaxWidthRaw = $item['slide_content_max_width'] ?? '';
            $slideContentMaxWidth = ($slideContentMaxWidthRaw !== '' && is_numeric($slideContentMaxWidthRaw)) ? max(200, min(1400, (int) $slideContentMaxWidthRaw)) : null;

            // Per-slide button appearance. Disabled overrides inherit the module/design preset.
            $slideButtonCustom = in_array(strtolower($this->scalarString($item['slide_button_use_custom'] ?? '0')), ['1', 'true', 'yes', 'on'], true);
            $slideButtonColor = static function ($value, string $fallback = ''): string {
                $value = strtolower(trim((string) $value));
                return preg_match('/^#[0-9a-f]{6}$/', $value) ? $value : $fallback;
            };
            $slideButtonBg = $slideButtonCustom ? $slideButtonColor($item['slide_button_bg'] ?? '') : '';
            $slideButtonTextColor = $slideButtonCustom ? $slideButtonColor($item['slide_button_text_color'] ?? '') : '';
            $slideButtonBorderColor = $slideButtonCustom ? $slideButtonColor($item['slide_button_border_color'] ?? '') : '';
            $slideButtonHoverBg = $slideButtonCustom ? $slideButtonColor($item['slide_button_hover_bg'] ?? '') : '';
            $slideButtonRadiusRaw = $item['slide_button_radius'] ?? '';
            $slideButtonRadius = $slideButtonCustom && $slideButtonRadiusRaw !== '' && is_numeric($slideButtonRadiusRaw) ? max(0, min(60, (int) $slideButtonRadiusRaw)) : null;
            $slideButtonFontRaw = $item['slide_button_font_size'] ?? '';
            $slideButtonFontSize = $slideButtonCustom && $slideButtonFontRaw !== '' && is_numeric($slideButtonFontRaw) ? max(10, min(32, (int) $slideButtonFontRaw)) : null;
            $slideButtonPaddingYRaw = $item['slide_button_padding_y'] ?? '';
            $slideButtonPaddingY = $slideButtonCustom && $slideButtonPaddingYRaw !== '' && is_numeric($slideButtonPaddingYRaw) ? max(4, min(30, (int) $slideButtonPaddingYRaw)) : null;
            $slideButtonPaddingXRaw = $item['slide_button_padding_x'] ?? '';
            $slideButtonPaddingX = $slideButtonCustom && $slideButtonPaddingXRaw !== '' && is_numeric($slideButtonPaddingXRaw) ? max(8, min(60, (int) $slideButtonPaddingXRaw)) : null;

            $slides[] = [
                'title' => $title,
                'type' => $type,
                'image' => $image,
                'image_alt' => $imageAlt,
                'video' => $video,
                'video_poster' => $videoPoster,
                'video_url' => $videoUrl,
                'content' => $content,
                'link' => $link,
                'link_target' => $target === '_blank' ? '_blank' : '_self',
                'button_text' => $buttonText,
                'delay' => $delay,
                'slide_object_fit' => $slideObjectFit,
                'slide_overlay_use_custom' => $useSlideOverlayColor,
                'slide_overlay_color' => $slideOverlayColor,
                'slide_overlay_opacity' => $slideOverlayOpacity,
                'slide_content_position' => $slideContentPosition,
                'slide_text_align' => $slideTextAlign,
                'slide_button_style' => $slideButtonStyle,
                'slide_button_use_custom' => $slideButtonCustom,
                'slide_button_bg' => $slideButtonBg,
                'slide_button_text_color' => $slideButtonTextColor,
                'slide_button_border_color' => $slideButtonBorderColor,
                'slide_button_hover_bg' => $slideButtonHoverBg,
                'slide_button_radius' => $slideButtonRadius,
                'slide_button_font_size' => $slideButtonFontSize,
                'slide_button_padding_y' => $slideButtonPaddingY,
                'slide_button_padding_x' => $slideButtonPaddingX,
                'slide_title_color_custom' => $slideTitleColorCustom,
                'slide_title_color' => $slideTitleColor,
                'slide_title_size' => $slideTitleSize,
                'slide_content_color_custom' => $slideContentColorCustom,
                'slide_content_color' => $slideContentColor,
                'slide_content_size' => $slideContentSize,
                'slide_title_weight' => $slideTitleWeight,
                'slide_content_line_height' => $slideContentLineHeight,
                'slide_content_max_width' => $slideContentMaxWidth,
                'slide_title_size_tablet' => $this->optionalBoundedNumber($item['slide_title_size_tablet'] ?? '', 8, 120, true),
                'slide_title_size_mobile' => $this->optionalBoundedNumber($item['slide_title_size_mobile'] ?? '', 8, 120, true),
                'slide_content_size_tablet' => $this->optionalBoundedNumber($item['slide_content_size_tablet'] ?? '', 8, 80, true),
                'slide_content_size_mobile' => $this->optionalBoundedNumber($item['slide_content_size_mobile'] ?? '', 8, 80, true),
                'slide_content_line_height_tablet' => $this->optionalBoundedNumber($item['slide_content_line_height_tablet'] ?? '', 1.1, 2.5, false),
                'slide_content_line_height_mobile' => $this->optionalBoundedNumber($item['slide_content_line_height_mobile'] ?? '', 1.1, 2.5, false),
                'slide_content_max_width_tablet' => $this->optionalBoundedNumber($item['slide_content_max_width_tablet'] ?? '', 160, 1200, true),
                'slide_content_max_width_mobile' => $this->optionalBoundedNumber($item['slide_content_max_width_mobile'] ?? '', 120, 700, true),
                'layers' => $layers,
            ];
        }

        return $slides;
    }

    private function optionalBoundedNumber($value, float $min, float $max, bool $integer)
    {
        if ($value === '' || $value === null || !is_numeric($value)) { return null; }
        $number = max($min, min($max, (float) $value));
        return $integer ? (int) round($number) : round($number, 2);
    }

    protected function processLayers($raw): array {
        $raw = $this->normalizeArray($raw);
        if (empty($raw)) { return []; }
        $layers = [];
        foreach ($raw as $l) {
            if (count($layers) >= 30) { break; }
            if ($this->isEmptyAfterNormalize($l)) { continue; }
            $l = $this->normalizeArray($l);
            $type = $this->scalarString($l['l_type'] ?? 'text');
            if (!in_array($type, ['text','heading','button','image','video','shape'], true)) { $type = 'text'; }
            $content = $this->sanitizeLayerHtml($this->scalarString($l['l_content'] ?? ''));
            if ($content === '' && !in_array($type, ['shape','image','video'], true)) { continue; }
            $image = $this->getMediaUrl(\FpiSliderPro\Library\Security\UrlValidator::validateMedia($this->scalarString($l['l_image'] ?? '')));
            if ($type === 'image' && $image === '') { continue; }
            $video = $this->getMediaUrl(\FpiSliderPro\Library\Security\UrlValidator::validateMedia($this->scalarString($l['l_video'] ?? '')));
            if ($type === 'video' && $video === '') { continue; }
            $modelFile = JPATH_LIBRARIES . '/fpi_slider_pro/src/Responsive/LayerModel.php';
            if (!is_file($modelFile)) {
                throw new \RuntimeException('FPI Slider Pro shared library is missing. Install the complete package.');
            }
            require_once $modelFile;
            $responsiveModel = \FpiSliderPro\Library\Responsive\LayerModel::migrateLegacyLayer($l);
            $desktopStyle = $responsiveModel['devices']['desktop'];
            $responsive = [
                'tablet' => $responsiveModel['devices']['tablet'],
                'mobile' => $responsiveModel['devices']['mobile'],
            ];
            $layers[] = [
                'responsiveModel' => $responsiveModel,
                'responsive' => $responsive,
                'type' => $type,
                'content' => $content,
                'link' => \FpiSliderPro\Library\Security\UrlValidator::validate($this->scalarString($l['l_link'] ?? '')),
                'image' => $image,
                'video' => $video,
                'x' => (int) $desktopStyle['x'],
                'y' => (int) $desktopStyle['y'],
                'z_index' => (int) $desktopStyle['z_index'],
                'weight' => (string) $desktopStyle['weight'],
                'line_height' => (float) $desktopStyle['line_height'],
                'anim' => (string) $desktopStyle['anim'],
                'delay' => (int) $desktopStyle['delay'],
                'size' => (int) $desktopStyle['size'],
                'color' => (string) $desktopStyle['color'],
                'width' => (int) $desktopStyle['width'],
                'height' => (int) $desktopStyle['height'],
                'opacity' => ((int) $desktopStyle['opacity']) / 100,
                'rotate' => (int) $desktopStyle['rotate'],
                'padding' => (int) $desktopStyle['padding'],
                'radius' => (int) $desktopStyle['radius'],
                'background' => (string) $desktopStyle['background'],
                'borderWidth' => (int) $desktopStyle['border_width'],
                'borderColor' => (string) $desktopStyle['border_color'],
                'shadow' => (string) $desktopStyle['shadow'],
                'desktop' => $this->scalarString($l['l_desktop'] ?? '1') !== '0',
                'tablet' => $this->scalarString($l['l_tablet'] ?? '1') !== '0',
                'mobile' => $this->scalarString($l['l_mobile'] ?? '1') !== '0',
            ];
        }
        return $layers;
    }

    /**
     * Get article slides - FIXED for Joomla 5/6 compatibility
     * Query hardening: preserve publication, access and category filters
     * 
     * @param   Registry  $params  Module parameters
     * @return  array     Array of article slides
     * @since   1.0.0
     */
    protected function getArticleSlides(Registry $params): array {
        try {
            $db = Factory::getContainer()->get(DatabaseInterface::class);
            $user = $this->app->getIdentity();
            if (!$user) { 
                if (defined('JDEBUG') && JDEBUG) {
                    Log::add('FPI: No user identity found', Log::WARNING, 'fpi_slider');
                }
                return []; 
            }

            // Parse categories
            $catRaw = $params->get('category', []);
            if (!is_array($catRaw)) { $catRaw = [$catRaw]; }
            $catIds = array_values(array_unique(array_filter(array_map(static fn($value) => is_scalar($value) ? (int) $value : 0, $catRaw), static fn($value) => $value > 0)));

            $count = max(1, min(20, (int)$params->get('article_count', 5)));
            $order = $params->get('article_ordering', 'latest');

            // Build query - Joomla 5/6 compatible
            $q = $db->getQuery(true);
            
            $q->select([
                $db->quoteName('a.id'),
                $db->quoteName('a.title'),
                $db->quoteName('a.introtext'),
                $db->quoteName('a.fulltext'),
                $db->quoteName('a.images'),
                $db->quoteName('a.catid'),
                $db->quoteName('a.language'),
                $db->quoteName('a.created'),
                $db->quoteName('a.hits'),
            ]);
            
            // FIXED: Removed USE INDEX hint (not compatible with Joomla 6)
            $q->from($db->quoteName('#__content', 'a'))
                ->innerJoin($db->quoteName('#__categories', 'c') . ' ON ' . $db->quoteName('c.id') . ' = ' . $db->quoteName('a.catid') . ' AND ' . $db->quoteName('c.extension') . ' = ' . $db->quote('com_content'));
            
            // Article must be published
            $q->where($db->quoteName('a.state') . ' = 1');
            
            // Enforce both article and category publication/access rules.
            $viewLevels = array_map('intval', $user->getAuthorisedViewLevels());
            if ($viewLevels === []) {
                return [];
            }
            $q->whereIn($db->quoteName('a.access'), $viewLevels);
            $q->where($db->quoteName('c.published') . ' = 1');
            $q->whereIn($db->quoteName('c.access'), $viewLevels);

            // Publish date filters
            $now = Factory::getDate()->toSql();
            $q->where('(' . $db->quoteName('a.publish_up') . ' IS NULL OR ' . $db->quoteName('a.publish_up') . ' <= ' . $db->quote($now) . ')');
            $q->where('(' . $db->quoteName('a.publish_down') . ' IS NULL OR ' . $db->quoteName('a.publish_down') . ' >= ' . $db->quote($now) . ')');

            // Category filter (if specified)
            if (!empty($catIds)) {
                $q->whereIn($db->quoteName('a.catid'), $catIds);
            }

            // FIXED: Language filter - more permissive for multilingual sites
            $lang = $this->app->getLanguage()->getTag();
            $q->where('(' . $db->quoteName('a.language') . ' = ' . $db->quote($lang) . ' OR ' . $db->quoteName('a.language') . ' = ' . $db->quote('*') . ')');
            $q->where('(' . $db->quoteName('c.language') . ' = ' . $db->quote($lang) . ' OR ' . $db->quoteName('c.language') . ' = ' . $db->quote('*') . ')');

            // Ordering
            switch ($order) {
                case 'oldest': 
                    $q->order($db->quoteName('a.created') . ' ASC'); 
                    break;
                case 'title':  
                    $q->order($db->quoteName('a.title') . ' ASC'); 
                    break;
                case 'hits':   
                    $q->order($db->quoteName('a.hits') . ' DESC'); 
                    break;
                case 'random': 
                    // Random handled after fetch
                    break;
                default:       
                    $q->order($db->quoteName('a.created') . ' DESC');
            }

            // Set limit
            $fetchLimit = ($order === 'random') ? 50 : $count;
            $q->setLimit($fetchLimit, 0);
            
            $db->setQuery($q);
            $rows = $db->loadObjectList();

            if (!is_array($rows)) {
                $rows = [];
            }

            // Debug: Log results count only after normalizing the database result.
            if (defined('JDEBUG') && JDEBUG) {
                Log::add('FPI Articles Found: ' . count($rows) . ' articles', Log::INFO, 'fpi_slider');
            }

            if (empty($rows)) { 
                if (defined('JDEBUG') && JDEBUG) {
                    Log::add('FPI: No articles found matching criteria', Log::WARNING, 'fpi_slider');
                }
                return []; 
            }
            
            if ($order === 'random') { 
                shuffle($rows); 
                $rows = array_slice($rows, 0, $count); 
            }

            $slides = [];
            $showTxt = (bool)$params->get('article_show_text', 1);
            $showLnk = (bool)$params->get('article_show_link', 1);
            $len = max(20, min(500, (int) $params->get('article_text_length', 150)));

            foreach ($rows as $row) {
                $title = trim((string)($row->title ?? ''));
                
                // Parse images JSON
                $imagesRaw = (string)($row->images ?? '');
                $images = [];
                if (!empty($imagesRaw)) {
                    $images = json_decode($imagesRaw, true);
                    if (json_last_error() !== JSON_ERROR_NONE || !is_array($images)) {
                        if (defined('JDEBUG') && JDEBUG) {
                            Log::add('FPI: Invalid JSON in article images: ' . json_last_error_msg(), Log::WARNING, 'fpi_slider');
                        }
                        $images = [];
                    }
                }
                
                $imageSource = $this->scalarString($images['image_intro'] ?? '');
                if ($imageSource === '') {
                    $imageSource = $this->scalarString($images['image_fulltext'] ?? '');
                }
                $image = $this->getMediaUrl(\FpiSliderPro\Library\Security\UrlValidator::validateMedia($imageSource));
                $altSource = $this->scalarString($images['image_intro_alt'] ?? $images['image_fulltext_alt'] ?? '');
                $alt = $this->truncateText(strip_tags($altSource), 250);

                // Skip if no title and no image
                if ($title === '' && $image === '') { 
                    if (defined('JDEBUG') && JDEBUG) {
                        Log::add('FPI: Skipping article #' . $row->id . ' - no title or image', Log::INFO, 'fpi_slider');
                    }
                    continue; 
                }

                // Build article link
                $rawLink = 'index.php?option=com_content&view=article&id=' . (int)$row->id . '&catid=' . (int)$row->catid;
                try { 
                    $link = Route::_($rawLink, false); 
                } catch (\Throwable $e) { 
                    $link = $rawLink; 
                }

                // Get intro text
                $txt = trim(strip_tags((string)($row->introtext ?? '')));
                if ($this->utf8Length($txt) > $len) {
                    $txt = $this->utf8Substr($txt, 0, $len) . '…';
                }

                $slides[] = [
                    'title' => $title,
                    'type' => 'image',
                    'image' => $image,
                    'image_alt' => $alt !== '' ? $alt : $title,
                    'video' => '',
                    'video_poster' => '',
                    'video_url' => '',
                    'content' => $showTxt ? $this->sanitizeRichText($txt, $len) : '',
                    'link' => $link,
                    'link_target' => '_self',
                    'button_text' => $showLnk ? 'MOD_FPI_SLIDER_PRO_READ_MORE' : '',
                    'delay' => 0,
                    'layers' => [],
                ];
            }
            
            if (defined('JDEBUG') && JDEBUG) {
                Log::add('FPI: Created ' . count($slides) . ' slides from articles', Log::INFO, 'fpi_slider');
            }
            
            return $slides;
        } catch (\Throwable $e) {
            Log::add('FPI articles error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine(), Log::ERROR, 'fpi_slider');
            if (defined('JDEBUG') && JDEBUG) {
                Factory::getApplication()->enqueueMessage('FPI Slider: خطا در بارگذاری مقالات. لطفاً تنظیمات منبع مقاله را بررسی کنید.', 'error');
            }
            return [];
        }
    }

    protected function sanitizeLayerHtml(string $html): string
    {
        if ($html === '') { return ''; }
        if (!class_exists('DOMDocument')) {
            $html = preg_replace('~<(script|style|iframe|object|embed|svg|math|template|noscript)\b[^>]*>.*?</\1\s*>~is', '', $html) ?? '';
            $html = preg_replace('~<(script|style|iframe|object|embed|svg|math|template|noscript)\b[^>]*/\s*>~is', '', $html) ?? '';
            $safe = strip_tags($html, '<span><strong><b><em><i><u><br><p>');
            $sanitized = (string) preg_replace_callback('/<(span|strong|b|em|i|u|p|br)\b([^>]*)>/i', static function ($m) {
                $tag = strtolower($m[1]); $style = '';
                if (preg_match('/\bstyle\s*=\s*(["\'])(.*?)\1/is', $m[2], $match)) {
                    $rules = [];
                    foreach (explode(';', $match[2]) as $decl) {
                        if (strpos($decl, ':') === false) { continue; }
                        [$prop,$val] = array_map('trim', explode(':', $decl, 2));
                        if (in_array($prop, ['color','background-color'], true) && preg_match('/^(?:#[0-9a-f]{3,8}|rgb\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*\))$/i', $val)) { $rules[] = $prop . ':' . $val; }
                        elseif ($prop === 'font-weight' && in_array($val, ['normal','bold','400','500','600','700','800','900'], true)) { $rules[] = $prop . ':' . $val; }
                        elseif ($prop === 'font-style' && in_array($val, ['normal','italic'], true)) { $rules[] = $prop . ':' . $val; }
                        elseif ($prop === 'text-decoration' && in_array($val, ['none','underline','line-through'], true)) { $rules[] = $prop . ':' . $val; }
                    }
                    if ($rules) { $style = ' style="' . htmlspecialchars(implode(';', $rules), ENT_QUOTES, 'UTF-8') . '"'; }
                }
                return '<' . $tag . $style . '>';
            }, $safe);
            return $this->truncateSafeHtml($sanitized, 2000);
        }
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><div id="fpi-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors(); libxml_use_internal_errors($previous);
        $root = $dom->getElementsByTagName('div')->item(0);
        if (!$root) { return htmlspecialchars(strip_tags($html), ENT_QUOTES, 'UTF-8'); }
        foreach (['script','style','iframe','object','embed','svg','math','template','noscript'] as $dangerousTag) {
            $nodes = $root->getElementsByTagName($dangerousTag);
            while ($nodes->length > 0) {
                $node = $nodes->item(0);
                if ($node && $node->parentNode) { $node->parentNode->removeChild($node); } else { break; }
            }
        }
        $allowed = ['span','strong','b','em','i','u','br','p'];
        $clean = function ($node) use (&$clean, $allowed) {
            for ($child = $node->firstChild; $child;) {
                $next = $child->nextSibling;
                if ($child instanceof \DOMText) { $child = $next; continue; }
                if (!($child instanceof \DOMElement)) { $node->removeChild($child); $child = $next; continue; }
                $tag = strtolower($child->tagName);
                if (!in_array($tag, $allowed, true)) {
                    while ($child->firstChild) { $node->insertBefore($child->firstChild, $child); }
                    $node->removeChild($child); $child = $next; continue;
                }
                $style = '';
                if ($child->hasAttribute('style')) {
                    foreach (explode(';', $child->getAttribute('style')) as $decl) {
                        if (strpos($decl, ':') === false) { continue; }
                        [$prop,$val] = array_map('trim', explode(':', $decl, 2));
                        if (in_array($prop, ['color','background-color'], true) && preg_match('/^(?:#[0-9a-f]{3,8}|rgb\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*\))$/i', $val)) { $style .= $prop . ':' . $val . ';'; }
                        elseif ($prop === 'font-weight' && in_array($val, ['normal','bold','400','500','600','700','800','900'], true)) { $style .= $prop . ':' . $val . ';'; }
                        elseif ($prop === 'font-style' && in_array($val, ['normal','italic'], true)) { $style .= $prop . ':' . $val . ';'; }
                        elseif ($prop === 'text-decoration' && in_array($val, ['none','underline','line-through'], true)) { $style .= $prop . ':' . $val . ';'; }
                    }
                }
                while ($child->attributes->length) { $child->removeAttributeNode($child->attributes->item(0)); }
                if ($style !== '') { $child->setAttribute('style', $style); }
                $clean($child); $child = $next;
            }
        };
        $clean($root); $out = ''; foreach ($root->childNodes as $child) { $out .= $dom->saveHTML($child); }
        return $this->truncateSafeHtml($out, 2000);
    }

    public function truncateText(string $t, int $len): string
    {
        if ($len <= 0 || $t === '') {
            return '';
        }

        return $this->utf8Length($t) <= $len ? $t : $this->utf8Substr($t, 0, $len);
    }

    /** Count UTF-8 characters without requiring the optional mbstring extension. */
    private function utf8Length(string $value): int
    {
        if (function_exists('mb_strlen')) {
            return mb_strlen($value, 'UTF-8');
        }

        $matched = preg_match_all('/./us', $value, $unused);
        return $matched === false ? strlen($value) : $matched;
    }

    /** Slice UTF-8 text without requiring the optional mbstring extension. */
    private function utf8Substr(string $value, int $start, ?int $length = null): string
    {
        if (function_exists('mb_substr')) {
            return mb_substr($value, $start, $length, 'UTF-8');
        }

        $chars = preg_split('//u', $value, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($chars)) {
            return substr($value, $start, $length);
        }

        return implode('', array_slice($chars, $start, $length));
    }

    /** Keep class suffixes to safe, whitespace-separated CSS class tokens. */
    private function sanitizeClassTokens(string $value): string
    {
        $tokens = preg_split('/\s+/', trim($value)) ?: [];
        $tokens = array_filter($tokens, static fn ($token) => preg_match('/^[a-zA-Z_][a-zA-Z0-9_-]{0,63}$/', $token));
        return substr(implode(' ', array_slice(array_values(array_unique($tokens)), 0, 20)), 0, 255);
    }

    /** Truncate sanitized inline HTML by text length while preserving balanced tags. */
    private function truncateSafeHtml(string $html, int $max): string
    {
        if ($max <= 0 || $html === '') {
            return '';
        }

        if (!preg_match_all('/<\/?(?:span|strong|b|em|i|u|br|p|small|ul|ol|li|a)\b[^>]*>|[^<]+/iu', $html, $matches)) {
            return '';
        }

        $result = '';
        $stack = [];
        $remaining = $max;
        foreach ($matches[0] as $token) {
            if ($token[0] === '<') {
                if (preg_match('/^<\/([a-z0-9]+)\s*>$/i', $token, $close)) {
                    $tag = strtolower($close[1]);
                    $position = array_search($tag, array_reverse($stack, true), true);
                    if ($position !== false) {
                        while ($stack) {
                            $open = array_pop($stack);
                            $result .= '</' . $open . '>';
                            if ($open === $tag) { break; }
                        }
                    }
                } elseif (preg_match('/^<([a-z0-9]+)\b/i', $token, $open)) {
                    $tag = strtolower($open[1]);
                    $result .= $token;
                    if ($tag !== 'br' && !preg_match('/\/\s*>$/', $token)) { $stack[] = $tag; }
                }
                continue;
            }

            if ($remaining <= 0) { break; }
            $decoded = html_entity_decode($token, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $length = $this->utf8Length($decoded);
            if ($length > $remaining) {
                $result .= htmlspecialchars($this->utf8Substr($decoded, 0, $remaining), ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $remaining = 0;
                break;
            }
            $result .= $token;
            $remaining -= $length;
        }

        while ($stack) { $result .= '</' . array_pop($stack) . '>'; }
        return $result;
    }

    public function getMediaUrl(string $p): string
    {
        $p = \FpiSliderPro\Library\Security\UrlValidator::validateMedia(trim($p));
        if ($p === '') {
            return '';
        }

        $parsed = parse_url($p);
        if ($parsed === false) {
            return '';
        }

        if (isset($parsed['scheme'])) {
            return in_array(strtolower($parsed['scheme']), ['http', 'https'], true) && !empty($parsed['host']) ? $p : '';
        }

        $path = (string) ($parsed['path'] ?? $p);
        $decodedPath = rawurldecode($path);
        if (str_contains($decodedPath, '\\') || preg_match('~(?:^|/)\.\.(?:/|$)~', $decodedPath)) {
            return '';
        }

        $root = rtrim(Uri::root(true), '/');
        $rootPrefix = $root . '/';
        $alreadyRooted = $root !== '' && ($path === $root || str_starts_with($path, $rootPrefix));
        $resolved = $alreadyRooted ? $path : $root . '/' . ltrim($path, '/');
        if (isset($parsed['query'])) {
            $resolved .= '?' . $parsed['query'];
        }
        if (isset($parsed['fragment'])) {
            $resolved .= '#' . $parsed['fragment'];
        }

        return $resolved;
    }

    private function sanitizeRichText(string $html, int $max): string
    {
        $html = trim($html);
        if (strlen($html) > 131072) { $html = substr($html, 0, 131072); }
        if ($html === '') {
            return '';
        }

        $filter = InputFilter::getInstance(
            ['p', 'br', 'strong', 'b', 'em', 'i', 'span', 'small', 'ul', 'ol', 'li', 'a'],
            ['href', 'title', 'class'],
            InputFilter::ONLY_ALLOW_DEFINED_TAGS,
            InputFilter::ONLY_ALLOW_DEFINED_ATTRIBUTES,
            1
        );

        return $this->truncateSafeHtml((string) $filter->clean($html, 'html'), $max);
    }

    public function getEmbedUrl(
        string $url,
        bool $autoplay = false,
        bool $controls = true,
        bool $muted = true,
        bool $loop = false
    ): string {
        $url = \FpiSliderPro\Library\Security\UrlValidator::validate($url);

        if ($url === '') {
            return '';
        }

        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');
        $query = (string) ($parts['query'] ?? '');

        if (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtu.be', 'youtube-nocookie.com', 'www.youtube-nocookie.com'], true)) {
            $id = '';
            if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
                $id = explode('/', trim($path, '/'))[0] ?? '';
            } elseif (preg_match('~/(?:embed|v|shorts|live)/([A-Za-z0-9_-]{6,20})~', $path, $m)) {
                $id = $m[1];
            } elseif (preg_match('~(?:^|&)v=([A-Za-z0-9_-]{6,20})(?:&|$)~', $query, $m)) {
                $id = $m[1];
            }

            if ($id !== '' && preg_match('/^[A-Za-z0-9_-]{6,20}$/', $id)) {
                $params = [
                    'autoplay' => $autoplay ? '1' : '0',
                    'controls' => $controls ? '1' : '0',
                    'mute' => $muted ? '1' : '0',
                    'playsinline' => '1',
                ];
                if ($loop) {
                    $params['loop'] = '1';
                    $params['playlist'] = $id;
                }
                $embedHost = str_contains($host, 'youtube-nocookie.com') ? 'www.youtube-nocookie.com' : 'www.youtube.com';
                return 'https://' . $embedHost . '/embed/' . $id . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
            }
        }

        if (in_array($host, ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'], true)) {
            if (preg_match('~/(?:video/)?([0-9]+)(?:/([A-Za-z0-9]+))?$~', rtrim($path, '/'), $m)) {
                $params = [
                    'autoplay' => $autoplay ? '1' : '0',
                    'controls' => $controls ? '1' : '0',
                    'muted' => $muted ? '1' : '0',
                    'playsinline' => '1',
                    'loop' => $loop ? '1' : '0',
                ];
                $privateHash = $m[2] ?? '';
                if ($privateHash === '' && $query !== '') {
                    parse_str($query, $queryParams);
                    $privateHash = is_scalar($queryParams['h'] ?? null) ? (string) $queryParams['h'] : '';
                }
                if ($privateHash !== '' && preg_match('/^[A-Za-z0-9]{4,64}$/', $privateHash)) {
                    $params['h'] = $privateHash;
                }
                return 'https://player.vimeo.com/video/' . $m[1] . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
            }
        }

        if (in_array($host, ['aparat.com', 'www.aparat.com'], true) && preg_match('~/(?:v|embed)/([A-Za-z0-9]+)~', $path, $m)) {
            return 'https://www.aparat.com/embed/' . $m[1];
        }

        if (in_array($host, ['namasha.com', 'www.namasha.com'], true) && preg_match('~/(?:v|embed)/([A-Za-z0-9]+)~', $path, $m)) {
            return 'https://www.namasha.com/embed/' . $m[1];
        }

        return '';
    }

    public function getJsonLd(array $slides): string
    {
        if ($slides === []) {
            return '';
        }

        $items = [];

        foreach ($slides as $i => $slide) {
            $item = [
                '@type' => 'ListItem',
                'position' => $i + 1,
            ];

            if (!empty($slide['title'])) {
                $item['name'] = $slide['title'];
            }

            if (!empty($slide['link'])) {
                $item['url'] = $slide['link'];
            }

            if (!empty($slide['image'])) {
                $item['image'] = $slide['image'];
            }

            $items[] = $item;
        }

        return (string) json_encode(
            [
                '@context' => 'https://schema.org',
                '@type' => 'ItemList',
                'numberOfItems' => count($items),
                'itemListElement' => $items,
            ],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
    }

    private function hasMetaProperty(string $html, string $property): bool
    {
        $property = preg_quote($property, '/');
        return preg_match('/\bproperty\s*=\s*(["\'])' . $property . '\1/i', $html) === 1;
    }

    public function addOpenGraph($doc, array $slides): void
    {
        if (empty($slides)) {
            return;
        }

        $first = $slides[0];
        try {
            $existing = '';
            if (method_exists($doc, 'getHeadData')) {
                $head = $doc->getHeadData();
                if (isset($head['custom'])) {
                    $existing = implode('', (array) $head['custom']);
                }
            }

            $image = !empty($first['image']) ? $first['image'] : ($first['video_poster'] ?? '');
            if ($image !== '' && !self::$ogAdded['image'] && !$this->hasMetaProperty($existing, 'og:image')) {
                $doc->addCustomTag('<meta property="og:image" content="' . htmlspecialchars($image, ENT_QUOTES, 'UTF-8') . '">');
                self::$ogAdded['image'] = true;
            }

            if (!empty($first['title']) && !self::$ogAdded['title'] && !$this->hasMetaProperty($existing, 'og:title')) {
                $doc->addCustomTag('<meta property="og:title" content="' . htmlspecialchars($first['title'], ENT_QUOTES, 'UTF-8') . '">');
                self::$ogAdded['title'] = true;
            }

            if (!self::$ogAdded['type'] && !$this->hasMetaProperty($existing, 'og:type')) {
                $doc->addCustomTag('<meta property="og:type" content="website">');
                self::$ogAdded['type'] = true;
            }

            if (!empty($first['content']) && !self::$ogAdded['description'] && !$this->hasMetaProperty($existing, 'og:description')) {
                $description = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $first['content'])));
                $description = $this->truncateText($description, 200);
                if ($description !== '') {
                    $doc->addCustomTag('<meta property="og:description" content="' . htmlspecialchars($description, ENT_QUOTES, 'UTF-8') . '">');
                    self::$ogAdded['description'] = true;
                }
            }
        } catch (\Throwable $e) {
            Log::add('FPI OG Error: ' . $e->getMessage(), Log::WARNING, 'fpi_slider');
        }
    }

    public function sanitizeCss(string $css): string {
        $css = trim($css);
        if ($css === '') { return ''; }
        if ($this->utf8Length($css) > 2000) { 
            if (defined('JDEBUG') && JDEBUG) {
                Log::add('FPI: Custom CSS exceeds 2000 chars, truncated', Log::WARNING, 'fpi_slider');
            }
            $css = $this->utf8Substr($css, 0, 2000); 
        }
        // This field is intended for presentation overrides, not arbitrary browser directives.
        $css = str_replace(['<', '>'], '', $css);
        $css = preg_replace('~/\*.*?\*/~s', '', $css);
        // Decode CSS escapes before filtering so escaped url(), @import and
        // legacy script-capable properties cannot bypass the deny-list.
        $css = preg_replace_callback(
            '~\\\\([0-9a-f]{1,6})\s?|\\\\(.)~is',
            static function (array $match): string {
                if (!empty($match[1])) {
                    $codepoint = hexdec($match[1]);
                    return $codepoint > 0 && $codepoint < 128 ? chr($codepoint) : '';
                }

                return (string) ($match[2] ?? '');
            },
            $css
        ) ?? '';
        $css = str_replace(['<', '>'], '', $css);
        $css = preg_replace('/@(?:import|charset|namespace|document|font-face)[^{}]*(?:\{[^{}]*\})?/i', '', $css);
        $css = preg_replace('/(?:expression|javascript|vbscript|behavior|-moz-binding)\s*[:(]/i', '', $css);
        $css = preg_replace('/url\s*\([^)]*\)/i', 'none', $css);
        $css = preg_replace('/\x00+/', '', $css);
        if (substr_count($css, '{') !== substr_count($css, '}')) {
            return '';
        }
        return trim($css);
    }
}