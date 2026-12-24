<?php
defined('_JEXEC') or die;

use Joomla\CMS\Form\FormField;
use Joomla\CMS\Factory;

class JFormFieldFpienginesettings extends FormField
{
    protected $type = 'Fpienginesettings';

    protected function getInput(): string
    {
        $registry = JPATH_LIBRARIES . '/fpi_slider_pro/src/Visual/EngineSchemaRegistry.php';
        if (!is_file($registry)) {
            return '<div class="alert alert-danger">FPI Slider Pro visual schema library is missing.</div>';
        }
        require_once $registry;
        if (!class_exists(\FpiSliderPro\Library\Visual\EngineSchemaRegistry::class)) {
            return '<div class="alert alert-danger">FPI Slider Pro visual schema is unavailable.</div>';
        }

        $schemas = \FpiSliderPro\Library\Visual\EngineSchemaRegistry::all();
        $encodedSchemas = json_encode($schemas, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        $value = is_string($this->value) ? $this->value : '';
        if (strlen($value) > 32768 || !is_array(json_decode($value, true))) {
            $value = '{}';
        }

        $wa = Factory::getApplication()->getDocument()->getWebAssetManager();
        if (!$wa->assetExists('script', 'mod_fpi_slider_pro.admin-fields')) {
            $wa->getRegistry()->addExtensionRegistryFile('mod_fpi_slider_pro');
        }
        $wa->useScript('mod_fpi_slider_pro.admin-fields');

        $id = htmlspecialchars($this->id, ENT_QUOTES, 'UTF-8');
        $name = htmlspecialchars($this->name, ENT_QUOTES, 'UTF-8');
        $json = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        $schemaAttribute = htmlspecialchars((string) $encodedSchemas, ENT_QUOTES, 'UTF-8');

        return '<div class="fpi-engine-settings" data-fpi-engine-settings data-schemas="' . $schemaAttribute . '">'
            . '<input type="hidden" id="' . $id . '" name="' . $name . '" value="' . $json . '">'
            . '<div class="fpi-engine-settings-controls" data-engine-settings-controls></div>'
            . '<p class="form-text">تنظیمات اختصاصی هر موتور جداگانه ذخیره می‌شود و با تغییر موتور از بین نمی‌رود.</p>'
            . '</div>';
    }
}
