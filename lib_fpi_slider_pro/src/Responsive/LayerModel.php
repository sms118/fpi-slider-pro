<?php
/**
 * @package     FPI.SliderPro.Library
 * @copyright   (C) 2026 Fasle Paeiz Iranian
 * @license     GNU General Public License version 2 or later
 */
declare(strict_types=1);

namespace FpiSliderPro\Library\Responsive;

defined('_JEXEC') or die;

/**
 * Canonical, device-independent layer style model.
 *
 * Each device always owns a complete set of values. There is deliberately no
 * inheritance/fallback behaviour in this model. Legacy flat fields are read
 * only by migrateLegacyLayer().
 */
final class LayerModel
{
    public const SCHEMA = 1;
    public const DEVICES = ['desktop', 'tablet', 'mobile'];

    /** @var array<string, array{type:string, default:mixed, min?:float, max?:float, values?:list<string>}> */
    private const PROPERTIES = [
        'x'             => ['type' => 'number', 'default' => 5, 'min' => 0, 'max' => 100],
        'y'             => ['type' => 'number', 'default' => 10, 'min' => 0, 'max' => 100],
        'z_index'       => ['type' => 'number', 'default' => 5, 'min' => 0, 'max' => 1000],
        'weight'        => ['type' => 'enum', 'default' => '400', 'values' => ['400','500','600','700','800','900']],
        'line_height'   => ['type' => 'number', 'default' => 1.4, 'min' => 0.8, 'max' => 3, 'step' => 0.1],
        'size'          => ['type' => 'number', 'default' => 0, 'min' => 0, 'max' => 200],
        'color'         => ['type' => 'color', 'default' => '#ffffff'],
        'width'         => ['type' => 'number', 'default' => 0, 'min' => 0, 'max' => 2000],
        'height'        => ['type' => 'number', 'default' => 0, 'min' => 0, 'max' => 2000],
        'opacity'       => ['type' => 'number', 'default' => 100, 'min' => 0, 'max' => 100],
        'rotate'        => ['type' => 'number', 'default' => 0, 'min' => -180, 'max' => 180],
        'padding'       => ['type' => 'number', 'default' => 0, 'min' => 0, 'max' => 60],
        'radius'        => ['type' => 'number', 'default' => 0, 'min' => 0, 'max' => 100],
        'background'    => ['type' => 'color-empty', 'default' => ''],
        'border_width'  => ['type' => 'number', 'default' => 0, 'min' => 0, 'max' => 20],
        'border_color'  => ['type' => 'color-empty', 'default' => ''],
        'shadow'        => ['type' => 'enum', 'default' => 'none', 'values' => ['none','soft','strong']],
        'delay'         => ['type' => 'number', 'default' => 0, 'min' => 0, 'max' => 10000, 'step' => 100],
        'anim'          => ['type' => 'enum', 'default' => 'fade', 'values' => ['none','fade','up','down','start','end','zoom']],
    ];

    /** Return the canonical list of style property names. */
    public static function properties(): array
    {
        return array_keys(self::PROPERTIES);
    }

    /** Return the schema in a safe, JSON-ready form for the administrator editor. */
    public static function clientSchema(): array
    {
        return self::PROPERTIES;
    }

    /** Build a complete default object for one device. */
    public static function defaults(): array
    {
        $values = [];
        foreach (self::PROPERTIES as $name => $definition) {
            $values[$name] = $definition['default'];
        }

        return $values;
    }

    /** Build a complete canonical responsive object. */
    public static function emptyModel(): array
    {
        $defaults = self::defaults();

        return [
            'schema' => self::SCHEMA,
            'devices' => [
                'desktop' => $defaults,
                'tablet'  => $defaults,
                'mobile'  => $defaults,
            ],
        ];
    }

    /**
     * Normalize an already canonical model. Missing values receive schema
     * defaults; unknown devices/properties and malformed values are discarded.
     */
    public static function normalize(mixed $input): array
    {
        $decoded = self::toArray($input);
        $model = self::emptyModel();
        $devices = self::toArray($decoded['devices'] ?? null);

        foreach (self::DEVICES as $device) {
            $source = self::toArray($devices[$device] ?? null);
            foreach (self::PROPERTIES as $property => $definition) {
                if (array_key_exists($property, $source)) {
                    $model['devices'][$device][$property] = self::sanitizeValue($source[$property], $definition);
                }
            }
        }

        return $model;
    }

    /**
     * One-time adapter for the legacy Joomla subform layer record.
     * Every device receives its own full object. A blank old override is
     * initialized from the old desktop value to preserve the old appearance,
     * but after migration the resulting value is independent and never falls
     * back to another device.
     */
    public static function migrateLegacyLayer(array $legacy): array
    {
        $responsiveRaw = $legacy['l_responsive'] ?? null;
        $hasResponsiveData = (is_string($responsiveRaw) && trim($responsiveRaw) !== '')
            || is_array($responsiveRaw)
            || is_object($responsiveRaw);

        if ($hasResponsiveData) {
            $canonical = self::toArray($responsiveRaw);
            if (($canonical['schema'] ?? null) === self::SCHEMA && is_array($canonical['devices'] ?? null)) {
                return self::normalize($canonical);
            }
            // Invalid or unknown canonical data must not erase recoverable legacy fields.
        }

        $model = self::emptyModel();
        foreach (self::DEVICES as $device) {
            foreach (self::PROPERTIES as $property => $definition) {
                $field = 'l_' . $property;
                if ($device !== 'desktop') {
                    $field .= '_' . $device;
                }

                $raw = $legacy[$field] ?? null;
                if ($device !== 'desktop' && ($raw === null || (is_string($raw) && trim($raw) === ''))) {
                    $desktopRaw = $legacy['l_' . $property] ?? $definition['default'];
                    $raw = $desktopRaw;
                }

                $model['devices'][$device][$property] = self::sanitizeValue($raw ?? $definition['default'], $definition);
            }
        }

        return $model;
    }

