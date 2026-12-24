<?php
declare(strict_types=1);
namespace FpiSliderPro\Library\Visual;
defined('_JEXEC') or die;

/** Independent device profiles; no device inherits another device's submitted values. */
final class ResponsiveConfiguration
{
    private const DEVICES = ['desktop','tablet','mobile'];
    public static function normalize(array $input, array $schema): array
    {
        $result=[];
        foreach (self::DEVICES as $device) {
            $deviceInput = is_array($input[$device] ?? null) ? $input[$device] : [];
            $result[$device] = EngineSchemaRegistry::normalizeFromSchema($schema, $deviceInput);
        }
        return $result;
    }
    public static function devices(): array { return self::DEVICES; }
}
