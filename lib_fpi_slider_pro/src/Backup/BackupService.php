<?php
/**
 * FPI Slider Pro import/export service.
 *
 * @package     FPI Slider Pro
 * @subpackage  Service
 */

namespace FpiSliderPro\Library\Backup;

defined('_JEXEC') or die;

require_once __DIR__ . '/../Security/UrlValidator.php';
require_once __DIR__ . '/../Responsive/LayerModel.php';
require_once __DIR__ . '/ConfigDefaults.php';
require_once __DIR__ . '/../Visual/EngineSchemaRegistry.php';

use Joomla\CMS\Factory;
use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Cache\CacheControllerFactoryInterface;
use FpiSliderPro\Library\Responsive\LayerModel;
use FpiSliderPro\Library\Security\UrlValidator;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Filter\InputFilter;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

final class BackupService
{
    private const SCHEMA_VERSION = '3';
    private const SUPPORTED_SCHEMA_VERSIONS = ['2.0', '2.1', '2.2', '2.3', '2.4', '2.5', '2.6', '2.7', '3'];
    private const EXTENSION = 'mod_fpi_slider_pro';
    private const MAX_SLIDES = 50;
    private const MAX_LAYERS = 30;

    private DatabaseInterface $db;
    private CMSApplicationInterface $app;
    private CacheControllerFactoryInterface $cacheFactory;

    public function __construct(
        CMSApplicationInterface $app,
        DatabaseInterface $db,
        CacheControllerFactoryInterface $cacheFactory
    ) {
        $this->app = $app;
        $this->db = $db;
        $this->cacheFactory = $cacheFactory;
    }

    public function exportModuleParams(int $moduleId): string
    {
        try {
            $this->assertCanEdit($moduleId);
            $params = $this->loadModuleParams($moduleId);

            if ($params === null) {
                throw new \RuntimeException('The requested FPI Slider module does not exist.');
            }

            $params = array_replace(ConfigDefaults::all(), $this->sanitizeParams($params));
            $export = [
                'format' => 'fpi-slider-pro-backup',
                'schema_version' => self::SCHEMA_VERSION,
                'extension' => self::EXTENSION,
                'version' => '13.1.1',
                'exported_at' => Factory::getDate()->toISO8601(),
                'module' => ['id' => $moduleId],
                'params' => $params,
            ];

            return json_encode(
                $export,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            );
        } catch (\Throwable $e) {
            Log::add('FPI Slider Export Error: ' . $e->getMessage(), Log::ERROR, 'fpi_slider');
            throw $e;
        }
    }

    public function importModuleParams(int $moduleId, array $importedData): bool
    {
        try {
            $this->assertCanEdit($moduleId);

            $hasNewFormat = ($importedData['format'] ?? '') === 'fpi-slider-pro-backup';
            $hasKnownExtension = ($importedData['extension'] ?? '') === self::EXTENSION;
            $isLegacyPluginBackup = !$hasNewFormat
                && !$hasKnownExtension
                && (is_array($importedData['settings'] ?? null) || is_array($importedData['slides'] ?? null));
            if (($hasNewFormat && !$hasKnownExtension) || (!$hasNewFormat && !$hasKnownExtension && !$isLegacyPluginBackup)) {
                throw new \InvalidArgumentException(Text::_('MOD_FPI_SLIDER_PRO_IMPORT_INVALID_EXTENSION'));
            }

            // Missing schema_version is accepted for legacy backups. Unknown versions
            // are rejected rather than being partially imported with silent data loss.
            $schemaVersion = (string) ($importedData['schema_version'] ?? '2.0');
            if (!in_array($schemaVersion, self::SUPPORTED_SCHEMA_VERSIONS, true)) {
                throw new \InvalidArgumentException('Unsupported FPI Slider backup schema: ' . $schemaVersion);
            }

            $current = $this->loadModuleParams($moduleId);

            if ($current === null) {
                throw new \RuntimeException('Module not found.');
            }

            // 2.0 exports contain the complete flat module parameter object.
            // Older exports used nested settings/slides; those are still accepted.
            if (isset($importedData['params']) && is_array($importedData['params'])) {
                $incoming = $importedData['params'];
            } else {
                $incoming = [];
                if (isset($importedData['settings']) && is_array($importedData['settings'])) {
                    $incoming = array_merge($incoming, $importedData['settings']);
                }
                if (isset($importedData['slides']) && is_array($importedData['slides'])) {
                    $incoming['slides'] = $importedData['slides'];
                }
            }

            if ($incoming === []) {
                throw new \InvalidArgumentException(Text::_('MOD_FPI_SLIDER_PRO_IMPORT_INVALID_STRUCTURE'));
            }

            $cleanIncoming = $this->sanitizeParams($incoming);
            $merged = self::mergeSanitizedParams($current, $cleanIncoming, $schemaVersion);

            $newParamsJson = json_encode(
                $merged,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            );

            $moduleName = self::EXTENSION;
            $query = $this->db->getQuery(true)
                ->update($this->db->quoteName('#__modules'))
                ->set($this->db->quoteName('params') . ' = :params')
                ->where($this->db->quoteName('id') . ' = :id')
                ->where($this->db->quoteName('module') . ' = :module')
                ->where($this->db->quoteName('client_id') . ' = 0')
                ->bind(':params', $newParamsJson)
                ->bind(':id', $moduleId, ParameterType::INTEGER)
                ->bind(':module', $moduleName);

            $this->db->transactionStart();
            try {
                $this->db->setQuery($query);
                if (!$this->db->execute()) {
                    throw new \RuntimeException('Database update failed.');
                }
                $this->db->transactionCommit();
            } catch (\Throwable $exception) {
                $this->db->transactionRollback();
                throw $exception;
            }

            $this->clearRelevantCaches();
            return true;
        } catch (\Throwable $e) {
            Log::add('FPI Slider Import Error: ' . $e->getMessage(), Log::ERROR, 'fpi_slider');
            throw $e;
        }
    }