    /** Encode a normalized model for the hidden Joomla form field. */
    public static function encode(mixed $model): string
    {
        return json_encode(
            self::normalize($model),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        );
    }

    /** Decode JSON and normalize it, rejecting invalid JSON. */
    public static function decode(string $json): array
    {
        if (strlen($json) > 65536) {
            throw new \InvalidArgumentException('Responsive layer data exceeds the allowed size.');
        }

        try {
            $decoded = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new \InvalidArgumentException('Responsive layer data is not valid JSON.', 0, $exception);
        }

        if (!is_array($decoded)) {
            throw new \InvalidArgumentException('Responsive layer data must be a JSON object.');
        }

        return self::normalize($decoded);
    }

    /** Return one device's style values, without fallback to other devices. */
    public static function forDevice(mixed $model, string $device): array
    {
        if (!in_array($device, self::DEVICES, true)) {
            throw new \InvalidArgumentException('Unknown responsive device.');
        }

        return self::normalize($model)['devices'][$device];
    }

    /**
     * Convert the canonical model into CSS custom properties for every device.
     * The returned maps are complete; tablet/mobile values never reference the
     * desktop variables as fallbacks.
     */
    public static function cssVariables(mixed $model): array
    {
        $normalized = self::normalize($model);
        $animations = [
            'none' => 'none', 'fade' => 'fpiFade', 'up' => 'fpiUp',
            'down' => 'fpiDown', 'start' => 'fpiStart', 'end' => 'fpiEnd', 'zoom' => 'fpiZoom',
        ];
        $result = [];

        foreach (self::DEVICES as $device) {
            $v = $normalized['devices'][$device];
            $result[$device] = [
                'animation-name' => $animations[$v['anim']] ?? 'fpiFade',
                'x' => $v['x'] . '%',
                'y' => $v['y'] . '%',
                'z-index' => (string) $v['z_index'],
                ($device === 'desktop' ? 'font-weight' : 'weight') => (string) $v['weight'],
                'line-height' => (string) $v['line_height'],
                'size' => $v['size'] > 0 ? $v['size'] . 'px' : 'inherit',
                'color' => $v['color'] !== '' ? $v['color'] : 'inherit',
                'width' => $v['width'] > 0 ? $v['width'] . 'px' : 'inherit',
                'height' => $v['height'] > 0 ? $v['height'] . 'px' : 'inherit',
                'opacity' => (string) ((float) $v['opacity'] / 100),
                'rotate' => $v['rotate'] !== 0 ? $v['rotate'] . 'deg' : 'inherit',
                'padding' => $v['padding'] . 'px',
                'radius' => $v['radius'] . 'px',
                'background' => $v['background'] !== '' ? $v['background'] : 'inherit',
                'border-width' => $v['border_width'] . 'px',
                'border-color' => $v['border_color'] !== '' ? $v['border_color'] : 'inherit',
                'border-style' => $v['border_width'] > 0 && $v['border_color'] !== '' ? 'solid' : 'none',
                'shadow' => $v['shadow'] === 'soft'
                    ? '0 4px 14px rgba(0,0,0,.22)'
                    : ($v['shadow'] === 'strong' ? '0 8px 26px rgba(0,0,0,.38)' : 'none'),
                'delay' => $v['delay'] . 'ms',
            ];
        }

        return $result;
    }

    /** Validate and sanitize a single property value using the shared schema. */
    public static function sanitizeProperty(string $property, mixed $value): mixed
    {
        if (!isset(self::PROPERTIES[$property])) {
            throw new \InvalidArgumentException('Unknown responsive layer property.');
        }

        return self::sanitizeValue($value, self::PROPERTIES[$property]);
    }

    private static function sanitizeValue(mixed $value, array $definition): mixed
    {
        $type = $definition['type'];
        if ($type === 'enum') {
            $candidate = is_scalar($value) ? (string) $value : '';
            return in_array($candidate, $definition['values'], true) ? $candidate : $definition['default'];
        }

        if ($type === 'color' || $type === 'color-empty') {
            $candidate = is_scalar($value) ? trim((string) $value) : '';
            if ($type === 'color-empty' && $candidate === '') {
                return '';
            }
            return preg_match('/^#[0-9a-f]{6}$/i', $candidate) ? strtolower($candidate) : $definition['default'];
        }

        if (!is_numeric($value)) {
            return $definition['default'];
        }

        $number = max($definition['min'], min($definition['max'], (float) $value));
        if (in_array($definition['default'], [0, 5, 10, 100], true)) {
            return (int) round($number);
        }

        return round($number, 2);
    }

    private static function toArray(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if (is_object($value)) {
            return get_object_vars($value);
        }
        if (is_string($value) && $value !== '' && strlen($value) <= 65536) {
            try {
                $decoded = json_decode($value, true, 16, JSON_THROW_ON_ERROR);
                return is_array($decoded) ? $decoded : [];
            } catch (\JsonException) {
                return [];
            }
        }
        return [];
    }
}
