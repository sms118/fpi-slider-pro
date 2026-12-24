<?php
/**
 * Default parameter values mirrored from the module manifest.
 * Keep this schema synchronized with mod_fpi_slider_pro.xml; the test suite
 * compares the two lists so a new field cannot silently disappear from backups.
 */
namespace FpiSliderPro\Library\Backup;

defined('_JEXEC') or die;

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
        'layout_mode' => 'slider',
        'slides_per_view' => '2',
        'slides_per_view_tablet' => '2',
        'slides_per_view_mobile' => '1',
        'space_between' => '12',
        'space_between_tablet' => '12',
        'space_between_mobile' => '8',
        'divider' => 'none',
        'split_text' => '0',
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
        'design' => 'classic',
        'dark_mode' => 'off',
        'font_mode' => 'inherit',
        'font_family' => '',
        'accent_color' => '#2563eb',
        'accent_color_2' => '#7c3aed',
        'text_color' => '#ffffff',
        'muted_color' => '#d1d5db',
        'title_size' => '3.7',
        'description_size' => '1.25',
        'content_max_width' => '900',
        'title_weight' => '800',
        'height_mode' => 'fixed',
        'height' => '500px',
        'height_tablet' => '400px',
        'height_mobile' => '300px',
        'object_fit' => 'cover',
        'overlay_color' => '#000000',
        'overlay_opacity' => '40',
        'content_position' => 'middle-center',
        'text_align' => 'center',
        'button_style' => 'solid',
        'radius' => '0',
        'shadow' => '0',
        'custom_class' => '',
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
        ];
    }
}
