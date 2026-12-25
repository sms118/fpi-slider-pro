<?php
/**
 * @package     Joomla.Site
 * @subpackage  mod_fpi_slider_pro
 * @copyright   (C) 2026 Fasle Paeiz Iranian
 * @license     GNU General Public License version 2 or later
 */
defined('_JEXEC') or die;

use Joomla\CMS\Form\FormField;

class JFormFieldFpilayereditor extends FormField
{
    protected $type = 'Fpilayereditor';

    protected function getInput()
    {
        static $assetsAdded = false;
        $app = \Joomla\CMS\Factory::getApplication();
        $language = $app->getLanguage();
        $language->load('mod_fpi_slider_pro', JPATH_ADMINISTRATOR, $language->getTag(), true);
        $id = 'fpi-layer-editor-' . preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $this->id);
        $modelFile = JPATH_LIBRARIES . '/fpi_slider_pro/src/Responsive/LayerModel.php';
        if (is_file($modelFile)) { require_once $modelFile; }
        $responsiveSchema = class_exists(\FpiSliderPro\Library\Responsive\LayerModel::class)
            ? json_encode(\FpiSliderPro\Library\Responsive\LayerModel::clientSchema(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : '{}';
        $html = '<div id="' . htmlspecialchars($id, ENT_QUOTES, 'UTF-8') . '" class="fpi-layer-editor" data-fpi-layer-editor data-responsive-schema="' . htmlspecialchars((string) $responsiveSchema, ENT_QUOTES, 'UTF-8') . '" data-select-label="' . htmlspecialchars(\Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_LAYER_EDITOR_SELECT'), ENT_QUOTES, 'UTF-8') . '" data-resize-label="' . htmlspecialchars(\Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_LAYER_EDITOR_RESIZE'), ENT_QUOTES, 'UTF-8') . '" data-empty-label="' . htmlspecialchars(\Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_LAYER_EDITOR_EMPTY'), ENT_QUOTES, 'UTF-8') . '" data-text-color-select="' . htmlspecialchars(\Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_LAYER_EDITOR_TEXT_COLOR_SELECT'), ENT_QUOTES, 'UTF-8') . '" data-text-color-applied="' . htmlspecialchars(\Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_LAYER_EDITOR_TEXT_COLOR_APPLIED'), ENT_QUOTES, 'UTF-8') . '" data-text-color-empty="' . htmlspecialchars(\Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_LAYER_EDITOR_TEXT_COLOR_EMPTY'), ENT_QUOTES, 'UTF-8') . '" data-text-color-unavailable="' . htmlspecialchars(\Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_LAYER_EDITOR_TEXT_COLOR_UNAVAILABLE'), ENT_QUOTES, 'UTF-8') . '" data-site-root="' . htmlspecialchars(\Joomla\CMS\Uri\Uri::root(), ENT_QUOTES, 'UTF-8') . '" data-language="' . htmlspecialchars($app->getLanguage()->getTag(), ENT_QUOTES, 'UTF-8') . '">';
        $html .= '<div class="fpi-layer-editor__heading">' . htmlspecialchars(\Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_LAYER_EDITOR_TITLE'), ENT_QUOTES, 'UTF-8') . '</div>';
        $html .= '<div class="fpi-layer-editor__devices" role="group" aria-label="' . htmlspecialchars(\Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_LAYER_EDITOR_DEVICE'), ENT_QUOTES, 'UTF-8') . '">';
        foreach (['desktop' => 'MOD_FPI_SLIDER_PRO_LAYER_EDITOR_DESKTOP', 'tablet' => 'MOD_FPI_SLIDER_PRO_LAYER_EDITOR_TABLET', 'mobile' => 'MOD_FPI_SLIDER_PRO_LAYER_EDITOR_MOBILE'] as $device => $label) {
            $html .= '<button type="button" class="btn btn-sm btn-outline-secondary" data-device="' . $device . '" aria-pressed="' . ($device === 'desktop' ? 'true' : 'false') . '">' . htmlspecialchars(\Joomla\CMS\Language\Text::_($label), ENT_QUOTES, 'UTF-8') . '</button>';
        }
        $html .= '</div><div class="fpi-layer-editor__layer-list" data-layer-list role="group" aria-label="' . htmlspecialchars(\Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_LAYER_EDITOR_LIST'), ENT_QUOTES, 'UTF-8') . '"></div>'; 
        $html .= '<div class="fpi-layer-editor__text-tools" data-text-tools><label for="' . htmlspecialchars($id . '-text-color', ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars(\Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_LAYER_EDITOR_TEXT_COLOR_LABEL'), ENT_QUOTES, 'UTF-8') . '<input id="' . htmlspecialchars($id . '-text-color', ENT_QUOTES, 'UTF-8') . '" type="color" value="#eab308" data-text-color></label><button type="button" class="btn btn-sm btn-primary" data-apply-text-color>' . htmlspecialchars(\Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_LAYER_EDITOR_TEXT_COLOR_APPLY'), ENT_QUOTES, 'UTF-8') . '</button><button type="button" class="fpi-layer-editor__swatch" style="--fpi-swatch:#ef4444" data-quick-text-color="#ef4444" aria-label="' . htmlspecialchars(\Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_LAYER_EDITOR_TEXT_COLOR_RED'), ENT_QUOTES, 'UTF-8') . '"></button><button type="button" class="fpi-layer-editor__swatch" style="--fpi-swatch:#eab308" data-quick-text-color="#eab308" aria-label="' . htmlspecialchars(\Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_LAYER_EDITOR_TEXT_COLOR_YELLOW'), ENT_QUOTES, 'UTF-8') . '"></button><button type="button" class="fpi-layer-editor__swatch" style="--fpi-swatch:#22c55e" data-quick-text-color="#22c55e" aria-label="' . htmlspecialchars(\Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_LAYER_EDITOR_TEXT_COLOR_GREEN'), ENT_QUOTES, 'UTF-8') . '"></button><button type="button" class="fpi-layer-editor__swatch" style="--fpi-swatch:#3b82f6" data-quick-text-color="#3b82f6" aria-label="' . htmlspecialchars(\Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_LAYER_EDITOR_TEXT_COLOR_BLUE'), ENT_QUOTES, 'UTF-8') . '"></button><span class="fpi-layer-editor__text-status" data-text-color-status aria-live="polite"></span></div>';
        $html .= '<div class="fpi-layer-editor__actions"><button type="button" class="btn btn-sm btn-primary" data-layer-action="add">' . htmlspecialchars(\Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_LAYER_EDITOR_ADD'), ENT_QUOTES, 'UTF-8') . '</button><button type="button" class="btn btn-sm btn-outline-primary" data-layer-action="duplicate">' . htmlspecialchars(\Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_LAYER_EDITOR_DUPLICATE'), ENT_QUOTES, 'UTF-8') . '</button><button type="button" class="btn btn-sm btn-outline-danger" data-layer-action="remove">' . htmlspecialchars(\Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_LAYER_EDITOR_REMOVE'), ENT_QUOTES, 'UTF-8') . '</button><button type="button" class="btn btn-sm btn-outline-secondary" data-layer-order="up">' . htmlspecialchars(\Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_LAYER_EDITOR_MOVE_UP'), ENT_QUOTES, 'UTF-8') . '</button><button type="button" class="btn btn-sm btn-outline-secondary" data-layer-order="down">' . htmlspecialchars(\Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_LAYER_EDITOR_MOVE_DOWN'), ENT_QUOTES, 'UTF-8') . '</button><button type="button" class="btn btn-sm btn-outline-secondary" data-layer-order="top">' . htmlspecialchars(\Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_LAYER_EDITOR_MOVE_TOP'), ENT_QUOTES, 'UTF-8') . '</button><button type="button" class="btn btn-sm btn-outline-secondary" data-layer-order="bottom">' . htmlspecialchars(\Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_LAYER_EDITOR_MOVE_BOTTOM'), ENT_QUOTES, 'UTF-8') . '</button><span class="fpi-layer-editor__action-status" data-layer-action-status aria-live="polite"></span></div>';
        $html .= '<div class="fpi-layer-editor__stage" data-device="desktop" tabindex="0" role="group" aria-label="' . htmlspecialchars(\Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_LAYER_EDITOR_ARIA'), ENT_QUOTES, 'UTF-8') . '"><div class="fpi-layer-editor__background" data-preview-background></div><div class="fpi-layer-editor__shade-preview" data-preview-shade aria-hidden="true"></div><div class="fpi-layer-editor__layers" data-preview-layers></div></div>';
        $html .= '<div class="fpi-layer-editor__help">' . htmlspecialchars(\Joomla\CMS\Language\Text::_('MOD_FPI_SLIDER_PRO_LAYER_EDITOR_HELP'), ENT_QUOTES, 'UTF-8') . '</div></div>';

        if (!$assetsAdded) {
            $assetsAdded = true;
            $wa = $app->getDocument()->getWebAssetManager();
            $mediaBase = rtrim(\Joomla\CMS\Uri\Uri::root(true), '/') . '/media/mod_fpi_slider_pro';
            // The field renders in the administrator module form. Register both
            // assets directly so an already-registered script cannot suppress
            // the editor stylesheet when the extension registry is incomplete.
            $wa->registerAndUseStyle(
                'mod_fpi_slider_pro.direct-layer-editor-style',
                $mediaBase . '/css/fpi-layer-editor.css?v=13.1.5'
            );
            $wa->registerAndUseScript(
                'mod_fpi_slider_pro.direct-layer-editor-script',
                $mediaBase . '/js/fpi-layer-editor.js?v=13.1.5',
                [],
                ['defer' => true]
            );
        }

        return $html;
    }
}
