<?php
/**
 * FPI Slider Pro Default Template
 * 
 * Main template file for rendering the slider.
 * Supports AMP mode, lazy loading, accessibility features,
 * and all design presets.
 * 
 * @package     FPI Slider Pro
 * @subpackage  Site.Tmpl
 * @author      Seyed Abdolrashid Hosseini
 * @copyright   (C) 2026 Fasle Paeiz Iranian
 * @license     GNU General Public License version 2 or later
 * @version     13.0.3
 * @since       1.0.0
 */

defined('_JEXEC') or die;
use Joomla\CMS\Language\Text;

// Initialize variables with defaults
if (!isset($slides) || !is_array($slides)) { $slides = []; }
if (!isset($settings) || !is_array($settings)) { $settings = []; }
if (!isset($direction)) { $direction = 'ltr'; }
if (!isset($jsonLd)) { $jsonLd = ''; }
if (!isset($ampMode)) { $ampMode = false; }

// Show message if no slides configured (debug mode only)
if (empty($slides)) {
    if (defined('JDEBUG') && JDEBUG) {
        echo '<div class="alert alert-info">' . Text::_('MOD_FPI_SLIDER_PRO_NO_SLIDES') . '</div>';
    }
    return;
}

// AMP Mode: emit AMP-compatible image markup; the site's AMP integration must provide the AMP runtime.
if (!empty($ampMode)) {
    echo '<div style="max-width:100%;margin:0 auto">';
    foreach (array_slice($slides, 0, 3) as $s) {
        $ampImage = !empty($s['image']) ? $s['image'] : ($s['video_poster'] ?? '');
        if ($ampImage !== '') {
            echo '<figure style="margin:0 0 15px">';
            echo '<amp-img src="' . htmlspecialchars($ampImage, ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars($s['image_alt'] !== '' ? $s['image_alt'] : $s['title'], ENT_QUOTES, 'UTF-8') . '" width="16" height="9" layout="responsive"></amp-img>';
            if (!empty($s['title']) || !empty($s['content'])) {
                echo '<figcaption style="padding:8px 0;font-size:14px">';
                if (!empty($s['title'])) {
                    echo '<strong>' . htmlspecialchars($s['title'], ENT_QUOTES, 'UTF-8') . '</strong>';
                }
                if (!empty($s['content'])) {
                    echo '<div>' . htmlspecialchars(trim(strip_tags($s['content'])), ENT_QUOTES, 'UTF-8') . '</div>';
                }
                echo '</figcaption>';
            }
            echo '</figure>';
        } elseif (!empty($s['title'])) {
            echo '<p>' . htmlspecialchars($s['title'], ENT_QUOTES, 'UTF-8') . '</p>';
        }

        $ampLink = !empty($s['link']) ? $s['link'] : (!empty($s['video_url']) ? $s['video_url'] : ($s['video'] ?? ''));
        if ($ampLink !== '') {
            echo '<p><a href="' . htmlspecialchars($ampLink, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars(Text::_('MOD_FPI_SLIDER_PRO_READ_MORE'), ENT_QUOTES, 'UTF-8') . '</a></p>';
        }
    }
    echo '</div>';
    return;
}

// Generate a unique DOM ID for every rendered instance, even when Joomla
// renders the same module more than once on a page.
if (!isset($GLOBALS['__fpi_slider_render_counter'])) {
    $GLOBALS['__fpi_slider_render_counter'] = 0;
}
$GLOBALS['__fpi_slider_render_counter']++;
$mid = 'fpi-slider-pro-' . (int) $module->id . '-' . (int) $GLOBALS['__fpi_slider_render_counter'];

// New independent visual-engine renderer. The legacy renderer remains available
// only while the administrator explicitly selects the legacy compatibility mode.
$visualEngine = (string) $params->get('visual_engine', 'cinematic_hero');
if ($visualEngine !== 'legacy') {
    // EngineRenderer is loaded by mod_fpi_slider_pro.php before this layout is included.
    // Use the class constant instead of a manually escaped class-name string.
    if (!class_exists(\FpiSliderPro\Site\Visual\EngineRenderer::class, false)) {
        \Joomla\CMS\Log\Log::add(
            'FPI Slider Pro visual engine was selected but EngineRenderer is not loaded.',
            \Joomla\CMS\Log\Log::ERROR,
            'fpi_slider'
        );
        return;
    }
    $visualSkin = (string) $params->get('visual_skin', 'dark_luxury');
    $visualMotion = (string) $params->get('visual_motion', 'fade');
    $engineSettingsRaw = (string) $params->get('engine_settings', '{}');
    $engineSettings = strlen($engineSettingsRaw) <= 32768 ? json_decode($engineSettingsRaw, true) : [];
    if (!is_array($engineSettings)) { $engineSettings = []; }
    // The new renderer exits before the legacy template tail; emit its JSON-LD here.
    if ($jsonLd !== '') {
        echo '<script type="application/ld+json">' . $jsonLd . '</script>';
    }
    echo \FpiSliderPro\Site\Visual\EngineRenderer::render(
        $slides,
        $visualEngine,
        $visualSkin,
        $visualMotion,
        $mid,
        [
            'autoplay' => (bool) $params->get('autoplay', 1),
            'speed' => (int) $params->get('speed', 5000),
            'pauseOnHover' => (bool) $params->get('pause_on_hover', 1),
            'videoAutoplay' => (bool) $params->get('video_autoplay', 0),
            'videoControls' => (bool) $params->get('video_controls', 1),
            'videoMuted' => (bool) $params->get('video_muted', 1),
            'videoLoop' => (bool) $params->get('video_loop', 1),
            'transitionSpeed' => (int) $params->get('transition_speed', 800),
            'loop' => (bool) $params->get('loop', 1),
            'drag' => (bool) $params->get('drag', 1),
            'mousewheel' => (bool) $params->get('mousewheel', 0),
            'showNavigation' => (bool) $params->get('show_navigation', 1),
            'showPagination' => (bool) $params->get('show_pagination', 1),
            'paginationType' => (string) $params->get('pagination_type', 'dots'),
            'showProgress' => (bool) $params->get('show_progress', 0),
            'showPlayPause' => (bool) $params->get('show_playpause', 0),
            'showFullscreen' => (bool) $params->get('show_fullscreen', 0),
            'navStyle' => (string) $params->get('nav_style', 'glass'),
            'paginationStyle' => (string) $params->get('pagination_style', 'dots'),
            'kenBurns' => (bool) $params->get('kenburns', 0),
            'hoverZoom' => (bool) $params->get('hover_zoom', 0),
            'mouseParallax' => (bool) $params->get('mouse_parallax', 0),
            'heightMode' => (string) $params->get('height_mode', 'fixed'),
            'height' => (int) $params->get('height', 500),
            'heightTablet' => (int) $params->get('height_tablet', 400),
            'heightMobile' => (int) $params->get('height_mobile', 300),
            'maxWidth' => (int) $params->get('engine_max_width', 0),
            'objectFit' => (string) $params->get('object_fit', 'cover'),
            'mediaEdge' => (string) $params->get('media_edge', 'none'),
            'engineSettings' => $engineSettings,
        ]
    );
    return;
}

// Phase 6: Height Mode calculation
$heightMode = $settings['heightMode'] ?? 'fixed';
// Build inline CSS variables
$customTypography = ((float) $params->get('title_size', 3.7) !== 3.7)
    || ((float) $params->get('description_size', 1.25) !== 1.25)
    || ((int) $params->get('title_weight', 800) !== 800)
    || ((int) $params->get('content_max_width', 900) !== 900);
$customFont = $settings['fontMode'] !== 'inherit';
$customColors = $settings['textColor'] !== '#ffffff' || $settings['mutedColor'] !== '#d1d5db';
$customPosition = $settings['contentPosition'] !== 'middle-center';
$customTextAlign = $settings['textAlign'] !== 'center';
$customButton = $settings['buttonStyle'] !== 'solid';
$customNav = $settings['navStyle'] !== 'glass';
$customPagination = $settings['paginationStyle'] !== 'dots';

// Build inline CSS variables
$fontFamily = 'inherit';
if (($settings['fontMode'] ?? 'inherit') === 'system') { $fontFamily = 'system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif'; }
elseif (($settings['fontMode'] ?? 'inherit') === 'custom' && !empty($settings['fontFamily'])) { $fontFamily = $settings['fontFamily']; }
if ($heightMode === 'auto') {
    $rs = '--fpi-h-desktop:' . $settings['height'] . ';--fpi-h-tablet:' . $settings['heightTablet'] . ';--fpi-h-mobile:' . $settings['heightMobile'] . ';';
} elseif ($heightMode === 'aspect') {
    $rs = '--fpi-h-desktop:0px;--fpi-h-tablet:0px;--fpi-h-mobile:0px;';
} else {
    $rs = '--fpi-h-desktop:' . $settings['height'] . ';--fpi-h-tablet:' . $settings['heightTablet'] . ';--fpi-h-mobile:' . $settings['heightMobile'] . ';';
}
$rs .= '--fpi-trans:' . (int)$settings['transitionSpeed'] . 'ms;--fpi-radius:' . (int)$settings['radius'] . 'px;--fpi-shadow:' . ($settings['shadow'] ? '0 10px 30px rgba(0,0,0,.25)' : 'none')
    . ';--fpi-per:' . (float)$settings['slidesPerView'] . ';--fpi-space:' . (int)$settings['spaceBetween'] . 'px;--fpi-font-family:' . $fontFamily . ';--fpi-title-font:' . $fontFamily
    . ';--fpi-title-size:' . (float)$settings['titleSize'] . 'rem;--fpi-description-size:' . (float)$settings['descriptionSize'] . 'rem;--fpi-content-max:' . (int)$settings['contentMaxWidth'] . 'px;--fpi-title-weight:' . (int)$settings['titleWeight'] . ';';
// Presets own their visual defaults. Module colors override them only when the administrator changes the default values.
if ($settings['accentColor'] !== '#2563eb') { $rs .= '--fpi-accent:' . htmlspecialchars($settings['accentColor'], ENT_QUOTES, 'UTF-8') . ';'; }
if ($settings['accentColor2'] !== '#7c3aed') { $rs .= '--fpi-accent-2:' . htmlspecialchars($settings['accentColor2'], ENT_QUOTES, 'UTF-8') . ';'; }
if ($settings['textColor'] !== '#ffffff') { $rs .= '--fpi-text:' . htmlspecialchars($settings['textColor'], ENT_QUOTES, 'UTF-8') . ';'; }
if ($settings['mutedColor'] !== '#d1d5db') { $rs .= '--fpi-muted:' . htmlspecialchars($settings['mutedColor'], ENT_QUOTES, 'UTF-8') . ';'; }

// Build CSS classes
$rc = 'fpi-slider-pro fpi-height-' . $heightMode . ' fpi-mode-' . $settings['layoutMode'] . ' fpi-design-' . $settings['design'] . ' fpi-pos-' . $settings['contentPosition'] . ' fpi-text-' . $settings['textAlign'] . ' fpi-btn-' . $settings['buttonStyle'] . ' fpi-fit-' . $settings['objectFit'] . ($settings['darkMode'] !== 'off' ? ' fpi-dark-' . $settings['darkMode'] : '') . ' fpi-nav-' . ($settings['navStyle'] ?? 'glass') . ' fpi-pag-' . ($settings['paginationStyle'] ?? 'dots') . ($settings['hoverZoom'] ? ' fpi-hover-zoom' : '') . ($settings['kenBurns'] ? ' fpi-kenburns' : '') . ($settings['customClass'] ? ' ' . $settings['customClass'] : '') . ($settings['moduleClassSfx'] ? ' ' . $settings['moduleClassSfx'] : '');
?>

<!-- Slider Container -->
<div class="<?php echo htmlspecialchars(trim($rc), ENT_QUOTES, 'UTF-8'); ?>" 
     id="<?php echo htmlspecialchars($mid, ENT_QUOTES, 'UTF-8'); ?>" 
     style="<?php echo htmlspecialchars($rs, ENT_QUOTES, 'UTF-8'); ?>" 
     dir="<?php echo $direction; ?>" 
     data-mode="<?php echo htmlspecialchars($settings['layoutMode'], ENT_QUOTES, 'UTF-8'); ?>" data-dark-mode="<?php echo htmlspecialchars($settings['darkMode'], ENT_QUOTES, 'UTF-8'); ?>" 
     data-per="<?php echo (float)$settings['slidesPerView']; ?>" data-per-tablet="<?php echo (float)$settings['slidesPerViewTablet']; ?>" data-per-mobile="<?php echo (float)$settings['slidesPerViewMobile']; ?>" 
     data-space="<?php echo (int)$settings['spaceBetween']; ?>" data-space-tablet="<?php echo (int)$settings['spaceBetweenTablet']; ?>" data-space-mobile="<?php echo (int)$settings['spaceBetweenMobile']; ?>" 
     data-autoplay="<?php echo $settings['autoplay']?'1':'0'; ?>" data-video-autoplay="<?php echo $settings['videoAutoplay']?'1':'0'; ?>" 
     data-speed="<?php echo (int)$settings['speed']; ?>" data-transition="<?php echo (int)$settings['transitionSpeed']; ?>" 
     data-animation="<?php echo htmlspecialchars($settings['animation'], ENT_QUOTES, 'UTF-8'); ?>" 
     data-kenburns="<?php echo $settings['kenBurns']?'1':'0'; ?>" 
     data-loop="<?php echo $settings['loop']?'1':'0'; ?>" data-random="<?php echo !empty($settings['random'])?'1':'0'; ?>" 
     data-mousewheel="<?php echo $settings['mousewheel']?'1':'0'; ?>" 
     data-hoverpause="<?php echo $settings['pauseOnHover']?'1':'0'; ?>" 
     data-drag="<?php echo $settings['drag']?'1':'0'; ?>" 
     data-parallax="<?php echo $settings['mouseParallax']?'1':'0'; ?>" 
     data-split="<?php echo $settings['splitText']?'1':'0'; ?>" 
     data-height-mode="<?php echo htmlspecialchars($heightMode, ENT_QUOTES, 'UTF-8'); ?>" 
     data-custom-typography="<?php echo $customTypography ? '1' : '0'; ?>"
     data-custom-font="<?php echo $customFont ? '1' : '0'; ?>"
     data-custom-colors="<?php echo $customColors ? '1' : '0'; ?>"
     data-custom-position="<?php echo $customPosition ? '1' : '0'; ?>"
     data-custom-text-align="<?php echo $customTextAlign ? '1' : '0'; ?>"
     data-custom-button="<?php echo $customButton ? '1' : '0'; ?>"
     data-custom-nav="<?php echo $customNav ? '1' : '0'; ?>"
     data-custom-pagination="<?php echo $customPagination ? '1' : '0'; ?>"
     data-module-id="<?php echo (int)$module->id; ?>" 
     role="region" 
     aria-roledescription="carousel" 
     aria-label="<?php echo htmlspecialchars(Text::_('MOD_FPI_SLIDER_PRO_ARIA_LABEL'), ENT_QUOTES, 'UTF-8'); ?>">

    <!-- Skip Link for Accessibility -->
    <a href="#<?php echo $mid; ?>-slide-0" class="fpi-skip-link" style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;" tabindex="0"><?php echo htmlspecialchars(Text::_('MOD_FPI_SLIDER_PRO_SKIP_TO_CONTENT'), ENT_QUOTES, 'UTF-8'); ?></a>

    <!-- Progress Bar -->
    <?php if ($settings['showProgress']) : ?>
    <div class="fpi-slider-pro__progress" aria-hidden="true">
        <div class="fpi-slider-pro__progress-bar"></div>
    </div>
    <?php endif; ?>

    <!-- Slides Container -->
    <div class="fpi-slider-pro__container">
        <div class="fpi-slider-pro__track">
            <?php foreach ($slides as $idx => $s) :
                $slideId = $mid . '-slide-' . $idx;
                $isActive = $idx === 0;
                $slideObjectFit = in_array(($s['slide_object_fit'] ?? ''), ['cover', 'contain'], true) ? $s['slide_object_fit'] : $settings['objectFit'];
                $slideOverlayColor = preg_match('/^#[0-9a-f]{6}$/i', (string) ($s['slide_overlay_color'] ?? '')) ? $s['slide_overlay_color'] : $settings['overlayColor'];
                $slideOverlayOpacity = is_numeric($s['slide_overlay_opacity'] ?? null) ? max(0, min(90, (int) $s['slide_overlay_opacity'])) / 100 : $settings['overlayOpacity'];
                $slideContentPosition = in_array(($s['slide_content_position'] ?? ''), ['top-start','top-center','top-end','middle-start','middle-center','middle-end','bottom-start','bottom-center','bottom-end'], true) ? $s['slide_content_position'] : '';
                $slideTextAlign = in_array(($s['slide_text_align'] ?? ''), ['start','center','end'], true) ? $s['slide_text_align'] : '';
                $slideButtonStyle = in_array(($s['slide_button_style'] ?? ''), ['solid','outline','rounded'], true) ? $s['slide_button_style'] : '';
                $slideTypographyStyle = '';
                if (!empty($s['slide_title_color']) && preg_match('/^#[0-9a-f]{6}$/i', (string) $s['slide_title_color'])) { $slideTypographyStyle .= '--fpi-slide-title-color:' . strtolower($s['slide_title_color']) . ';'; }
                if (!empty($s['slide_title_size']) && is_numeric($s['slide_title_size'])) { $slideTypographyStyle .= '--fpi-slide-title-size:' . max(8, min(120, (int) $s['slide_title_size'])) . 'px;'; }
                if (!empty($s['slide_content_color']) && preg_match('/^#[0-9a-f]{6}$/i', (string) $s['slide_content_color'])) { $slideTypographyStyle .= '--fpi-slide-content-color:' . strtolower($s['slide_content_color']) . ';'; }
                if (!empty($s['slide_content_size']) && is_numeric($s['slide_content_size'])) { $slideTypographyStyle .= '--fpi-slide-content-size:' . max(8, min(80, (int) $s['slide_content_size'])) . 'px;'; }
                if (in_array((string) ($s['slide_title_weight'] ?? ''), ['400','500','600','700','800','900'], true)) { $slideTypographyStyle .= '--fpi-slide-title-weight:' . $s['slide_title_weight'] . ';'; }
                if (isset($s['slide_content_line_height']) && is_numeric($s['slide_content_line_height'])) { $slideTypographyStyle .= '--fpi-slide-content-line-height:' . max(1.1, min(2.5, (float) $s['slide_content_line_height'])) . ';'; }
                if (isset($s['slide_content_max_width']) && is_numeric($s['slide_content_max_width'])) { $slideTypographyStyle .= '--fpi-slide-content-max-width:' . max(200, min(1400, (int) $s['slide_content_max_width'])) . 'px;'; }
                foreach (['tablet' => 'tablet', 'mobile' => 'mobile'] as $device => $suffix) {
                    foreach ([
                        'slide_title_size_' . $suffix => ['--fpi-slide-title-size-' . $device, 8, 120, 'px'],
                        'slide_content_size_' . $suffix => ['--fpi-slide-content-size-' . $device, 8, 80, 'px'],
                        'slide_content_line_height_' . $suffix => ['--fpi-slide-content-line-height-' . $device, 1.1, 2.5, ''],
                        'slide_content_max_width_' . $suffix => ['--fpi-slide-content-max-width-' . $device, $device === 'mobile' ? 120 : 160, $device === 'mobile' ? 700 : 1200, 'px'],
                    ] as $key => [$cssVar, $min, $max, $unit]) {
                        if (isset($s[$key]) && is_numeric($s[$key])) {
                            $number = max($min, min($max, (float) $s[$key]));
                            $slideTypographyStyle .= $cssVar . ':' . $number . $unit . ';';
                        }
                    }
                }
                $slideButtonCustom = !empty($s['slide_button_use_custom']);
                if ($slideButtonCustom) {
                    $slideButtonColors = ['bg'=>'slide_button_bg','text'=>'slide_button_text_color','border'=>'slide_button_border_color','hover'=>'slide_button_hover_bg'];
                    foreach ($slideButtonColors as $var => $key) {
                        $value = strtolower((string) ($s[$key] ?? ''));
                        if (preg_match('/^#[0-9a-f]{6}$/', $value)) { $slideTypographyStyle .= '--fpi-slide-button-' . $var . ':' . $value . ';'; }
                    }
                    $slideButtonNumbers = ['radius'=>['slide_button_radius',0,60],'font-size'=>['slide_button_font_size',10,32],'padding-y'=>['slide_button_padding_y',4,30],'padding-x'=>['slide_button_padding_x',8,60]];
                    foreach ($slideButtonNumbers as $var => [$key, $min, $max]) {
                        if (isset($s[$key]) && is_numeric($s[$key])) { $slideTypographyStyle .= '--fpi-slide-button-' . $var . ':' . max($min, min($max, (int) $s[$key])) . 'px;'; }
                    }
                }
                $slideOverrideClasses = trim(
                    ($slideObjectFit !== $settings['objectFit'] ? 'fpi-slide-fit-' . $slideObjectFit . ' ' : '') .
                    ($slideContentPosition !== '' ? 'fpi-slide-pos-' . $slideContentPosition . ' ' : '') .
                    ($slideTextAlign !== '' ? 'fpi-slide-text-' . $slideTextAlign . ' ' : '') .
                    ($slideButtonStyle !== '' ? 'fpi-slide-btn-' . $slideButtonStyle . ' ' : '') .
                    ($slideButtonCustom ? 'fpi-slide-button-custom' : '')
                );
            ?>
            <?php $hasContent = !empty($s['title']) || !empty($s['content']) || !empty($s['button_text']); ?>
            <div class="fpi-slider-pro__slide <?php echo $isActive ? 'fpi-slider-pro__slide--active' : ''; ?> <?php echo htmlspecialchars($slideOverrideClasses, ENT_QUOTES, 'UTF-8'); ?>" 
                 id="<?php echo htmlspecialchars($slideId, ENT_QUOTES, 'UTF-8'); ?>" 
                 data-delay="<?php echo (int)$s['delay']; ?>" 
                 data-index="<?php echo $idx; ?>" 
                 <?php if ($slideTypographyStyle !== '') : ?>style="<?php echo htmlspecialchars($slideTypographyStyle, ENT_QUOTES, 'UTF-8'); ?>"<?php endif; ?> 
                 role="group"
                 tabindex="-1"
                 aria-roledescription="slide" 
                 aria-label="<?php echo htmlspecialchars(Text::sprintf('MOD_FPI_SLIDER_PRO_SLIDE_OF', $idx+1, count($slides)), ENT_QUOTES, 'UTF-8'); ?>" 
                 <?php if (!empty($s['title'])): ?>aria-labelledby="<?php echo htmlspecialchars($slideId . '-title', ENT_QUOTES, 'UTF-8'); ?>"<?php endif; ?>
                 <?php if (!empty($s['content'])): ?> aria-describedby="<?php echo htmlspecialchars($slideId . '-description', ENT_QUOTES, 'UTF-8'); ?>"<?php endif; ?>
                 aria-hidden="<?php echo $isActive?'false':'true'; ?>" 
                 aria-live="off"
                 <?php echo $isActive ? '' : 'inert'; ?>>

                <!-- Video Slide (Local File) -->
                <?php if ($s['type']==='video' && !empty($s['video'])) : ?>
                <?php
                    $videoPath = (string) (parse_url($s['video'], PHP_URL_PATH) ?: $s['video']);
                    $videoExtension = strtolower(pathinfo($videoPath, PATHINFO_EXTENSION));
                    $videoMime = match ($videoExtension) {
                        'webm' => 'video/webm',
                        'ogv', 'ogg' => 'video/ogg',
                        'mov' => 'video/quicktime',
                        'm4v' => 'video/mp4',
                        '3gp' => 'video/3gpp',
                        'mp4' => 'video/mp4',
                        default => '',
                    };
                ?>
                <video class="fpi-slider-pro__video" 
                       data-src="<?php echo htmlspecialchars($s['video'], ENT_QUOTES, 'UTF-8'); ?>" 
                       <?php if(!empty($s['video_poster'])):?>poster="<?php echo htmlspecialchars($s['video_poster'], ENT_QUOTES, 'UTF-8'); ?>"<?php endif;?> 
                       <?php echo $settings['videoControls'] ? 'controls ' : ''; ?><?php echo $settings['videoMuted'] ? 'muted ' : ''; ?><?php echo $settings['videoLoop'] ? 'loop ' : ''; ?>playsinline preload="none">
                    <source data-src="<?php echo htmlspecialchars($s['video'], ENT_QUOTES, 'UTF-8'); ?>"<?php echo $videoMime !== '' ? ' type="' . htmlspecialchars($videoMime, ENT_QUOTES, 'UTF-8') . '"' : ''; ?>>
                    <?php $videoFallback = !empty($s['video_poster']) ? $s['video_poster'] : ($s['image'] ?? ''); ?>
                    <?php if ($videoFallback !== '') : ?>
                    <img src="<?php echo htmlspecialchars($videoFallback, ENT_QUOTES, 'UTF-8'); ?>"
                         alt="<?php echo htmlspecialchars($s['title'], ENT_QUOTES, 'UTF-8'); ?>"
                         style="width:100%;height:100%;object-fit:cover">
                    <?php endif; ?>
                </video>
                <?php if ($videoFallback !== '') : ?>
                <img class="fpi-slider-pro__video-error-fallback" data-video-error-fallback hidden
                     src="<?php echo htmlspecialchars($videoFallback, ENT_QUOTES, 'UTF-8'); ?>"
                     alt="<?php echo htmlspecialchars($s['title'], ENT_QUOTES, 'UTF-8'); ?>">
                <?php endif; ?>
                <a class="fpi-slider-pro__video-fallback" data-video-error-fallback hidden
                   href="<?php echo htmlspecialchars($s['video'], ENT_QUOTES, 'UTF-8'); ?>" rel="noopener noreferrer"><?php echo htmlspecialchars(Text::_('MOD_FPI_SLIDER_PRO_OPEN_VIDEO'), ENT_QUOTES, 'UTF-8'); ?></a>

                <!-- Video Slide (External URL) -->
                <?php elseif ($s['type']==='video' && !empty($s['video_url'])) : 
                    $em = $helper->getEmbedUrl(
                        $s['video_url'],
                        (bool) $settings['videoAutoplay'],
                        (bool) $settings['videoControls'],
                        (bool) $settings['videoMuted'],
                        (bool) $settings['videoLoop']
                    ); 
                ?>
                <?php if ($em) : ?>
                <iframe class="fpi-slider-pro__iframe"
                        data-src="<?php echo htmlspecialchars($em, ENT_QUOTES, 'UTF-8'); ?>"
                        frameborder="0"
                        sandbox="allow-scripts allow-same-origin allow-presentation"
                        allow="autoplay; fullscreen; picture-in-picture"
                        referrerpolicy="strict-origin-when-cross-origin"
                        allowfullscreen
                        loading="lazy"
                        title="<?php echo htmlspecialchars($s['title'] !== '' ? $s['title'] : Text::_('MOD_FPI_SLIDER_PRO_TYPE_VIDEO'), ENT_QUOTES, 'UTF-8'); ?>"></iframe>
                    <?php $videoFallback = !empty($s['video_poster']) ? $s['video_poster'] : ($s['image'] ?? ''); ?>
                    <?php if ($videoFallback !== '') : ?>
                    <img class="fpi-slider-pro__video-error-fallback" data-video-error-fallback hidden
                         src="<?php echo htmlspecialchars($videoFallback, ENT_QUOTES, 'UTF-8'); ?>"
                         alt="<?php echo htmlspecialchars($s['image_alt'] !== '' ? $s['image_alt'] : $s['title'], ENT_QUOTES, 'UTF-8'); ?>">
                    <?php endif; ?>
                    <a class="fpi-slider-pro__video-fallback" data-video-error-fallback hidden href="<?php echo htmlspecialchars($s['video_url'], ENT_QUOTES, 'UTF-8'); ?>" rel="noopener noreferrer"><?php echo htmlspecialchars(Text::_('MOD_FPI_SLIDER_PRO_OPEN_VIDEO'), ENT_QUOTES, 'UTF-8'); ?></a>
                <?php else : ?>
                    <?php $videoFallback = !empty($s['video_poster']) ? $s['video_poster'] : ($s['image'] ?? ''); ?>
                    <?php if ($videoFallback !== '') : ?>
                    <img src="<?php echo htmlspecialchars($videoFallback, ENT_QUOTES, 'UTF-8'); ?>"
                         alt="<?php echo htmlspecialchars($s['image_alt'] !== '' ? $s['image_alt'] : $s['title'], ENT_QUOTES, 'UTF-8'); ?>"
                         class="fpi-slider-pro__image"
                         loading="<?php echo $isActive ? 'eager' : 'lazy'; ?>"
                         decoding="async">
                    <?php endif; ?>
                    <a class="fpi-slider-pro__video-fallback" href="<?php echo htmlspecialchars($s['video_url'], ENT_QUOTES, 'UTF-8'); ?>" rel="noopener noreferrer"><?php echo htmlspecialchars(Text::_('MOD_FPI_SLIDER_PRO_OPEN_VIDEO'), ENT_QUOTES, 'UTF-8'); ?></a>
                <?php endif; ?>

                <!-- Image Slide or video poster fallback -->
                <?php elseif (!empty($s['image']) || ($s['type'] === 'video' && !empty($s['video_poster']))) : ?>
                <?php $displayImage = !empty($s['image']) ? $s['image'] : $s['video_poster']; ?>
                <img src="<?php echo htmlspecialchars($displayImage, ENT_QUOTES, 'UTF-8'); ?>"
                     alt="<?php echo htmlspecialchars($s['image_alt'] !== '' ? $s['image_alt'] : $s['title'], ENT_QUOTES, 'UTF-8'); ?>"
                     class="fpi-slider-pro__image"
                     loading="<?php echo $isActive ? 'eager' : 'lazy'; ?>"
                     <?php if ($isActive) : ?>fetchpriority="high"<?php endif; ?>
                     decoding="async">
                <?php endif; ?>

                <!-- Overlay Shade -->
                <div class="fpi-slider-pro__shade"
                     style="background-color:<?php echo htmlspecialchars($slideOverlayColor, ENT_QUOTES, 'UTF-8'); ?>;opacity:<?php echo htmlspecialchars((string) $slideOverlayOpacity, ENT_QUOTES, 'UTF-8'); ?>;"
                     aria-hidden="true"></div>

                <!-- Content Overlay -->
                <?php if (!empty($s['title']) || !empty($s['content']) || !empty($s['button_text'])) : ?>
                <div class="fpi-slider-pro__overlay">
                    <div class="fpi-slider-pro__content" id="<?php echo $slideId; ?>-content">
                        <?php if (!empty($s['title'])) : ?>
                        <?php $titleFontStyle = (($settings['fontMode'] ?? 'inherit') !== 'inherit' && !empty($fontFamily)) ? 'font-family:' . htmlspecialchars($fontFamily, ENT_QUOTES, 'UTF-8') . ' !important;' : ""; ?>
                        <h2 id="<?php echo htmlspecialchars($slideId . '-title', ENT_QUOTES, 'UTF-8'); ?>" class="fpi-slider-pro__title" style="color:var(--fpi-slide-title-color,inherit);font-size:var(--fpi-slide-title-size,inherit);<?php echo $titleFontStyle; ?>"><?php echo htmlspecialchars($s['title'], ENT_QUOTES, 'UTF-8'); ?></h2>
                        <?php endif; ?>
                        
                        <?php if (!empty($s['content'])) : ?>
                        <div id="<?php echo htmlspecialchars($slideId . '-description', ENT_QUOTES, 'UTF-8'); ?>" class="fpi-slider-pro__description" style="color:var(--fpi-slide-content-color,inherit);font-size:var(--fpi-slide-content-size,inherit)"><?php echo (string) $s['content']; ?></div>
                        <?php endif; ?>
                        
                        <?php if (!empty($s['button_text']) && !empty($s['link'])) : 
                            $btnText = $s['button_text']==='MOD_FPI_SLIDER_PRO_READ_MORE' ? Text::_('MOD_FPI_SLIDER_PRO_READ_MORE') : $s['button_text']; 
                        ?>
                        <a href="<?php echo htmlspecialchars($s['link'], ENT_QUOTES, 'UTF-8'); ?>" 
                           target="<?php echo htmlspecialchars($s['link_target'], ENT_QUOTES, 'UTF-8'); ?>" 
                           <?php echo $s['link_target']==='_blank'?'rel="noopener noreferrer"':''; ?> 
                           class="fpi-slider-pro__button"><?php echo htmlspecialchars($btnText, ENT_QUOTES, 'UTF-8'); ?></a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Layers -->
                <?php if (!empty($s['layers'])) : ?>
                <div class="fpi-slider-pro__layers">
                    <?php foreach ($s['layers'] as $l) :
                        $st = 'inset-inline-start:' . $l['x'] . '%;top:' . $l['y'] . '%;';
                        // Desktop base typography and stacking must be emitted as real CSS declarations;
                        // tablet/mobile overrides are applied later by responsive CSS variables.
                        $st .= 'z-index:' . (int) ($l['z_index'] ?? 5) . ';font-weight:' . htmlspecialchars((string) ($l['weight'] ?? '400'), ENT_QUOTES, 'UTF-8') . ';line-height:' . (float) ($l['line_height'] ?? 1.4) . ';';
                        $cssDeviceVariables = \FpiSliderPro\Library\Responsive\LayerModel::cssVariables($l['responsiveModel'] ?? []);
                        foreach (($cssDeviceVariables['desktop'] ?? []) as $varKey => $value) {
                            $st .= '--fpi-layer-' . $varKey . ':' . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') . ';';
                        }
                        foreach (['tablet','mobile'] as $device) {
                            foreach (($cssDeviceVariables[$device] ?? []) as $varKey => $value) {
                                $st .= '--fpi-' . $device . '-' . $varKey . ':' . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') . ';';
                            }
                        }
                        if ($l['delay'] > 0) { $st .= 'animation-delay:' . $l['delay'] . 'ms;'; }
                        if ($l['color'] && $l['type'] !== 'shape') { $st .= 'color:' . htmlspecialchars($l['color'], ENT_QUOTES, 'UTF-8') . ';'; }
                        if ($l['size'] > 0) { $st .= 'font-size:' . $l['size'] . 'px;'; }
                        if ($l['width'] > 0) { $st .= 'width:' . $l['width'] . 'px;'; }
                        if ($l['height'] > 0) { $st .= 'height:' . $l['height'] . 'px;'; }
                        if ($l['opacity'] < 1) { $st .= 'filter:opacity(' . $l['opacity'] . ');'; }
                        if ($l['rotate'] !== 0) { $st .= 'rotate:' . $l['rotate'] . 'deg;'; }
                        if ($l['padding'] > 0) { $st .= 'padding:' . $l['padding'] . 'px;'; }
                        if ($l['radius'] > 0) { $st .= 'border-radius:' . $l['radius'] . 'px;'; }
                        if ($l['background']) { $st .= 'background-color:' . htmlspecialchars($l['background'], ENT_QUOTES, 'UTF-8') . ';'; }
                        if ($l['borderWidth'] > 0 && $l['borderColor']) { $st .= 'border:' . $l['borderWidth'] . 'px solid ' . htmlspecialchars($l['borderColor'], ENT_QUOTES, 'UTF-8') . ';'; }
                        if ($l['shadow'] === 'soft') { $st .= 'box-shadow:0 4px 14px rgba(0,0,0,.22);'; }
                        elseif ($l['shadow'] === 'strong') { $st .= 'box-shadow:0 8px 26px rgba(0,0,0,.38);'; }
                        if ($l['type'] === 'shape' && $l['color']) { $st .= 'background-color:' . htmlspecialchars($l['color'], ENT_QUOTES, 'UTF-8') . ';'; }

                        $lc = 'fpi-slider-pro__layer fpi-anim-' . $l['anim'];
                        foreach (['tablet','mobile'] as $device) { if (($l['responsive'][$device]['anim'] ?? '') === 'none') { $lc .= ' fpi-layer-' . $device . '-anim-none'; } }
                        if (!$l['desktop']) { $lc .= ' fpi-layer-hide-desktop'; }
                        if (!$l['tablet']) { $lc .= ' fpi-layer-hide-tablet'; }
                        if (!$l['mobile']) { $lc .= ' fpi-layer-hide-mobile'; }
                        $hasLayerLink = !empty($l['link']) && $l['type'] !== 'button';
                        $layerLink = $hasLayerLink ? htmlspecialchars($l['link'], ENT_QUOTES, 'UTF-8') : '';
                    ?>
                    <?php if ($l['type'] === 'button') : ?>
                        <?php if (!empty($l['link'])) : ?>
                        <a href="<?php echo htmlspecialchars($l['link'], ENT_QUOTES, 'UTF-8'); ?>" class="fpi-slider-pro__button <?php echo htmlspecialchars($lc, ENT_QUOTES, 'UTF-8'); ?>" style="<?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?>"><?php echo $l['content']; ?></a>
                        <?php else : ?>
                        <span class="fpi-slider-pro__button <?php echo htmlspecialchars($lc, ENT_QUOTES, 'UTF-8'); ?>" style="<?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?>"><?php echo $l['content']; ?></span>
                        <?php endif; ?>
                    <?php elseif ($l['type'] === 'heading') : ?>
                        <?php if ($hasLayerLink) : ?><a href="<?php echo $layerLink; ?>" class="<?php echo htmlspecialchars($lc, ENT_QUOTES, 'UTF-8'); ?> fpi-slider-pro__layer-link" style="<?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?>" aria-label="<?php echo htmlspecialchars(strip_tags($l['content']), ENT_QUOTES, 'UTF-8'); ?>"><h3 class="fpi-slider-pro__layer-heading"><?php echo $l['content']; ?></h3></a>
                        <?php else : ?><h3 class="<?php echo htmlspecialchars($lc, ENT_QUOTES, 'UTF-8'); ?>" style="<?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?>"><?php echo $l['content']; ?></h3><?php endif; ?>
                    <?php elseif ($l['type'] === 'image') : ?>
                        <?php if ($hasLayerLink) : ?><a href="<?php echo $layerLink; ?>" class="<?php echo htmlspecialchars($lc, ENT_QUOTES, 'UTF-8'); ?> fpi-slider-pro__layer-link" style="<?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?>"><img src="<?php echo htmlspecialchars($l['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars(strip_tags($l['content']), ENT_QUOTES, 'UTF-8'); ?>" class="fpi-layer-img" loading="lazy" decoding="async"></a>
                        <?php else : ?><img src="<?php echo htmlspecialchars($l['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars(strip_tags($l['content']), ENT_QUOTES, 'UTF-8'); ?>" class="fpi-layer-img <?php echo htmlspecialchars($lc, ENT_QUOTES, 'UTF-8'); ?>" style="<?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?>" loading="lazy" decoding="async"><?php endif; ?>
                    <?php elseif ($l['type'] === 'video') : ?>
                        <?php if ($hasLayerLink) : ?><a href="<?php echo $layerLink; ?>" class="<?php echo htmlspecialchars($lc, ENT_QUOTES, 'UTF-8'); ?> fpi-slider-pro__layer-link" style="<?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?>"><video src="<?php echo htmlspecialchars($l['video'], ENT_QUOTES, 'UTF-8'); ?>" class="fpi-layer-video" controls playsinline preload="metadata"></video></a>
                        <?php else : ?><video src="<?php echo htmlspecialchars($l['video'], ENT_QUOTES, 'UTF-8'); ?>" class="fpi-layer-video <?php echo htmlspecialchars($lc, ENT_QUOTES, 'UTF-8'); ?>" style="<?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?>" controls playsinline preload="metadata"></video><?php endif; ?>
                    <?php elseif ($l['type'] === 'shape') : ?>
                        <?php if ($hasLayerLink) : ?><a href="<?php echo $layerLink; ?>" class="fpi-layer-shape <?php echo htmlspecialchars($lc, ENT_QUOTES, 'UTF-8'); ?> fpi-slider-pro__layer-link" style="<?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?>" aria-label="<?php echo htmlspecialchars($l['content'] !== '' ? $l['content'] : 'Shape', ENT_QUOTES, 'UTF-8'); ?>"></a>
                        <?php else : ?><div class="fpi-layer-shape <?php echo htmlspecialchars($lc, ENT_QUOTES, 'UTF-8'); ?>" style="<?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"></div><?php endif; ?>
                    <?php else : ?>
                        <?php if ($hasLayerLink) : ?><a href="<?php echo $layerLink; ?>" class="<?php echo htmlspecialchars($lc, ENT_QUOTES, 'UTF-8'); ?> fpi-slider-pro__layer-link" style="<?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?>"><?php echo $l['content']; ?></a>
                        <?php else : ?><div class="<?php echo htmlspecialchars($lc, ENT_QUOTES, 'UTF-8'); ?>" style="<?php echo htmlspecialchars($st, ENT_QUOTES, 'UTF-8'); ?>"><?php echo $l['content']; ?></div><?php endif; ?>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach;?>
        </div>
    </div>

    <!-- Navigation Arrows -->
    <?php if ($settings['showNavigation'] && count($slides)>1) : ?>
    <button class="fpi-slider-pro__nav fpi-slider-pro__nav--prev" 
            type="button" 
            aria-label="<?php echo htmlspecialchars(Text::_('MOD_FPI_SLIDER_PRO_PREV'),ENT_QUOTES,'UTF-8');?>" 
            aria-controls="<?php echo htmlspecialchars($mid,ENT_QUOTES,'UTF-8');?>">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="15 18 9 12 15 6"/>
        </svg>
    </button>
    <button class="fpi-slider-pro__nav fpi-slider-pro__nav--next" 
            type="button" 
            aria-label="<?php echo htmlspecialchars(Text::_('MOD_FPI_SLIDER_PRO_NEXT'),ENT_QUOTES,'UTF-8');?>" 
            aria-controls="<?php echo htmlspecialchars($mid,ENT_QUOTES,'UTF-8');?>">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="9 18 15 12 9 6"/>
        </svg>
    </button>
    <?php endif;?>

    <!-- Controls (Play/Pause + Fullscreen) -->
    <?php if (($settings['showPlayPause']||$settings['showFullscreen']) && count($slides)>1) : ?>
    <div class="fpi-slider-pro__controls">
        <?php if($settings['showPlayPause']):?>
        <button class="fpi-slider-pro__control" 
                type="button" 
                data-fpi-action="playpause" 
                aria-label="<?php echo htmlspecialchars(Text::_('MOD_FPI_SLIDER_PRO_PLAY_PAUSE'),ENT_QUOTES,'UTF-8');?>" 
                aria-pressed="false" 
                aria-controls="<?php echo htmlspecialchars($mid,ENT_QUOTES,'UTF-8');?>"></button>
        <?php endif;?>
        
        <?php if($settings['showFullscreen']):?>
        <button class="fpi-slider-pro__control" 
                type="button" 
                data-fpi-action="fullscreen" 
                aria-label="<?php echo htmlspecialchars(Text::_('MOD_FPI_SLIDER_PRO_FULLSCREEN'),ENT_QUOTES,'UTF-8');?>">&#x26F6;</button>
        <?php endif;?>
    </div>
    <?php endif;?>

    <!-- Pagination -->
    <?php if ($settings['showPagination'] && count($slides)>1) :
        if($settings['paginationType']==='fraction'):?>
        <div class="fpi-slider-pro__fraction" aria-live="polite">1 / <?php echo count($slides);?></div>
        
        <?php elseif($settings['paginationType']==='thumbnails'):?>
        <div class="fpi-slider-pro__thumbs" role="group" aria-label="<?php echo htmlspecialchars(Text::_('MOD_FPI_SLIDER_PRO_PAGINATION'),ENT_QUOTES,'UTF-8');?>">
            <?php foreach($slides as $i=>$s):?>
            <button class="fpi-slider-pro__thumb <?php echo $i===0?'fpi-slider-pro__dot--active':'';?>" 
                    type="button" 
                    aria-controls="<?php echo htmlspecialchars($mid.'-slide-'.$i,ENT_QUOTES,'UTF-8');?>" 
                    aria-current="<?php echo $i===0?'true':'false';?>" 
                    aria-label="<?php echo htmlspecialchars(Text::sprintf('MOD_FPI_SLIDER_PRO_GOTO_SLIDE',$i+1),ENT_QUOTES,'UTF-8');?>">
                <?php if(!empty($s['image'])):?>
                <img src="<?php echo htmlspecialchars($s['image'],ENT_QUOTES,'UTF-8');?>" alt="" loading="lazy">
                <?php endif;?>
            </button>
            <?php endforeach;?>
        </div>
        
        <?php else:?>
        <div class="fpi-slider-pro__pagination" role="group" aria-label="<?php echo htmlspecialchars(Text::_('MOD_FPI_SLIDER_PRO_PAGINATION'),ENT_QUOTES,'UTF-8');?>">
            <?php for($i=0;$i<count($slides);$i++):?>
            <button class="fpi-slider-pro__dot <?php echo $i===0?'fpi-slider-pro__dot--active':'';?>" 
                    type="button" 
                    aria-controls="<?php echo htmlspecialchars($mid.'-slide-'.$i,ENT_QUOTES,'UTF-8');?>" 
                    aria-current="<?php echo $i===0?'true':'false';?>" 
                    aria-label="<?php echo htmlspecialchars(Text::sprintf('MOD_FPI_SLIDER_PRO_GOTO_SLIDE',$i+1),ENT_QUOTES,'UTF-8');?>"><?php if(($settings['paginationStyle'] ?? 'dots')==='numbers') echo ($i+1); ?></button>
            <?php endfor;?>
        </div>
        <?php endif;
    endif;?>

    <!-- Section Divider -->
    <?php if($settings['divider']!=='none'):?>
    <div class="fpi-divider fpi-divider-<?php echo htmlspecialchars($settings['divider'],ENT_QUOTES,'UTF-8');?>" aria-hidden="true"></div>
    <?php endif;?>

    <!-- JSON-LD Schema -->
    <?php if(!empty($jsonLd)):?>
    <script type="application/ld+json"><?php echo $jsonLd;?></script>
    <?php endif;?>
</div>