    /** Merge already-sanitized incoming parameters according to the backup contract. */
    public static function mergeSanitizedParams(array $current, array $incoming, string $schemaVersion): array
    {
        if ($schemaVersion === '3') {
            return array_replace(ConfigDefaults::all(), $incoming);
        }

        return array_replace($current, $incoming);
    }

    private function assertCanEdit(int $moduleId): void
    {
        if (!$this->app->isClient('administrator')) {
            throw new \RuntimeException('FPI Slider backup operations are available only in the administrator application.');
        }
        $identity = $this->app->getIdentity();
        if (!$identity || $identity->guest || $moduleId <= 0 || !$identity->authorise('core.edit', 'com_modules.module.' . $moduleId)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'));
        }
    }

    private function loadModuleParams(int $moduleId): ?array
    {
        $moduleName = self::EXTENSION;
        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName('params'))
            ->from($this->db->quoteName('#__modules'))
            ->where($this->db->quoteName('id') . ' = :id')
            ->where($this->db->quoteName('module') . ' = :module')
            ->where($this->db->quoteName('client_id') . ' = 0')
            ->bind(':id', $moduleId, ParameterType::INTEGER)
            ->bind(':module', $moduleName);

        $this->db->setQuery($query);
        $json = (string) $this->db->loadResult();

        if ($json === '') {
            return null;
        }

        $decoded = json_decode($json, true);

        if (!is_array($decoded)) {
            throw new \RuntimeException('Module parameters contain invalid JSON.');
        }

