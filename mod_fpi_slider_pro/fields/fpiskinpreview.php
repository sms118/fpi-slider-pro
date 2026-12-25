<?php
defined('_JEXEC') or die;
use Joomla\CMS\Form\FormField;
class JFormFieldFpiskinpreview extends FormField
{
    protected $type = 'Fpiskinpreview';
    protected function getInput()
    {
        $wa = \Joomla\CMS\Factory::getApplication()->getDocument()->getWebAssetManager();
        $mediaBase = rtrim(\Joomla\CMS\Uri\Uri::root(true), '/') . '/media/mod_fpi_slider_pro';
        $wa->registerAndUseScript(
            'mod_fpi_slider_pro.admin-fields',
            $mediaBase . '/js/fpi-admin-fields.js?v=13.1.5',
            [],
            ['defer' => true]
        );

        $items = [
            'dark_luxury'=>['Dark Luxury','مشکی گرم، طلایی شامپاینی و تایپوگرافی لوکس','#11100e','#c9a96e','#f8f1e5'],
            'clean_minimal'=>['Clean Minimal','سطوح روشن، آبی دقیق و طراحی مینیمال','#ffffff','#2563eb','#171b24'],
            'glass_modern'=>['Glass Modern','لایه‌های شفاف، محوشدگی و بنفش نورانی','rgba(20,25,40,.58)','#9b8cff','#ffffff'],
            'bold_editorial'=>['Bold Editorial','کاغذ گرم، تیترهای درشت و قرمز جسور','#f2efe8','#e34b32','#171512'],
            'corporate_premium'=>['Corporate Premium','سرمه‌ای عمیق و آبی سازمانی','#101d35','#68a5ff','#f7f9fc'],
            'neon_creative'=>['Neon Creative','زمینه شبانه و بنفش نئونی درخشان','#090b18','#b65cff','#f6f3ff'],
        ];
        $value = (string) ($this->value ?: 'dark_luxury');
        $id = 'fpi-skins-' . preg_replace('/[^a-z0-9_-]/i', '', $this->id);
        $html = '<div class="fpi-visual-picker fpi-skin-picker" id="'.htmlspecialchars($id, ENT_QUOTES, 'UTF-8').'">';
        $html .= '<input type="hidden" name="'.htmlspecialchars($this->name, ENT_QUOTES, 'UTF-8').'" id="'.htmlspecialchars($this->id, ENT_QUOTES, 'UTF-8').'" value="'.htmlspecialchars($value, ENT_QUOTES, 'UTF-8').'">';
        foreach ($items as $key=>$item) {
            $active = $key === $value ? ' is-active' : '';
            $html .= '<button type="button" class="fpi-visual-choice'.$active.'" data-value="'.$key.'" aria-pressed="'.($key === $value ? 'true' : 'false').'">';
            $html .= '<span class="fpi-skin-art" style="--skin-bg:'.$item[2].';--skin-accent:'.$item[3].';--skin-text:'.$item[4].'"><i></i><b></b><em></em></span>';
            $html .= '<strong>'.$item[0].'</strong><small>'.$item[1].'</small></button>';
        }
        return $html . '<style>.fpi-skin-art{height:86px;display:block;position:relative;overflow:hidden;border-radius:8px;background:var(--skin-bg);border:1px solid #8993a333}.fpi-skin-art i{position:absolute;left:9%;top:20%;width:55%;height:9px;background:var(--skin-text);border-radius:4px;box-shadow:0 15px 0 color-mix(in srgb,var(--skin-text) 55%,transparent)}.fpi-skin-art b{position:absolute;left:9%;bottom:15%;width:26%;height:13px;border-radius:7px;background:var(--skin-accent)}.fpi-skin-art em{position:absolute;right:9%;top:12%;width:25%;height:76%;border-radius:7px;background:color-mix(in srgb,var(--skin-accent) 25%,var(--skin-bg));border:1px solid color-mix(in srgb,var(--skin-accent) 65%,transparent)}</style></div>';
    }
}
