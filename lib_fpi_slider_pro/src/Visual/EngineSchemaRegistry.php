<?php
declare(strict_types=1);
namespace FpiSliderPro\Library\Visual;
defined('_JEXEC') or die;

/** Engine-specific controls. Values are metadata, never executable code. */
final class EngineSchemaRegistry
{
    private const COMMON = [
        'height' => ['type'=>'number','min'=>240,'max'=>1400,'default'=>560,'unit'=>'px'],
        'gap' => ['type'=>'number','min'=>0,'max'=>80,'default'=>24,'unit'=>'px'],
    ];
    private const SCHEMAS = [
        'cinematic_hero' => ['height','content_alignment','image_focus','overlay_strength','show_kicker','show_progress'],
        'editorial_split' => ['split_ratio','image_side','content_alignment','media_radius','show_kicker'],
        'product_showcase' => ['visible_slides','gap','image_ratio','show_price','show_discount','card_elevation','center_mode'],
        'coverflow_3d' => ['visible_slides','depth','rotation','stretch','modifier','center_mode'],
        'bento_showcase' => ['columns','featured_span','card_ratio','gap','show_labels'],
        'luxury_minimal' => ['height','content_alignment','image_focus','show_kicker','divider_style'],
        'horizontal_cards' => ['visible_slides','card_width','image_ratio','gap','peek'],
        'vertical_story' => ['story_progress','numbering','snap_strength','content_alignment','height'],
        'thumbnail_gallery' => ['thumb_position','thumb_size','thumb_gap','image_ratio','show_counter'],
        'fullscreen_gallery' => ['image_fit','show_counter','show_caption','zoom_enabled','background'],
        'video_showcase' => ['video_fit','poster_mode','show_controls','mute_default','show_caption'],
        'portfolio_slider' => ['visible_slides','image_ratio','show_category','show_project_meta','card_style'],
    ];
    private const DEFINITIONS = [
        'visible_slides'=>['type'=>'number','min'=>1,'max'=>6,'default'=>3],
        'content_alignment'=>['type'=>'select','options'=>['start','center','end'],'default'=>'start'],
        'image_focus'=>['type'=>'select','options'=>['center','top','bottom','left','right'],'default'=>'center'],
        'overlay_strength'=>['type'=>'number','min'=>0,'max'=>90,'default'=>35],
        'show_kicker'=>['type'=>'boolean','default'=>true], 'show_progress'=>['type'=>'boolean','default'=>true],
        'split_ratio'=>['type'=>'select','options'=>['40/60','50/50','60/40'],'default'=>'50/50'],
        'image_side'=>['type'=>'select','options'=>['start','end'],'default'=>'end'],
        'media_radius'=>['type'=>'number','min'=>0,'max'=>48,'default'=>12],
        'image_ratio'=>['type'=>'select','options'=>['1/1','4/5','3/2','16/9'],'default'=>'4/5'],
        'show_price'=>['type'=>'boolean','default'=>true], 'show_discount'=>['type'=>'boolean','default'=>true],
        'card_elevation'=>['type'=>'select','options'=>['none','soft','high'],'default'=>'soft'], 'center_mode'=>['type'=>'boolean','default'=>true],
        'depth'=>['type'=>'number','min'=>0,'max'=>500,'default'=>120], 'rotation'=>['type'=>'number','min'=>0,'max'=>60,'default'=>35],
        'stretch'=>['type'=>'number','min'=>-100,'max'=>100,'default'=>0], 'modifier'=>['type'=>'number','min'=>1,'max'=>5,'default'=>2],
        'columns'=>['type'=>'number','min'=>2,'max'=>6,'default'=>3], 'featured_span'=>['type'=>'select','options'=>['2x1','2x2','3x2'],'default'=>'2x2'],
        'card_ratio'=>['type'=>'select','options'=>['1/1','4/5','3/2'],'default'=>'3/2'], 'show_labels'=>['type'=>'boolean','default'=>true],
        'divider_style'=>['type'=>'select','options'=>['none','line','ornament'],'default'=>'line'],
        'card_width'=>['type'=>'number','min'=>180,'max'=>640,'default'=>320], 'peek'=>['type'=>'boolean','default'=>true],
        'story_progress'=>['type'=>'boolean','default'=>true], 'numbering'=>['type'=>'boolean','default'=>true], 'snap_strength'=>['type'=>'select','options'=>['mandatory','proximity'],'default'=>'mandatory'],
        'thumb_position'=>['type'=>'select','options'=>['bottom','left','right'],'default'=>'bottom'], 'thumb_size'=>['type'=>'number','min'=>48,'max'=>180,'default'=>88], 'thumb_gap'=>['type'=>'number','min'=>2,'max'=>24,'default'=>8], 'show_counter'=>['type'=>'boolean','default'=>true],
        'image_fit'=>['type'=>'select','options'=>['contain','cover'],'default'=>'contain'], 'show_caption'=>['type'=>'boolean','default'=>true], 'zoom_enabled'=>['type'=>'boolean','default'=>true], 'background'=>['type'=>'color','default'=>'#111111'],
        'video_fit'=>['type'=>'select','options'=>['cover','contain'],'default'=>'cover'], 'poster_mode'=>['type'=>'select','options'=>['poster','first-frame'],'default'=>'poster'], 'show_controls'=>['type'=>'boolean','default'=>true], 'mute_default'=>['type'=>'boolean','default'=>true],
        'show_category'=>['type'=>'boolean','default'=>true], 'show_project_meta'=>['type'=>'boolean','default'=>true], 'card_style'=>['type'=>'select','options'=>['flat','outlined','elevated'],'default'=>'elevated'],
    ];
    public static function all(): array
    {
        $all = [];
        foreach (array_keys(self::SCHEMAS) as $engine) {
            $all[$engine] = self::forEngine($engine);
        }

        return $all;
    }

    public static function forEngine(string $engine): array
    {
        $keys = self::SCHEMAS[$engine] ?? [];
        $schema = [];
        foreach ($keys as $key) {
            if ($key === 'height') $schema[$key] = self::COMMON['height'];
            elseif ($key === 'gap') $schema[$key] = self::COMMON['gap'];
            elseif (isset(self::DEFINITIONS[$key])) $schema[$key] = self::DEFINITIONS[$key];
        }
        return $schema;
    }
    public static function normalize(string $engine, array $values): array
    {
        return self::normalizeFromSchema(self::forEngine($engine), $values);
    }

    public static function normalizeFromSchema(array $schema, array $values): array
    {
        $out = [];
        foreach ($schema as $key => $definition) {
            $value = $values[$key] ?? $definition['default'] ?? null;
            if ($definition['type'] === 'number') {
                $value = is_scalar($value) && is_numeric($value)
                    ? (int) max($definition['min'], min($definition['max'], (float) $value))
                    : (int) $definition['default'];
            } elseif ($definition['type'] === 'boolean') {
                $validBooleans = [true, false, 1, 0, '1', '0', 'true', 'false', 'on', 'off', 'yes', 'no'];
                $value = in_array($value, $validBooleans, true)
                    ? filter_var($value, FILTER_VALIDATE_BOOL)
                    : (bool) $definition['default'];
            } elseif ($definition['type'] === 'select' && !in_array($value, $definition['options'], true)) {
                $value = $definition['default'];
            } elseif ($definition['type'] === 'color' && (!is_string($value) || !preg_match('/^#[0-9a-f]{6}$/i', $value))) {
                $value = $definition['default'];
            }
            $out[$key] = $value;
        }
        return $out;
    }
}
