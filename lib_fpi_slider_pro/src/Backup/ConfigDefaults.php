<?php
declare(strict_types=1);

namespace FpiSliderPro\Library\Backup;

defined('_JEXEC') or die;

/**
 * Defaults for the persisted top-level fields in mod_fpi_slider_pro.xml.
 * Legacy parameters are accepted separately by BackupService for old exports.
 */
final class ConfigDefaults
{
    public static function all(): array
    {
        return [
            'source_type' => 'custom',
            'category' => [],
            'article_count' => '5',
            'article_ordering' => 'latest',
            'article_show_text' => '1',
            'article_text_length' => '150',
            'article_show_link' => '1',
            'slides' => [],
            'visual_engine' => 'cinematic_hero',
            'visual_skin' => 'dark_luxury',
            'visual_motion' => 'fade',
            'engine_settings' => '{}',
            'height_mode' => 'fixed',
            'height' => '500',
            'height_tablet' => '400',
            'height_mobile' => '300',
            'engine_max_width' => '0',
            'object_fit' => 'cover',
            'media_edge' => 'none',
            'autoplay' => '1',
            'video_autoplay' => '0',
            'video_controls' => '1',
            'video_muted' => '1',
            'video_loop' => '1',
            'speed' => '5000',
            'transition_speed' => '800',
            'animation' => 'fade',
            'kenburns' => '0',
            'hover_zoom' => '0',
            'loop' => '1',
            'random' => '0',
            'pause_on_hover' => '1',
            'drag' => '1',
            'mouse_parallax' => '0',
            'show_navigation' => '1',
            'show_pagination' => '1',
            'pagination_type' => 'dots',
            'show_progress' => '0',
            'show_playpause' => '0',
            'show_fullscreen' => '0',
            'mousewheel' => '0',
            'nav_style' => 'glass',
            'pagination_style' => 'dots',
            'seo_jsonld' => '0',
            'seo_og' => '0',
            'amp_support' => '0',
            'custom_css' => '',
            'layout' => '_:default',
            'moduleclass_sfx' => '',
            'cache' => '1',
            'cache_time' => '900',
            'cachemode' => 'itemid',
        ];
    }
}
