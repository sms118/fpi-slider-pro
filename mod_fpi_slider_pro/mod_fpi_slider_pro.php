<?php
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Language\Text;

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

        // Check the required STYLE assets, not only the base script. A script can
        // already be registered independently while this extension's styles are
        // still absent; skipping the registry in that case leaves the frontend
        // markup completely unstyled.
        $requiredAssets = [
            ['style', 'mod_fpi_slider_pro.style'],
            ['style', 'mod_fpi_slider_pro.visual-engines'],
            ['script', 'mod_fpi_slider_pro.script'],
            ['script', 'mod_fpi_slider_pro.visual-engines-script'],
        ];
        foreach ($requiredAssets as [$assetType, $assetName]) {
            if (!$wa->assetExists($assetType, $assetName)) {
                $wa->getRegistry()->addExtensionRegistryFile('mod_fpi_slider_pro');
                break;
            }
        }

        // Fail visibly in the administrator log if Joomla could not register
        // the extension stylesheet; do not silently render an unstyled slider.
        if (!$wa->assetExists('style', 'mod_fpi_slider_pro.style')) {
            Log::add('FPI Slider Pro base stylesheet is not registered by the Web Asset Manager.', Log::ERROR, 'fpi_slider');
        }
        $wa->useStyle('mod_fpi_slider_pro.style');
        $wa->useScript('mod_fpi_slider_pro.script');
        if ($params->get('visual_engine', 'cinematic_hero') !== 'legacy') {
            $wa->useStyle('mod_fpi_slider_pro.visual-engines');
            $wa->useScript('mod_fpi_slider_pro.visual-engines-script');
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