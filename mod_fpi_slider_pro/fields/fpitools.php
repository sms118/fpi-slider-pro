<?php
/**
 * FPI Slider Pro backup controls.
 *
 * Presentation only. The Ajax plugin owns transport and the shared library
 * owns backup validation, schema conversion and persistence.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Plugin\PluginHelper;

class JFormFieldFpitools extends FormField
{
    protected $type = 'Fpitools';

    protected function getInput()
    {
        $app = Factory::getApplication();
        $language = $app->getLanguage();
        $language->load('mod_fpi_slider_pro', JPATH_ADMINISTRATOR, $language->getTag(), true);
        foreach ([
            'MOD_FPI_SLIDER_PRO_IMPORT_SUCCESS', 'MOD_FPI_SLIDER_PRO_IMPORT_ERROR',
            'MOD_FPI_SLIDER_PRO_EXPORT_ERROR', 'MOD_FPI_SLIDER_PRO_INVALID_JSON',
            'MOD_FPI_SLIDER_PRO_FILE_TOO_LARGE', 'MOD_FPI_SLIDER_PRO_IMPORT_CONFIRM',
            'MOD_FPI_SLIDER_PRO_AJAX_BOOTSTRAP_MISSING', 'MOD_FPI_SLIDER_PRO_TOOLS_SAVE_FIRST',
        ] as $languageKey) {
            Text::script($languageKey);
        }
        $wa = $app->getDocument()->getWebAssetManager();
        if (!$wa->assetExists('script', 'mod_fpi_slider_pro.backup-tools')) {
            $wa->getRegistry()->addExtensionRegistryFile('mod_fpi_slider_pro');
        }
        $wa->useScript('mod_fpi_slider_pro.backup-tools');

        $moduleId = (int) $app->getInput()->getInt('id', 0);
        $suffix = preg_replace('/[^A-Za-z0-9_-]/', '-', (string) ($this->id ?: uniqid('fpi', false)));
        $containerId = 'fpi-tools-' . $suffix;
        $pluginFile = JPATH_PLUGINS . '/ajax/fpiimport/fpiimport.php';
        $serviceFile = JPATH_LIBRARIES . '/fpi_slider_pro/src/Backup/BackupService.php';
        $pluginEnabled = PluginHelper::isEnabled('ajax', 'fpiimport');

        $ready = $moduleId > 0 && is_file($pluginFile) && is_file($serviceFile) && $pluginEnabled;
        $endpoint = rtrim(Uri::base(), '/') . '/index.php?option=com_ajax&plugin=fpiimport&format=json';
        $attributes = [
            'id' => $containerId,
            'class' => 'card card-body bg-light',
            'data-fpi-backup-tools' => '1',
            'data-module-id' => (string) $moduleId,
            'data-endpoint' => $endpoint,
            'data-token-name' => Session::getFormToken(),
        ];
        $htmlAttributes = '';
        foreach ($attributes as $name => $value) {
            $htmlAttributes .= ' ' . $name . '="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"';
        }

        $disabled = $ready ? '' : ' disabled';
        $html = '<div' . $htmlAttributes . '>';
        $html .= '<h5>' . Text::_('MOD_FPI_SLIDER_PRO_TOOLS_TITLE') . '</h5>';
        $html .= '<p>' . Text::_('MOD_FPI_SLIDER_PRO_TOOLS_DESC') . '</p>';
        if (!$ready) {
            $html .= '<div class="alert alert-warning">' . Text::_('MOD_FPI_SLIDER_PRO_AJAX_BOOTSTRAP_MISSING') . '</div>';
        }
        if ($moduleId < 1) {
            $html .= '<div class="alert alert-info">' . Text::_('MOD_FPI_SLIDER_PRO_TOOLS_SAVE_FIRST') . '</div>';
        }
        $html .= '<button type="button" data-fpi-export class="btn btn-success"' . $disabled . '><span class="icon-download" aria-hidden="true"></span> ' . Text::_('MOD_FPI_SLIDER_PRO_EXPORT_BTN') . '</button> ';
        $html .= '<button type="button" data-fpi-import class="btn btn-warning"' . $disabled . '><span class="icon-upload" aria-hidden="true"></span> ' . Text::_('MOD_FPI_SLIDER_PRO_IMPORT_BTN') . '</button>';
        $html .= '<input type="file" data-fpi-file accept=".json,application/json" hidden' . $disabled . '>';
        $html .= '</div>';

        return $html;
    }
}
