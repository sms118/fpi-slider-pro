<?php
declare(strict_types=1);
namespace FpiSliderPro\Library\Visual;
defined('_JEXEC') or die;

/** Validates the new visual schema independently from legacy settings. */
final class VisualConfiguration
{
    public static function normalize(array $input): array
    {
        $engine = self::identifier($input['engine'] ?? EngineRegistry::defaultId());
        if (!EngineRegistry::has($engine)) $engine = EngineRegistry::defaultId();

        $definition = EngineRegistry::get($engine);
        $skin = self::identifier($input['skin'] ?? SkinRegistry::defaultId());
        if (!SkinRegistry::has($skin) || !in_array($skin, $definition['skins'], true)) {
            $skin = $definition['skins'][0] ?? SkinRegistry::defaultId();
        }

        $motion = self::identifier($input['motion'] ?? MotionRegistry::defaultId());
        if (!MotionRegistry::has($motion)) $motion = MotionRegistry::defaultId();

        $rawEngineSettings = is_array($input['engine_settings'] ?? null) ? $input['engine_settings'] : [];
        if (isset($rawEngineSettings[$engine]) && is_array($rawEngineSettings[$engine])) {
            $rawEngineSettings = $rawEngineSettings[$engine];
        }

        return [
            'schema_version' => 2,
            'engine' => $engine,
            'skin' => $skin,
            'motion' => $motion,
            'engine_settings' => EngineSchemaRegistry::normalize($engine, $rawEngineSettings),
            // No motion-specific settings are exposed yet; discard untrusted/unknown keys.
            'motion_settings' => [],
        ];
    }

    private static function identifier(mixed $value): string
    {
        return is_string($value) && preg_match('/^[a-z][a-z0-9_]{1,63}$/', $value) ? $value : '';
    }
}
