<?php
declare(strict_types=1);
namespace FpiSliderPro\Site\Visual\Renderers;

defined('_JEXEC') or die;
final class RendererRegistry
{
    private const MAP = [
        'cinematic_hero'=>CinematicHeroRenderer::class,'editorial_split'=>EditorialSplitRenderer::class,
        'product_showcase'=>ProductShowcaseRenderer::class,'coverflow_3d'=>Coverflow3DRenderer::class,
        'bento_showcase'=>BentoShowcaseRenderer::class,'luxury_minimal'=>LuxuryMinimalRenderer::class,
        'horizontal_cards'=>HorizontalCardsRenderer::class,'vertical_story'=>VerticalStoryRenderer::class,
        'thumbnail_gallery'=>ThumbnailGalleryRenderer::class,'fullscreen_gallery'=>FullscreenGalleryRenderer::class,
        'video_showcase'=>VideoShowcaseRenderer::class,'portfolio_slider'=>PortfolioSliderRenderer::class,
    ];
    public static function get(string $engine): ?RendererInterface { $class=self::MAP[$engine]??null; return $class ? new $class() : null; }
    public static function all(): array { return array_keys(self::MAP); }
}
