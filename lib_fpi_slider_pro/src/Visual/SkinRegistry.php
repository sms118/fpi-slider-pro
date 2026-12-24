<?php
declare(strict_types=1);
namespace FpiSliderPro\Library\Visual;
defined('_JEXEC') or die;

/** Six visual design systems, independent from display structure. */
final class SkinRegistry
{
    private const SKINS = [
        'dark_luxury' => ['label'=>'Dark Luxury','description'=>'Warm black, champagne gold and refined serif typography.'],
        'clean_minimal' => ['label'=>'Clean Minimal','description'=>'Bright surfaces, precise blue accents and restrained geometry.'],
        'glass_modern' => ['label'=>'Glass Modern','description'=>'Translucent layers, blur and luminous violet details.'],
        'bold_editorial' => ['label'=>'Bold Editorial','description'=>'Warm paper, oversized serif headlines and vermilion blocks.'],
        'corporate_premium' => ['label'=>'Corporate Premium','description'=>'Deep navy, cool blue accents and disciplined spacing.'],
        'neon_creative' => ['label'=>'Neon Creative','description'=>'Midnight surfaces, electric violet and luminous controls.'],
    ];

    public static function all(): array
    {
        $result = [];
        foreach (self::SKINS as $id => $label) $result[$id] = ['id'=>$id, ...$label];
        return $result;
    }
    public static function get(string $id): ?array { return self::all()[$id] ?? null; }
    public static function has(string $id): bool { return isset(self::SKINS[$id]); }
    public static function defaultId(): string { return 'dark_luxury'; }
}
