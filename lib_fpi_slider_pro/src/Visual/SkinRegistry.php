<?php
declare(strict_types=1);
namespace FpiSliderPro\Library\Visual;
defined('_JEXEC') or die;

/** Six visual design systems, independent from display structure. */
final class SkinRegistry
{
    private const SKINS = [
        'dark_luxury' => 'Dark Luxury',
        'clean_minimal' => 'Clean Minimal',
        'glass_modern' => 'Glass Modern',
        'bold_editorial' => 'Bold Editorial',
        'corporate_premium' => 'Corporate Premium',
        'neon_creative' => 'Neon Creative',
    ];

    public static function all(): array
    {
        $result = [];
        foreach (self::SKINS as $id => $label) $result[$id] = ['id'=>$id, 'label'=>$label];
        return $result;
    }
    public static function get(string $id): ?array { return self::all()[$id] ?? null; }
    public static function has(string $id): bool { return isset(self::SKINS[$id]); }
    public static function defaultId(): string { return 'dark_luxury'; }
}
