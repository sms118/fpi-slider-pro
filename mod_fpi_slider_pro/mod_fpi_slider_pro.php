<?php
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

$validatorFile = JPATH_LIBRARIES . '/fpi_slider_pro/src/Security/UrlValidator.php';
$modelFile = JPATH_LIBRARIES . '/fpi_slider_pro/src/Responsive/LayerModel.php';
$helperFile = __DIR__ . '/src/Legacy/FpiSliderProHelper.php';
$visualRendererFile = __DIR__ . '/src/Visual/EngineRenderer.php';

if (!is_file($validatorFile) || !is_file($modelFile)) {
    Log::add('FPI Slider Pro shared library is missing. Install the complete package.', Log::ERROR, 'fpi_slider');
    $app = Factory::getApplication();
    if ($app->getIdentity()->authorise('core.manage', 'com_modules')) {
        echo '<div class="alert alert-danger">' . htmlspecialchars(Text::_('MOD_FPI_SLIDER_PRO_LIBRARY_MISSING'), ENT_QUOTES, 'UTF-8') . '</div>';
    }
    return;
}
require_once $validatorFile;
require_once $modelFile;
$visualLibraryFiles = [
    JPATH_LIBRARIES . '/fpi_slider_pro/src/Visual/EngineRegistry.php',
    JPATH_LIBRARIES . '/fpi_slider_pro/src/Visual/SkinRegistry.php',
    JPATH_LIBRARIES . '/fpi_slider_pro/src/Visual/MotionRegistry.php',
    JPATH_LIBRARIES . '/fpi_slider_pro/src/Visual/EngineSchemaRegistry.php',
    JPATH_LIBRARIES . '/fpi_slider_pro/src/Visual/VisualConfiguration.php',
];
$visualLibraryReady = true;
foreach ($visualLibraryFiles as $visualLibraryFile) {
    if (!is_file($visualLibraryFile)) {
        $visualLibraryReady = false;
        break;
    }
}
if ($visualLibraryReady) {
    foreach ($visualLibraryFiles as $visualLibraryFile) {
        require_once $visualLibraryFile;
    }
} else {
    Log::add('FPI Slider Pro visual registry is unavailable; using the legacy renderer.', Log::WARNING, 'fpi_slider');
}
if (is_file($helperFile)) { require_once $helperFile; }
if ($visualLibraryReady && is_file($visualRendererFile)) { require_once $visualRendererFile; }

$app = Factory::getApplication();
$canManageModules = $app->getIdentity()->authorise('core.manage', 'com_modules');

if (!class_exists('FpiSliderProHelper')) {
    $msg = Text::_('MOD_FPI_SLIDER_PRO_HELPER_MISSING');
    Log::add($msg, Log::ERROR, 'fpi_slider');
    if ($canManageModules) { echo '<div class="alert alert-danger">' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '</div>'; }
    return;
}

try {
    $helper = new FpiSliderProHelper($app);
    $isAmp = $helper->isAmpRequest($params);

    if (!$isAmp) {
        $wa = $app->getDocument()->getWebAssetManager();

        // Register frontend assets from their installed media paths directly.
        // Modules are not auto-discovered by Joomla's asset registry, and a
        // missing/invalid joomla.asset.json must never leave the slider unstyled.
        // Uri::root(true) also preserves installations in a subdirectory.
        $mediaBase = rtrim(Uri::root(true), '/') . '/media/mod_fpi_slider_pro';
        $assetVersion = '13.1.9';

        $wa->registerAndUseStyle(
            'mod_fpi_slider_pro.direct-style',
            $mediaBase . '/css/fpi-slider-pro.css?v=' . $assetVersion
        );
        $wa->registerAndUseScript(
            'mod_fpi_slider_pro.direct-script',
            $mediaBase . '/js/fpi-slider-pro.js?v=' . $assetVersion,
            [],
            ['defer' => true]
        );

        if ($params->get('visual_engine', 'cinematic_hero') !== 'legacy') {
            $wa->registerAndUseStyle(
                'mod_fpi_slider_pro.direct-visual-engines',
                $mediaBase . '/css/fpi-visual-engines.css?v=' . $assetVersion
            );
            $wa->registerAndUseScript(
                'mod_fpi_slider_pro.direct-visual-engines-script',
                $mediaBase . '/js/fpi-visual-engines.js?v=' . $assetVersion,
                [],
                ['defer' => true]
            );
        }

        $css = $helper->sanitizeCss((string) $params->get('custom_css', ''));
        if ($css !== '') { $wa->addInlineStyle($css); }
    }

    $slides = $helper->getSlides($params);
    

    if (count($slides) === 0 && $canManageModules) {
        $src = $params->get('source_type', 'custom');
        $hint = $src === 'articles' 
            ? 'لطفاً بررسی کنید دسته‌های انتخاب‌شده مقاله منتشرشده دارند.' 
            : 'لطفاً در تب اسلایدها، حداقل یک اسلاید با تصویر یا عنوان اضافه کنید.';
        echo '<div class="alert alert-info">ماژول FPI: اسلایدی برای نمایش یافت نشد (' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '). ' . $hint . '</div>';
    }

    $settings  = $helper->getSettings($params);
    $direction = $app->getLanguage()->isRtl() ? 'rtl' : 'ltr';
    $jsonLd    = (!$isAmp && $params->get('seo_jsonld', 0)) ? $helper->getJsonLd($slides) : '';
    
    if (!$isAmp && $params->get('seo_og', 0)) { $helper->addOpenGraph($app->getDocument(), $slides); }
    
    $ampMode = $isAmp;
    $layoutPath = ModuleHelper::getLayoutPath('mod_fpi_slider_pro', $params->get('layout', 'default'));
    
    if ($layoutPath && file_exists($layoutPath)) {
        require $layoutPath;
    }
} catch (\Throwable $e) {
    Log::add('FPI Slider error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine(), Log::ERROR, 'fpi_slider');
    if ($canManageModules) {
        echo '<div class="alert alert-danger">خطایی در FPI Slider رخ داد. لطفاً تنظیمات ماژول را بررسی کنید.</div>';
    }
}