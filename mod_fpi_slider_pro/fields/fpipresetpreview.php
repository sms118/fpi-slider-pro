<?php
defined('_JEXEC') or die;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;

class JFormFieldFpipresetpreview extends FormField
{
    protected $type = 'Fpipresetpreview';
    protected function getInput()
    {
        $app = Factory::getApplication();
        $language = $app->getLanguage();
        $language->load('mod_fpi_slider_pro', JPATH_ADMINISTRATOR, $language->getTag(), true);
        $value = (string)$this->value ?: 'classic';
        $items = [
            'classic'=>['MOD_FPI_SLIDER_PRO_DESIGN_CLASSIC','MOD_FPI_SLIDER_PRO_DESIGN_CLASSIC_DESC'],
            'minimal'=>['MOD_FPI_SLIDER_PRO_DESIGN_MINIMAL','MOD_FPI_SLIDER_PRO_DESIGN_MINIMAL_DESC'],
            'hero'=>['MOD_FPI_SLIDER_PRO_DESIGN_HERO','MOD_FPI_SLIDER_PRO_DESIGN_HERO_DESC'],
            'modern'=>['MOD_FPI_SLIDER_PRO_DESIGN_MODERN','MOD_FPI_SLIDER_PRO_DESIGN_MODERN_DESC'],
            'magazine'=>['MOD_FPI_SLIDER_PRO_DESIGN_MAGAZINE','MOD_FPI_SLIDER_PRO_DESIGN_MAGAZINE_DESC'],
            'neon'=>['MOD_FPI_SLIDER_PRO_DESIGN_NEON','MOD_FPI_SLIDER_PRO_DESIGN_NEON_DESC'],
            'aurora'=>['MOD_FPI_SLIDER_PRO_DESIGN_AURORA','MOD_FPI_SLIDER_PRO_DESIGN_AURORA_DESC'],
            'brutalism'=>['MOD_FPI_SLIDER_PRO_DESIGN_BRUTALISM','MOD_FPI_SLIDER_PRO_DESIGN_BRUTALISM_DESC'],
            'cinematic'=>['MOD_FPI_SLIDER_PRO_DESIGN_CINEMATIC','MOD_FPI_SLIDER_PRO_DESIGN_CINEMATIC_DESC'],
            'split'=>['MOD_FPI_SLIDER_PRO_DESIGN_SPLIT','MOD_FPI_SLIDER_PRO_DESIGN_SPLIT_DESC'],
            'polaroid'=>['MOD_FPI_SLIDER_PRO_DESIGN_POLAROID','MOD_FPI_SLIDER_PRO_DESIGN_POLAROID_DESC'],
            'luxury'=>['MOD_FPI_SLIDER_PRO_DESIGN_LUXURY','MOD_FPI_SLIDER_PRO_DESIGN_LUXURY_DESC'],
            'swiss'=>['MOD_FPI_SLIDER_PRO_DESIGN_SWISS','MOD_FPI_SLIDER_PRO_DESIGN_SWISS_DESC']
        ];
        $id = 'fpi-preset-' . preg_replace('/[^a-z0-9_-]/i','', $this->id);
        $html = '<div class="fpi-admin-presets" id="'.$id.'">';
        $html .= '<input type="hidden" name="'.htmlspecialchars($this->name,ENT_QUOTES,'UTF-8').'" id="'.htmlspecialchars($this->id,ENT_QUOTES,'UTF-8').'" value="'.htmlspecialchars($value,ENT_QUOTES,'UTF-8').'">';
        foreach($items as $key=>$item){
            $active = $key===$value ? ' is-active' : '';
            $html .= '<button type="button" class="fpi-admin-preset'.$active.' fpi-admin-preset--'.$key.'" data-value="'.$key.'">';
            $html .= '<span class="fpi-admin-preset__visual"><i></i><b></b><em></em></span>';
            $html .= '<span class="fpi-admin-preset__name">'.htmlspecialchars(Text::_($item[0]),ENT_QUOTES,'UTF-8').'</span>';
            $html .= '<small>'.htmlspecialchars(Text::_($item[1]),ENT_QUOTES,'UTF-8').'</small></button>';
        }
        $html .= '</div>';
        $html .= '<style>.fpi-admin-presets{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-top:6px}.fpi-admin-preset{position:relative;text-align:start;border:1px solid #dfe3e8;background:#fff;border-radius:12px;padding:8px;cursor:pointer;transition:.2s;box-shadow:0 1px 2px rgba(0,0,0,.04)}.fpi-admin-preset:hover{transform:translateY(-2px);box-shadow:0 8px 22px rgba(0,0,0,.1)}.fpi-admin-preset.is-active{border-color:#4f8cff;box-shadow:0 0 0 2px rgba(79,140,255,.16)}.fpi-admin-preset__visual{height:72px;border-radius:8px;display:block;position:relative;overflow:hidden;background:linear-gradient(135deg,#111827,#64748b)}.fpi-admin-preset__visual:before{content:"";position:absolute;inset:0;background:linear-gradient(90deg,rgba(0,0,0,.7),transparent)}.fpi-admin-preset__visual i{position:absolute;left:12%;top:30%;width:55%;height:7px;background:#fff;border-radius:4px}.fpi-admin-preset__visual b{position:absolute;left:12%;top:46%;width:35%;height:5px;background:rgba(255,255,255,.65);border-radius:4px}.fpi-admin-preset__visual em{position:absolute;left:12%;bottom:14%;width:28px;height:10px;border-radius:7px;background:#4f8cff}.fpi-admin-preset--minimal .fpi-admin-preset__visual{background:#efe9df}.fpi-admin-preset--minimal .fpi-admin-preset__visual:before{background:transparent}.fpi-admin-preset--minimal .fpi-admin-preset__visual i,.fpi-admin-preset--minimal .fpi-admin-preset__visual b{background:#111827}.fpi-admin-preset--minimal .fpi-admin-preset__visual em{background:#111827}.fpi-admin-preset--hero .fpi-admin-preset__visual{background:linear-gradient(120deg,#6b7280,#d1d5db)}.fpi-admin-preset--modern .fpi-admin-preset__visual{background:linear-gradient(90deg,#c8d4ce 0 52%,#f5f1e8 52%)}.fpi-admin-preset--magazine .fpi-admin-preset__visual{background:linear-gradient(90deg,#111 0 48%,#dc2626 48%)}.fpi-admin-preset--neon .fpi-admin-preset__visual{background:linear-gradient(135deg,#05040b,#172554)}.fpi-admin-preset--neon .fpi-admin-preset__visual em{background:#00e5ff;box-shadow:0 0 14px #00e5ff}.fpi-admin-preset--aurora .fpi-admin-preset__visual{background:linear-gradient(135deg,#f6c8d8,#b9d9d1,#d9d2f3)}.fpi-admin-preset--brutalism .fpi-admin-preset__visual{background:#f4f1e8;border:3px solid #111}.fpi-admin-preset--brutalism .fpi-admin-preset__visual i,.fpi-admin-preset--brutalism .fpi-admin-preset__visual b{background:#111}.fpi-admin-preset--brutalism .fpi-admin-preset__visual em{background:#ff3d00}.fpi-admin-preset--cinematic .fpi-admin-preset__visual{background:#050505}.fpi-admin-preset--cinematic .fpi-admin-preset__visual:after{content:"";position:absolute;inset:0 0 78%;background:#000;box-shadow:0 55px #000}.fpi-admin-preset--split .fpi-admin-preset__visual{background:linear-gradient(90deg,#64748b 0 50%,#111827 50%)}.fpi-admin-preset--polaroid .fpi-admin-preset__visual{background:#d1d5db}.fpi-admin-preset--polaroid .fpi-admin-preset__visual:after{content:"";position:absolute;left:25%;top:14%;width:50%;height:60%;background:#fff;box-shadow:0 8px 16px rgba(0,0,0,.18);transform:rotate(-4deg)}.fpi-admin-preset--luxury .fpi-admin-preset__visual{background:linear-gradient(135deg,#8d795d,#d9cba8)}.fpi-admin-preset--luxury .fpi-admin-preset__visual i{background:#d4af37}.fpi-admin-preset--luxury .fpi-admin-preset__visual b{background:rgba(255,255,255,.5)}.fpi-admin-preset--swiss .fpi-admin-preset__visual{background:#f3f4f6}.fpi-admin-preset--swiss .fpi-admin-preset__visual:before{background:linear-gradient(90deg,#ef4444 0 7%,transparent 7%)}.fpi-admin-preset--swiss .fpi-admin-preset__visual i,.fpi-admin-preset--swiss .fpi-admin-preset__visual b{background:#111827}.fpi-admin-preset__name{display:block;font-weight:700;margin-top:8px}.fpi-admin-preset small{display:block;color:#6b7280;margin-top:2px}.fpi-admin-presets{--fpi-admin-accent:#4f8cff}</style>';
        $wa = $app->getDocument()->getWebAssetManager();
        if (!$wa->assetExists('script', 'mod_fpi_slider_pro.admin-fields')) {
            $wa->getRegistry()->addExtensionRegistryFile('mod_fpi_slider_pro');
        }
        $wa->useScript('mod_fpi_slider_pro.admin-fields');
        return $html;
    }
}