        return $decoded;
    }

    private function sanitizeParams(array $params): array
    {
        $allowed = [
            'source_type', 'visual_engine', 'visual_skin', 'visual_motion', 'engine_settings', 'engine_max_width', 'media_edge', 'slides', 'category', 'article_count', 'article_ordering', 'video_autoplay', 'video_controls', 'video_muted', 'video_loop',
            'article_show_text', 'article_show_link', 'article_text_length',
            'layout_mode', 'animation', 'autoplay', 'speed', 'transition_speed', 'loop', 'random',
            'pause_on_hover', 'drag', 'mouse_parallax', 'split_text', 'kenburns', 'hover_zoom',
            'height_mode', 'height', 'height_tablet', 'height_mobile', 'slides_per_view',
            'slides_per_view_tablet', 'slides_per_view_mobile', 'space_between',
            'space_between_tablet', 'space_between_mobile', 'custom_class', 'custom_css',
            'divider', 'show_navigation', 'show_pagination', 'pagination_type', 'show_progress',
            'show_playpause', 'show_fullscreen', 'mousewheel', 'design', 'dark_mode', 'font_mode',
            'font_family', 'nav_style', 'pagination_style', 'accent_color', 'accent_color_2',
            'text_color', 'muted_color', 'title_size', 'description_size', 'content_max_width',
            'title_weight', 'object_fit', 'overlay_color', 'overlay_opacity', 'content_position',
            'text_align', 'button_style', 'radius', 'shadow', 'amp_support', 'seo_jsonld', 'seo_og', 'moduleclass_sfx',
            'layout', 'cache', 'cache_time', 'cachemode',
        ];

        $booleanKeys = [
            'autoplay', 'video_autoplay', 'video_controls', 'video_muted', 'video_loop', 'loop', 'random',
            'pause_on_hover', 'show_navigation', 'show_pagination', 'show_progress', 'shadow',
            'show_playpause', 'show_fullscreen', 'drag', 'mousewheel', 'mouse_parallax', 'split_text',
            'kenburns', 'hover_zoom', 'amp_support', 'seo_jsonld', 'seo_og', 'article_show_text', 'article_show_link', 'cache',
        ];
        $clean = [];

        foreach ($allowed as $key) {
            if (!array_key_exists($key, $params)) {
                continue;
            }

            $value = $params[$key];

            if ($key === 'engine_settings') {
                if (is_string($value)) {
                    if (strlen($value) > 32768) {
                        continue;
                    }
                    $decodedSettings = json_decode($value, true);
                    $value = is_array($decodedSettings) ? $decodedSettings : [];
                }
                if (!is_array($value) || count($value) > 12) {
                    $value = [];
                }
                $cleanSettings = [];
                foreach (\\FpiSliderPro\\Library\\Visual\\EngineSchemaRegistry::all() as $engineId => $schema) {
                    $engineValues = $value[$engineId] ?? [];
                    if (is_array($engineValues)) {
                        $cleanSettings[$engineId] = \\FpiSliderPro\\Library\\Visual\\EngineSchemaRegistry::normalizeFromSchema($schema, $engineValues);
                    }
                }
                $clean[$key] = json_encode($cleanSettings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
                continue;
            }

            if ($key === 'slides') {
                $clean[$key] = $this->sanitizeSlides($this->collection($value));
                continue;
            }

            // Only known collection parameters may contain arrays. This prevents
            // crafted backups from injecting nested structures into scalar Joomla fields.
            if (in_array($key, ['category'], true)) {
                if (is_scalar($value) || $value === null || is_array($value) || is_object($value)) {
                    $categoryValues = $this->collection($value);
                    if ($categoryValues !== [] || is_array($value) || is_object($value) || (is_string($value) && str_starts_with(trim($value), '['))) {
                        $ids = array_map(static fn ($id) => is_scalar($id) && is_numeric($id) ? (int) $id : 0, $categoryValues);
                        $clean[$key] = array_values(array_unique(array_filter($ids, static fn ($id) => $id > 0)));
                    } else {
                        $clean[$key] = is_scalar($value) && is_numeric($value) && (int) $value > 0 ? (string) (int) $value : '';
                    }
                }
                continue;
            }

            if ($key === 'layout') {
                if (is_scalar($value)) {
                    $layout = trim((string) $value);
                    if (preg_match('/^[a-zA-Z0-9_-]{1,64}:[a-zA-Z0-9_-]{1,64}$/', $layout)) {
                        $clean[$key] = $layout;
                    }
                }
                continue;
            }

            $enumValues = [
                'source_type' => ['custom', 'articles'],
                'layout_mode' => ['slider', 'carousel', 'coverflow', 'vertical', 'stack', 'showcase'],
                'design' => ['classic','minimal','hero','modern','magazine','neon','aurora','brutalism','cinematic','split','polaroid','luxury','swiss'],
                'dark_mode' => ['auto', 'on', 'off'], 'font_mode' => ['inherit', 'system', 'custom'],
                'divider' => ['none', 'wave', 'slant', 'curve'],
                'content_position' => ['top-start','top-center','top-end','middle-start','middle-center','middle-end','bottom-start','bottom-center','bottom-end'],
                'text_align' => ['start', 'center', 'end'], 'button_style' => ['solid', 'outline', 'rounded'],
                'visual_engine' => ['legacy', 'cinematic_hero', 'editorial_split', 'product_showcase', 'coverflow_3d', 'bento_showcase', 'luxury_minimal', 'horizontal_cards', 'vertical_story', 'thumbnail_gallery', 'fullscreen_gallery', 'video_showcase', 'portfolio_slider'],
                'visual_skin' => ['dark_luxury', 'clean_minimal', 'glass_modern', 'bold_editorial', 'corporate_premium', 'neon_creative'],
                'visual_motion' => ['fade', 'slide', 'zoom', 'parallax', 'morph', 'three_d'],
                'media_edge' => ['none', 'wave'],
                'height_mode' => ['fixed', 'auto', 'aspect'],
                'object_fit' => ['cover', 'contain'],
                'article_ordering' => ['latest', 'oldest', 'title', 'hits', 'random'],
                'animation' => ['fade', 'slide', 'zoom', 'clip', 'curtain', 'flip'],
                'pagination_type' => ['dots', 'fraction', 'thumbnails'],
                'nav_style' => ['glass', 'solid', 'minimal', 'square'],
                'pagination_style' => ['dots', 'pill', 'line', 'numbers'],
                'cachemode' => ['itemid'],
            ];
            if (isset($enumValues[$key])) {
                if (is_scalar($value)) {
                    $candidate = trim((string) $value);
                    $defaults = ConfigDefaults::all();
                    $clean[$key] = in_array($candidate, $enumValues[$key], true)
                        ? $candidate
                        : (string) ($defaults[$key] ?? $enumValues[$key][0]);
                }
                continue;
            }

            $numericBounds = [
                'article_count' => [1, 20], 'article_text_length' => [20, 500],
                'engine_max_width' => [0, 2400], 'speed' => [1000, 30000], 'transition_speed' => [100, 3000],
                'height' => [180, 1600], 'height_tablet' => [160, 1200], 'height_mobile' => [140, 900],
                'slides_per_view' => [1, 5], 'slides_per_view_tablet' => [1, 4], 'slides_per_view_mobile' => [1, 2],
                'space_between' => [0, 80], 'space_between_tablet' => [0, 60], 'space_between_mobile' => [0, 40],
                'overlay_opacity' => [0, 90], 'title_size' => [1.2, 6], 'description_size' => [0.75, 2],
                'content_max_width' => [280, 1400], 'title_weight' => [300, 900], 'radius' => [0, 100],
            ];
            if (isset($numericBounds[$key])) {
                if (is_scalar($value) && is_numeric($value)) {
                    [$minimum, $maximum] = $numericBounds[$key];
                    $number = max($minimum, min($maximum, (float) $value));
                    $decimalKeys = ['slides_per_view', 'slides_per_view_tablet', 'slides_per_view_mobile', 'title_size', 'description_size'];
                    $clean[$key] = (string) (in_array($key, $decimalKeys, true) ? round($number, 2) : (int) round($number));
                }
                continue;
            }

            if (in_array($key, ['accent_color', 'accent_color_2', 'text_color', 'muted_color', 'overlay_color'], true)) {
                if (is_scalar($value) && preg_match('/^#[0-9a-f]{6}$/i', (string) $value)) {
                    $clean[$key] = strtolower((string) $value);
                }
                continue;
            }

            if ($key === 'font_family') {
                if (is_scalar($value)) {
                    $candidate = trim((string) $value);
                    if (strlen($candidate) <= 120 && preg_match('/^[a-zA-Z0-9 ,_-]*$/', $candidate)) {
                        $clean[$key] = $candidate;
                    }
                }
                continue;
            }

            if (in_array($key, ['custom_class', 'moduleclass_sfx'], true)) {
                if (is_scalar($value)) {
                    $clean[$key] = substr(preg_replace('/[^a-zA-Z0-9 _-]/', '', (string) $value) ?? '', 0, 128);
                }
                continue;
            }

            if ($key === 'custom_css') {
                if (is_scalar($value)) {
                    $css = substr((string) $value, 0, 2000);
                    $css = str_replace(['<', '>'], '', $css);
                    $css = preg_replace('~/\\*.*?\\*/~s', '', $css) ?? '';
                    $css = preg_replace('/@(?:import|charset|namespace|document|font-face)\\b[^;{}]*(?:;)?/i', '', $css) ?? '';
                    $css = preg_replace('/(?:expression|javascript|vbscript|behavior|-moz-binding)\\s*[:(]/i', '', $css) ?? '';
                    $css = preg_replace('/url\\s*\\([^)]*\\)/i', 'none', $css) ?? '';
                    $clean[$key] = substr_count($css, '{') === substr_count($css, '}') ? trim($css) : '';
                }
                continue;
            }

            if ($key === 'cache_time') {
                if (is_scalar($value) && is_numeric($value)) {
                    $clean[$key] = (string) max(0, min(86400, (int) $value));
                }
                continue;
            }

            if (is_scalar($value) || $value === null) {
                if (in_array($key, $booleanKeys, true)) {
                    $clean[$key] = in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true) ? '1' : '0';
                } else {
                    $clean[$key] = $value;
                }
            }
        }

        return $clean;
    }

    private function sanitizeSlides(array $slides): array
    {
        $clean = [];

        foreach (array_slice($slides, 0, self::MAX_SLIDES) as $slide) {
            if (!is_array($slide)) {
                continue;
            }

            $clean[] = [
                'title' => $this->text($slide['title'] ?? '', 255),
                'type' => in_array($this->text($slide['type'] ?? 'image', 20), ['image', 'video', 'text'], true) ? $this->text($slide['type'] ?? 'image', 20) : 'image',
                'image' => $this->mediaUrl($slide['image'] ?? ''),
                'image_alt' => $this->text($slide['image_alt'] ?? '', 250),
                'video' => $this->mediaUrl($slide['video'] ?? ''),
                'video_poster' => $this->mediaUrl($slide['video_poster'] ?? ''),
                'video_url' => $this->httpUrl($slide['video_url'] ?? ''),
                'content' => $this->richText($slide['content'] ?? '', 5000),
                'link' => $this->url($slide['link'] ?? ''),
                'link_target' => ($slide['link_target'] ?? '_self') === '_blank' ? '_blank' : '_self',
                'button_text' => $this->text($slide['button_text'] ?? '', 100),
                'delay' => max(0, min(30000, $this->number($slide['delay'] ?? 0))),
                'slide_object_fit' => in_array(($slide['slide_object_fit'] ?? ''), ['cover', 'contain'], true) ? $slide['slide_object_fit'] : '',
                'slide_overlay_use_custom' => $this->isTruthy($slide['slide_overlay_use_custom'] ?? false) ? '1' : '0',
                'slide_overlay_color' => $this->isTruthy($slide['slide_overlay_use_custom'] ?? false) ? $this->hexColor($slide['slide_overlay_color'] ?? '') : '',
                'slide_overlay_opacity' => ($slide['slide_overlay_opacity'] ?? '') !== '' ? max(0, min(90, $this->number($slide['slide_overlay_opacity']))) : '',
                'slide_content_position' => in_array(($slide['slide_content_position'] ?? ''), ['top-start','top-center','top-end','middle-start','middle-center','middle-end','bottom-start','bottom-center','bottom-end'], true) ? $slide['slide_content_position'] : '',
                'slide_text_align' => in_array(($slide['slide_text_align'] ?? ''), ['start','center','end'], true) ? $slide['slide_text_align'] : '',
                'slide_button_style' => in_array(($slide['slide_button_style'] ?? ''), ['solid','outline','rounded'], true) ? $slide['slide_button_style'] : '',
                'slide_button_use_custom' => $this->isTruthy($slide['slide_button_use_custom'] ?? false) ? '1' : '0',
                'slide_button_bg' => $this->isTruthy($slide['slide_button_use_custom'] ?? false) ? $this->hexColor($slide['slide_button_bg'] ?? '') : '',
                'slide_button_text_color' => $this->isTruthy($slide['slide_button_use_custom'] ?? false) ? $this->hexColor($slide['slide_button_text_color'] ?? '') : '',
                'slide_button_border_color' => $this->isTruthy($slide['slide_button_use_custom'] ?? false) ? $this->hexColor($slide['slide_button_border_color'] ?? '') : '',
                'slide_button_hover_bg' => $this->isTruthy($slide['slide_button_use_custom'] ?? false) ? $this->hexColor($slide['slide_button_hover_bg'] ?? '') : '',
                'slide_button_radius' => in_array(strtolower((string) ($slide['slide_button_use_custom'] ?? '0')), ['1','true','yes','on'], true) && ($slide['slide_button_radius'] ?? '') !== '' && is_numeric($slide['slide_button_radius']) ? max(0, min(60, (int) $slide['slide_button_radius'])) : '',
                'slide_button_font_size' => in_array(strtolower((string) ($slide['slide_button_use_custom'] ?? '0')), ['1','true','yes','on'], true) && ($slide['slide_button_font_size'] ?? '') !== '' && is_numeric($slide['slide_button_font_size']) ? max(10, min(32, (int) $slide['slide_button_font_size'])) : '',
                'slide_button_padding_y' => in_array(strtolower((string) ($slide['slide_button_use_custom'] ?? '0')), ['1','true','yes','on'], true) && ($slide['slide_button_padding_y'] ?? '') !== '' && is_numeric($slide['slide_button_padding_y']) ? max(4, min(30, (int) $slide['slide_button_padding_y'])) : '',
                'slide_button_padding_x' => in_array(strtolower((string) ($slide['slide_button_use_custom'] ?? '0')), ['1','true','yes','on'], true) && ($slide['slide_button_padding_x'] ?? '') !== '' && is_numeric($slide['slide_button_padding_x']) ? max(8, min(60, (int) $slide['slide_button_padding_x'])) : '',
                'slide_title_color_custom' => $this->isTruthy($slide['slide_title_color_custom'] ?? false) ? '1' : '0',
                'slide_title_color' => $this->isTruthy($slide['slide_title_color_custom'] ?? false) ? $this->hexColor($slide['slide_title_color'] ?? '') : '',
                'slide_title_size' => ($slide['slide_title_size'] ?? '') !== '' && is_numeric($slide['slide_title_size']) ? max(8, min(120, (int) $slide['slide_title_size'])) : '',
                'slide_content_color_custom' => $this->isTruthy($slide['slide_content_color_custom'] ?? false) ? '1' : '0',
                'slide_content_color' => $this->isTruthy($slide['slide_content_color_custom'] ?? false) ? $this->hexColor($slide['slide_content_color'] ?? '') : '',
                'slide_content_size' => ($slide['slide_content_size'] ?? '') !== '' && is_numeric($slide['slide_content_size']) ? max(8, min(80, (int) $slide['slide_content_size'])) : '',
                'slide_title_weight' => is_scalar($slide['slide_title_weight'] ?? null) && in_array((string) $slide['slide_title_weight'], ['400','500','600','700','800','900'], true) ? (string) $slide['slide_title_weight'] : '',
                'slide_content_line_height' => ($slide['slide_content_line_height'] ?? '') !== '' && is_numeric($slide['slide_content_line_height']) ? max(1.1, min(2.5, (float) $slide['slide_content_line_height'])) : '',
                'slide_content_max_width' => ($slide['slide_content_max_width'] ?? '') !== '' && is_numeric($slide['slide_content_max_width']) ? max(200, min(1400, (int) $slide['slide_content_max_width'])) : '',
                'slide_title_size_tablet' => ($slide['slide_title_size_tablet'] ?? '') !== '' && is_numeric($slide['slide_title_size_tablet']) ? max(8, min(120, (int) $slide['slide_title_size_tablet'])) : '',
                'slide_title_size_mobile' => ($slide['slide_title_size_mobile'] ?? '') !== '' && is_numeric($slide['slide_title_size_mobile']) ? max(8, min(120, (int) $slide['slide_title_size_mobile'])) : '',
                'slide_content_size_tablet' => ($slide['slide_content_size_tablet'] ?? '') !== '' && is_numeric($slide['slide_content_size_tablet']) ? max(8, min(80, (int) $slide['slide_content_size_tablet'])) : '',
                'slide_content_size_mobile' => ($slide['slide_content_size_mobile'] ?? '') !== '' && is_numeric($slide['slide_content_size_mobile']) ? max(8, min(80, (int) $slide['slide_content_size_mobile'])) : '',
                'slide_content_line_height_tablet' => ($slide['slide_content_line_height_tablet'] ?? '') !== '' && is_numeric($slide['slide_content_line_height_tablet']) ? max(1.1, min(2.5, (float) $slide['slide_content_line_height_tablet'])) : '',
                'slide_content_line_height_mobile' => ($slide['slide_content_line_height_mobile'] ?? '') !== '' && is_numeric($slide['slide_content_line_height_mobile']) ? max(1.1, min(2.5, (float) $slide['slide_content_line_height_mobile'])) : '',
                'slide_content_max_width_tablet' => ($slide['slide_content_max_width_tablet'] ?? '') !== '' && is_numeric($slide['slide_content_max_width_tablet']) ? max(160, min(1200, (int) $slide['slide_content_max_width_tablet'])) : '',
                'slide_content_max_width_mobile' => ($slide['slide_content_max_width_mobile'] ?? '') !== '' && is_numeric($slide['slide_content_max_width_mobile']) ? max(120, min(700, (int) $slide['slide_content_max_width_mobile'])) : '',

                'layers' => $this->sanitizeLayers($this->collection($slide['layers'] ?? [])),
            ];
        }

        return $clean;
    }

    private function sanitizeLayers($layers): array
    {
        if (!is_array($layers)) {
            return [];
        }

        $clean = [];

        foreach (array_slice($layers, 0, self::MAX_LAYERS) as $layer) {
            if (!is_array($layer)) {
                continue;
            }

            $responsiveModel = LayerModel::migrateLegacyLayer($layer);
            $clean[] = [
                'l_responsive' => LayerModel::encode($responsiveModel),
                'l_group' => is_scalar($layer['l_group'] ?? null) && preg_match('/^fpi-group-[a-z0-9-]{1,48}$/i', (string) $layer['l_group']) ? strtolower((string) $layer['l_group']) : '',
                'l_group_name' => $this->text($layer['l_group_name'] ?? '', 64),
                'l_type' => in_array($this->text($layer['l_type'] ?? 'text', 20), ['text', 'heading', 'button', 'image', 'video', 'shape'], true) ? $this->text($layer['l_type'] ?? 'text', 20) : 'text',
                'l_content' => $this->richLayerText($layer['l_content'] ?? ''),
                'l_link' => $this->url($layer['l_link'] ?? ''),
                'l_image' => $this->mediaUrl($layer['l_image'] ?? ''),
                'l_video' => $this->mediaUrl($layer['l_video'] ?? ''),
                'l_x' => max(0, min(100, $this->number($layer['l_x'] ?? 5, 5))),
                'l_y' => max(0, min(100, $this->number($layer['l_y'] ?? 5, 5))),
                'l_z_index' => max(0, min(1000, $this->number($layer['l_z_index'] ?? 5, 5))),
                'l_weight' => in_array((string) ($layer['l_weight'] ?? '400'), ['400','500','600','700','800','900'], true) ? (string) ($layer['l_weight'] ?? '400') : '400',
                'l_line_height' => is_numeric($layer['l_line_height'] ?? null) ? max(0.8, min(3, (float) $layer['l_line_height'])) : 1.4,
                'l_anim' => in_array($this->text($layer['l_anim'] ?? 'fade', 20), ['none', 'fade', 'up', 'down', 'start', 'end', 'zoom'], true) ? $this->text($layer['l_anim'] ?? 'fade', 20) : 'fade',
                'l_delay' => max(0, min(10000, $this->number($layer['l_delay'] ?? 0))),
                'l_size' => max(0, min(200, $this->number($layer['l_size'] ?? 0))),
                'l_color' => is_scalar($layer['l_color'] ?? null) && preg_match('/^#[0-9a-f]{6}$/i', (string) $layer['l_color']) ? (string) $layer['l_color'] : '',
                'l_width' => max(0, min(2000, $this->number($layer['l_width'] ?? 0))),
                'l_height' => max(0, min(2000, $this->number($layer['l_height'] ?? 0))),
                'l_opacity' => max(0, min(100, $this->number($layer['l_opacity'] ?? 100, 100))),
                'l_rotate' => max(-180, min(180, $this->number($layer['l_rotate'] ?? 0))),
                'l_padding' => max(0, min(60, $this->number($layer['l_padding'] ?? 0))),
                'l_radius' => max(0, min(100, $this->number($layer['l_radius'] ?? 0))),
                'l_background' => is_scalar($layer['l_background'] ?? null) && preg_match('/^#[0-9a-f]{6}$/i', (string) $layer['l_background']) ? (string) $layer['l_background'] : '',
                'l_border_width' => max(0, min(20, $this->number($layer['l_border_width'] ?? 0))),
                'l_border_color' => is_scalar($layer['l_border_color'] ?? null) && preg_match('/^#[0-9a-f]{6}$/i', (string) $layer['l_border_color']) ? (string) $layer['l_border_color'] : '',
                'l_shadow' => in_array($this->text($layer['l_shadow'] ?? 'none', 20), ['none', 'soft', 'strong'], true) ? $this->text($layer['l_shadow'] ?? 'none', 20) : 'none',
                'l_desktop' => is_scalar($layer['l_desktop'] ?? '1') && in_array(strtolower((string) ($layer['l_desktop'] ?? '1')), ['1', 'true', 'yes', 'on'], true) ? '1' : '0',
                'l_tablet' => is_scalar($layer['l_tablet'] ?? '1') && in_array(strtolower((string) ($layer['l_tablet'] ?? '1')), ['1', 'true', 'yes', 'on'], true) ? '1' : '0',
                'l_mobile' => is_scalar($layer['l_mobile'] ?? '1') && in_array(strtolower((string) ($layer['l_mobile'] ?? '1')), ['1', 'true', 'yes', 'on'], true) ? '1' : '0',
            ];
            foreach (['tablet','mobile'] as $device) {
                foreach (['x','y','z_index','weight','line_height','size','color','width','height','opacity','rotate','padding','radius','background','border_width','border_color','shadow','delay','anim'] as $key) {
                    $field = 'l_' . $key . '_' . $device;
                    $raw = $layer[$field] ?? '';
                    if (!is_scalar($raw) || (string) $raw === '') { continue; }
                    $raw = (string) $raw;
                    if (in_array($key, ['color','background','border_color'], true) && !preg_match('/^#[0-9a-f]{6}$/i', $raw)) { continue; }
                    if ($key === 'shadow' && !in_array($raw, ['none','soft','strong'], true)) { continue; }
                    if ($key === 'weight' && !in_array($raw, ['400','500','600','700','800','900'], true)) { continue; }
                    if ($key === 'line_height') { if (!is_numeric($raw)) { continue; } $raw = (string) max(0.8, min(3, (float) $raw)); }
                    if ($key === 'anim' && !in_array($raw, ['none','fade','up','down','start','end','zoom'], true)) { continue; }
                    if (in_array($key, ['x','y','z_index','size','width','height','opacity','rotate','padding','radius','delay'], true)) {
                        if (!is_numeric($raw)) { continue; }
                        $bounds = ['x'=>[0,100],'y'=>[0,100],'size'=>[0,200],'width'=>[0,2000],'height'=>[0,2000],'opacity'=>[0,100],'rotate'=>[-180,180],'padding'=>[0,60],'radius'=>[0,100],'delay'=>[0,10000],'z_index'=>[0,1000]];
                        [$minimum,$maximum] = $bounds[$key];
                        $raw = (string) max($minimum, min($maximum, (float) $raw));
                    }
                    $clean[array_key_last($clean)][$field] = $raw;
                }
            }
            
        }

        return $clean;
    }

    private function richLayerText($value): string
    {
        if (!is_scalar($value)) { return ''; }
        $source = (string) $value;
        $source = preg_replace('~<(script|style|iframe|object|embed|svg|math|template|noscript)\b[^>]*>.*?</\1\s*>~is', '', $source) ?? '';
        $source = preg_replace('~<(script|style|iframe|object|embed|svg|math|template|noscript)\b[^>]*/\s*>~is', '', $source) ?? '';
        $html = strip_tags($source, '<span><strong><b><em><i><u><br><p>');
        $clean = preg_replace_callback('/<(span|strong|b|em|i|u|p|br)\b([^>]*)>/i', static function ($m) {
            $tag = strtolower($m[1]);
            $style = '';
            if (preg_match('/\bstyle\s*=\s*(["\'])(.*?)\1/is', $m[2], $styleMatch)) {
                $safe = [];
                foreach (explode(';', $styleMatch[2]) as $declaration) {
                    if (strpos($declaration, ':') === false) { continue; }
                    [$property, $value] = array_map('trim', explode(':', $declaration, 2));
                    if (in_array($property, ['color','background-color'], true) && preg_match('/^(?:#[0-9a-f]{3,8}|rgb\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*\))$/i', $value)) { $safe[] = $property . ':' . $value; }
                    elseif ($property === 'font-weight' && in_array($value, ['normal','bold','400','500','600','700','800','900'], true)) { $safe[] = $property . ':' . $value; }
                    elseif ($property === 'font-style' && in_array($value, ['normal','italic'], true)) { $safe[] = $property . ':' . $value; }
                    elseif ($property === 'text-decoration' && in_array($value, ['none','underline','line-through'], true)) { $safe[] = $property . ':' . $value; }
                }
                if ($safe) { $style = ' style="' . htmlspecialchars(implode(';', $safe), ENT_QUOTES, 'UTF-8') . '"'; }
            }
            return '<' . $tag . $style . '>';
        }, $html);
        return $this->truncateSafeHtml((string) $clean, 2000);
    }

    private function truncateSafeHtml(string $html, int $max): string
    {
        if ($max <= 0 || $html === '') { return ''; }
        if (!preg_match_all('/<\/?(?:span|strong|b|em|i|u|br|p|small|ul|ol|li|a)\b[^>]*>|[^<]+/iu', $html, $matches)) { return ''; }
        $result = '';
        $stack = [];
        $remaining = $max;
        foreach ($matches[0] as $token) {
            if ($token[0] === '<') {
                if (preg_match('/^<\/([a-z0-9]+)\s*>$/i', $token, $close)) {
                    $tag = strtolower($close[1]);
                    if (in_array($tag, $stack, true)) {
                        while ($stack) { $open = array_pop($stack); $result .= '</' . $open . '>'; if ($open === $tag) { break; } }
                    }
                } elseif (preg_match('/^<([a-z0-9]+)\b/i', $token, $open)) {
                    $tag = strtolower($open[1]); $result .= $token;
                    if ($tag !== 'br' && !preg_match('/\/\s*>$/', $token)) { $stack[] = $tag; }
                }
                continue;
            }
            if ($remaining <= 0) { break; }
            $decoded = html_entity_decode($token, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $characters = preg_split('//u', $decoded, -1, PREG_SPLIT_NO_EMPTY);
            $length = is_array($characters) ? count($characters) : strlen($decoded);
            if ($length > $remaining) {
                $result .= htmlspecialchars(implode('', array_slice($characters ?: str_split($decoded), 0, $remaining)), ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $remaining = 0; break;
            }
            $result .= $token; $remaining -= $length;
        }
        while ($stack) { $result .= '</' . array_pop($stack) . '>'; }
        return $result;
    }

    private function utf8Substr(string $value, int $start, ?int $length = null): string
    {
        if (function_exists('mb_substr')) {
            return mb_substr($value, $start, $length, 'UTF-8');
        }
        $characters = preg_split('//u', $value, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($characters)) {
            return substr($value, $start, $length);
        }
        return implode('', array_slice($characters, $start, $length));
    }

    /** Normalize untrusted boolean-like values without array/object casts. */
    private function isTruthy($value): bool
    {
        return is_scalar($value) && in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true);
    }

    /** Return a strict six-digit hex color or an empty string. */
    private function hexColor($value): string
    {
        if (!is_scalar($value)) {
            return '';
        }

        $candidate = (string) $value;
        return preg_match('/^#[0-9a-f]{6}$/i', $candidate) ? strtolower($candidate) : '';
    }

    private function number($value, int $default = 0): int
    {
        return is_scalar($value) && is_numeric($value) ? (int) $value : $default;
    }

    private function collection($value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (is_object($value)) {
            return get_object_vars($value);
        }

        if (is_string($value) && $value !== '' && strlen($value) <= 2097152) {
            try {
                $decoded = json_decode($value, true, 32, JSON_THROW_ON_ERROR);
                return is_array($decoded) ? $decoded : [];
            } catch (\JsonException $e) {
                return [];
            }
        }

        return [];
    }

    private function text($value, int $max): string
    {
        if (!is_scalar($value)) {
            return '';
        }

        return $this->utf8Substr(strip_tags((string) $value), 0, max(0, $max));
    }

    private function url($value): string
    {
        return is_scalar($value) ? UrlValidator::validate((string) $value) : '';
    }

    private function mediaUrl($value): string
    {
        return is_scalar($value) ? UrlValidator::validateMedia((string) $value) : '';
    }

    private function httpUrl($value): string
    {
        return is_scalar($value) ? UrlValidator::validateHttpUrl((string) $value) : '';
    }

    private function richText($value, int $max): string
    {
        if (!is_scalar($value)) {
            return '';
        }
        $source = (string) $value;
        if (strlen($source) > 131072) {
            $source = substr($source, 0, 131072);
        }
        $filter = InputFilter::getInstance(
            ['p', 'br', 'strong', 'b', 'em', 'i', 'span', 'small', 'ul', 'ol', 'li', 'a'],
            ['href', 'title', 'class'],
            InputFilter::ONLY_ALLOW_DEFINED_TAGS,
            InputFilter::ONLY_ALLOW_DEFINED_ATTRIBUTES,
            1
        );

        return $this->truncateSafeHtml((string) $filter->clean($source, 'html'), max(0, $max));
    }

    private function clearRelevantCaches(): void
    {
        foreach (['com_modules', 'mod_fpi_slider_pro', 'page'] as $group) {
            try {
                $cache = $this->cacheFactory->createCacheController('callback', ['defaultgroup' => $group]);
                $cache->clean($group);
            } catch (\Throwable $exception) {
                Log::add('FPI Slider cache cleanup failed for group ' . $group . ': ' . $exception->getMessage(), Log::WARNING, 'fpi_slider');
            }
        }
    }
}
