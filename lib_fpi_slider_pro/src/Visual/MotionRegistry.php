<?php
declare(strict_types=1);
namespace FpiSliderPro\Library\Visual;
defined('_JEXEC') or die;

/** Motion behavior is orthogonal to both structure and visual skin. */
final class MotionRegistry
{
    private const MOTIONS = [
        'slide' => [
            'label' => 'Slide',
            'capabilities' => ['translate'],
        ],
        'fade' => [
            'label' => 'Fade',
            'capabilities' => ['opacity'],
        ],
        'parallax' => [
            'label' => 'Parallax',
            'capabilities' => ['depth', 'translate'],
        ],
        'zoom' => [
            'label' => 'Zoom',
            'capabilities' => ['scale'],
        ],
        'morph' => [
            'label' => 'Morph',
            'capabilities' => ['clip', 'radius', 'scale'],
        ],
        'three_d' => [
            'label' => '3D Motion',
            'capabilities' => ['perspective', 'rotate', 'translate'],
        ],
    ];
    public static function all(): array { return self::MOTIONS; }
    public static function get(string $id): ?array { return self::MOTIONS[$id] ?? null; }
    public static function has(string $id): bool { return isset(self::MOTIONS[$id]); }
    public static function defaultId(): string { return 'slide'; }
}
