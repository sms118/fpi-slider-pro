<?php
declare(strict_types=1);
namespace FpiSliderPro\Library\Visual;
defined('_JEXEC') or die;

/** Catalogue of independently rendered display engines. */
final class EngineRegistry
{
    private const ENGINES = [
        'cinematic_hero' => ['Cinematic Hero', 'hero', ['dark_luxury', 'clean_minimal', 'glass_modern', 'bold_editorial', 'corporate_premium', 'neon_creative']],
        'editorial_split' => ['Editorial Split', 'split', ['clean_minimal', 'bold_editorial', 'corporate_premium', 'dark_luxury']],
        'product_showcase' => ['Product Showcase', 'products', ['clean_minimal', 'glass_modern', 'corporate_premium', 'dark_luxury', 'neon_creative']],
        'coverflow_3d' => ['3D Coverflow', 'coverflow', ['dark_luxury', 'glass_modern', 'neon_creative']],
        'bento_showcase' => ['Bento Showcase', 'bento', ['clean_minimal', 'glass_modern', 'bold_editorial', 'corporate_premium', 'neon_creative']],
        'luxury_minimal' => ['Luxury Minimal', 'minimal', ['dark_luxury', 'clean_minimal', 'corporate_premium']],
        'horizontal_cards' => ['Horizontal Cards', 'cards', ['clean_minimal', 'glass_modern', 'corporate_premium', 'bold_editorial']],
        'vertical_story' => ['Vertical Story', 'story', ['dark_luxury', 'clean_minimal', 'bold_editorial', 'neon_creative']],
        'thumbnail_gallery' => ['Thumbnail Gallery', 'thumbnails', ['clean_minimal', 'dark_luxury', 'corporate_premium']],
        'fullscreen_gallery' => ['Fullscreen Gallery', 'gallery', ['dark_luxury', 'clean_minimal', 'glass_modern']],
        'video_showcase' => ['Video Showcase', 'video', ['dark_luxury', 'glass_modern', 'corporate_premium', 'neon_creative']],
        'portfolio_slider' => ['Portfolio Slider', 'portfolio', ['dark_luxury', 'clean_minimal', 'bold_editorial', 'corporate_premium', 'neon_creative']],
    ];

    public static function all(): array
    {
        $result = [];
        foreach (self::ENGINES as $id => [$label, $renderer, $skins]) {
            $result[$id] = ['id'=>$id, 'label'=>$label, 'renderer'=>$renderer, 'skins'=>$skins];
        }
        return $result;
    }

    public static function get(string $id): ?array { return self::all()[$id] ?? null; }
    public static function has(string $id): bool { return isset(self::ENGINES[$id]); }
    public static function defaultId(): string { return 'cinematic_hero'; }
}
