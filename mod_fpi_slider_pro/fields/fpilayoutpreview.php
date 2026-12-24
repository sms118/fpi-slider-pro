<?php
defined('_JEXEC') or die;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
class JFormFieldFpilayoutpreview extends FormField
{
 protected $type='Fpilayoutpreview';
 protected function getInput(){
  $app = Factory::getApplication();
  $language = $app->getLanguage();
  $language->load('mod_fpi_slider_pro', JPATH_ADMINISTRATOR, $language->getTag(), true);
  $value=(string)$this->value?:'slider'; $items=[
   'slider'=>['MOD_FPI_SLIDER_PRO_LAYOUT_SLIDER','MOD_FPI_SLIDER_PRO_LAYOUT_SLIDER_DESC'],
   'carousel'=>['MOD_FPI_SLIDER_PRO_LAYOUT_CAROUSEL','MOD_FPI_SLIDER_PRO_LAYOUT_CAROUSEL_DESC'],
   'coverflow'=>['MOD_FPI_SLIDER_PRO_LAYOUT_COVERFLOW','MOD_FPI_SLIDER_PRO_LAYOUT_COVERFLOW_DESC'],
   'vertical'=>['MOD_FPI_SLIDER_PRO_LAYOUT_VERTICAL','MOD_FPI_SLIDER_PRO_LAYOUT_VERTICAL_DESC'],
   'stack'=>['MOD_FPI_SLIDER_PRO_LAYOUT_STACK','MOD_FPI_SLIDER_PRO_LAYOUT_STACK_DESC'],
   'showcase'=>['MOD_FPI_SLIDER_PRO_LAYOUT_SHOWCASE','MOD_FPI_SLIDER_PRO_LAYOUT_SHOWCASE_DESC']
  ];
  $id='fpi-layout-'.preg_replace('/[^a-z0-9_-]/i','',$this->id); $h='<div class="fpi-admin-layouts" id="'.$id.'"><input type="hidden" name="'.htmlspecialchars($this->name,ENT_QUOTES,'UTF-8').'" id="'.htmlspecialchars($this->id,ENT_QUOTES,'UTF-8').'" value="'.htmlspecialchars($value,ENT_QUOTES,'UTF-8').'">';
  foreach($items as $k=>$it){$h.='<button type="button" class="fpi-admin-layout '.($k===$value?'is-active':'').'" data-value="'.$k.'"><span class="fpi-layout-art fpi-layout-art--'.$k.'"><i></i><i></i><i></i></span><b>'.htmlspecialchars(Text::_($it[0]),ENT_QUOTES,'UTF-8').'</b><small>'.htmlspecialchars(Text::_($it[1]),ENT_QUOTES,'UTF-8').'</small></button>';}
  $h.='</div><style>.fpi-admin-layouts{display:grid;grid-template-columns:repeat(6,minmax(110px,1fr));gap:10px}.fpi-admin-layout{border:1px solid #dfe3e8;background:#fff;border-radius:12px;padding:10px;text-align:center;cursor:pointer}.fpi-admin-layout.is-active{border-color:#4f8cff;box-shadow:0 0 0 2px rgba(79,140,255,.15)}.fpi-layout-art{height:58px;display:flex;align-items:center;justify-content:center;gap:5px;background:#eef2f7;border-radius:8px;overflow:hidden}.fpi-layout-art i{display:block;width:26%;height:70%;border-radius:5px;background:#64748b}.fpi-layout-art--slider i:not(:first-child){display:none}.fpi-layout-art--coverflow i:first-child{transform:scale(.8) rotateY(25deg)}.fpi-layout-art--coverflow i:last-child{transform:scale(.8) rotateY(-25deg)}.fpi-layout-art--stack i{position:absolute;width:34%;height:72%;transform-origin:center;box-shadow:0 5px 12px rgba(0,0,0,.16)}.fpi-layout-art--stack{position:relative}.fpi-layout-art--stack i:first-child{transform:translateX(-10px) rotate(-4deg) scale(.84)}.fpi-layout-art--stack i:nth-child(2){transform:translateX(0) rotate(0deg) scale(1);z-index:2}.fpi-layout-art--stack i:last-child{transform:translateX(10px) rotate(4deg) scale(.84)}.fpi-layout-art--vertical{flex-direction:column}.fpi-layout-art--showcase i:first-child{transform:translateX(-24px) scale(.72);opacity:.45}.fpi-layout-art--showcase i:nth-child(2){transform:scale(1);z-index:2}.fpi-layout-art--showcase i:last-child{transform:translateX(24px) scale(.72);opacity:.45}.fpi-layout-art--vertical i{width:70%;height:22%}.fpi-admin-layout b,.fpi-admin-layout small{display:block}.fpi-admin-layout small{color:#6b7280;margin-top:3px}</style>';
  $wa = $app->getDocument()->getWebAssetManager();
  if (!$wa->assetExists('script', 'mod_fpi_slider_pro.admin-fields')) {
   $wa->getRegistry()->addExtensionRegistryFile('mod_fpi_slider_pro');
  }
  $wa->useScript('mod_fpi_slider_pro.admin-fields');
  return $h;
 }
}
