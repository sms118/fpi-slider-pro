<?php
defined('_JEXEC') or die;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;

class JFormFieldFpienginepreview extends FormField
{
    protected $type = 'Fpienginepreview';
    protected function getInput()
    {
        $wa = \Joomla\CMS\Factory::getApplication()->getDocument()->getWebAssetManager();
        $mediaBase = rtrim(\Joomla\CMS\Uri\Uri::root(true), '/') . '/media/mod_fpi_slider_pro';
        $wa->registerAndUseScript(
            'mod_fpi_slider_pro.admin-fields',
            $mediaBase . '/js/fpi-admin-fields.js?v=13.1.8',
            [],
            ['defer' => true]
        );

        $items = [
            'cinematic_hero'=>['Cinematic Hero','تصویر تمام‌عرض و تیتر سینمایی','hero'],
            'editorial_split'=>['Editorial Split','تقسیم تصویر و محتوای تحریریه‌ای','split'],
            'product_showcase'=>['Product Showcase','نمایش کارت‌محور محصولات','products'],
            'coverflow_3d'=>['3D Coverflow','چیدمان سه‌بعدی و عمق‌دار','cover'],
            'bento_showcase'=>['Bento Showcase','شبکه نامتقارن چنداسلایدی','bento'],
            'luxury_minimal'=>['Luxury Minimal','ترکیب خلوت و لوکس','luxury'],
            'horizontal_cards'=>['Horizontal Cards','ردیف کارت‌های افقی','cards'],
            'vertical_story'=>['Vertical Story','روایت عمودی مرحله‌ای','story'],
            'thumbnail_gallery'=>['Thumbnail Gallery','گالری تصویر با محتوای جانبی','thumb'],
            'fullscreen_gallery'=>['Fullscreen Gallery','گالری تمام‌صفحه','full'],
            'video_showcase'=>['Video Showcase','نمایش ویدئو با لایه متن','video'],
            'portfolio_slider'=>['Portfolio Slider','اسلایدر نمونه‌کارها','portfolio'],
        ];
        $value = (string) ($this->value ?: 'cinematic_hero');
        $id = 'fpi-engines-' . preg_replace('/[^a-z0-9_-]/i', '', $this->id);
        $html = '<div class="fpi-visual-picker fpi-engine-picker" id="'.htmlspecialchars($id, ENT_QUOTES, 'UTF-8').'">';
        $html .= '<input type="hidden" data-fpi-field-marker="1" value="'.htmlspecialchars($value, ENT_QUOTES, 'UTF-8').'">';
        foreach ($items as $key=>$item) {
            $active = $key === $value ? ' is-active' : '';
            $radioId = $id . '-' . $key;
            $html .= '<label class="fpi-visual-choice'.$active.'" for="'.htmlspecialchars($radioId, ENT_QUOTES, 'UTF-8').'">';
            $html .= '<input class="fpi-visual-choice__input" type="radio" name="'.htmlspecialchars($this->name, ENT_QUOTES, 'UTF-8').'" id="'.htmlspecialchars($radioId, ENT_QUOTES, 'UTF-8').'" value="'.htmlspecialchars($key, ENT_QUOTES, 'UTF-8').'"'.($key === $value ? ' checked' : '').'>';
            $html .= '<span class="fpi-engine-art art-'.$item[2].'"><i></i><i></i><i></i><b></b></span>';
            $html .= '<strong>'.$item[0].'</strong><small>'.$item[1].'</small></label>';
        }
        return $html . self::styles() . '</div>';
    }
    private static function styles(): string
    {
        return '<style>
        .fpi-visual-picker{display:grid;grid-template-columns:repeat(auto-fit,minmax(165px,1fr));gap:13px;margin:8px 0 18px;direction:inherit}
        .fpi-visual-choice{display:block;min-width:0;text-align:start;padding:9px;border:1px solid #dce2eb;border-radius:13px;background:var(--body-bg,#fff);color:var(--body-color,#253047);cursor:pointer;transition:transform .18s,border-color .18s,box-shadow .18s}
        .fpi-visual-choice:hover{transform:translateY(-3px);border-color:#8299c2;box-shadow:0 8px 22px #172b4d18}
        .fpi-visual-choice__input{position:absolute;width:1px;height:1px;opacity:0;pointer-events:none}.fpi-visual-choice:has(.fpi-visual-choice__input:checked){border:2px solid #536fce;padding:8px;box-shadow:0 0 0 3px #536fce20}.fpi-visual-choice:focus-within{outline:2px solid var(--focus,#536fce);outline-offset:2px}
        .fpi-visual-choice strong,.fpi-visual-choice small{display:block}.fpi-visual-choice strong{font-size:13px;margin:9px 2px 3px}.fpi-visual-choice small{font-size:11px;color:var(--body-color-muted,#778196);line-height:1.6;min-height:34px}
        .fpi-engine-art{height:86px;display:block;position:relative;overflow:hidden;border-radius:8px;background:linear-gradient(130deg,#17243d,#526b91)}
        .fpi-engine-art i,.fpi-engine-art b{position:absolute;display:block;border-radius:5px;background:#fff;box-shadow:0 3px 9px #0003}
        .fpi-engine-art i{width:25%;height:56%;left:9%;top:22%;background:linear-gradient(145deg,#9eb4d1,#e4eaf2)}
        .fpi-engine-art i:nth-child(2){left:38%;background:linear-gradient(145deg,#d9b98b,#f3e6cf)}.fpi-engine-art i:nth-child(3){left:67%;background:linear-gradient(145deg,#799b91,#d5e4d9)}
        .fpi-engine-art b{left:9%;top:13%;width:35%;height:7px;background:#fff;box-shadow:0 13px 0 #ffffffa6,0 26px 0 #ffffff70}
        .art-hero{background:linear-gradient(110deg,#111827,#687b94)}.art-hero i{display:none}.art-hero b{top:auto;bottom:18%;width:55%;height:9px}
        .art-split{background:linear-gradient(90deg,#e9e4da 0 50%,#40536e 50%)}.art-split i{left:59%;width:30%;height:72%;top:14%}.art-split i:nth-child(2),.art-split i:nth-child(3){display:none}.art-split b{background:#26364b;left:8%;top:28%;width:34%}
        .art-products{background:#e9edf3}.art-products i{height:65%;top:15%;width:24%;background:linear-gradient(145deg,#8da4c1,#fff)}.art-products b{display:none}
        .art-cover{background:radial-gradient(ellipse,#607da5,#17243d)}.art-cover i{width:38%;height:72%;top:14%;left:31%;z-index:2}.art-cover i:first-child{left:8%;transform:perspective(90px) rotateY(28deg) scale(.8)}.art-cover i:nth-child(3){left:59%;transform:perspective(90px) rotateY(-28deg) scale(.8)}.art-cover b{display:none}
        .art-bento{background:#e7eaf0}.art-bento i{background:linear-gradient(135deg,#304967,#9bb3cb)}.art-bento i:first-child{left:5%;top:8%;width:53%;height:84%}.art-bento i:nth-child(2){left:63%;top:8%;width:31%;height:37%}.art-bento i:nth-child(3){left:63%;top:55%;width:31%;height:37%}.art-bento b{display:none}
        .art-luxury{background:#171717}.art-luxury i{left:55%;width:34%;height:72%;top:14%;background:linear-gradient(135deg,#9d8256,#ead8ae)}.art-luxury i:nth-child(2),.art-luxury i:nth-child(3){display:none}.art-luxury b{background:#c9a96e;top:28%;width:34%}
        .art-cards{background:#e9edf3}.art-cards i{width:25%;height:74%;top:13%;background:linear-gradient(145deg,#506d8d,#cbd6e4)}.art-cards b{display:none}
        .art-story{background:#202a3d}.art-story i{width:24%;height:68%;top:16%;left:67%}.art-story i:nth-child(2),.art-story i:nth-child(3){display:none}.art-story b{left:10%;top:35%;width:43%;height:8px}
        .art-thumb{background:#e7ebf1}.art-thumb i:first-child{width:60%;height:72%;left:5%;top:14%}.art-thumb i:nth-child(2),.art-thumb i:nth-child(3){width:16%;height:20%;left:75%;top:14%}.art-thumb i:nth-child(3){top:42%}.art-thumb b{left:75%;top:73%;width:16%;height:6px}
        .art-full{background:#080b12}.art-full i{left:15%;top:7%;width:70%;height:86%;background:linear-gradient(135deg,#30445e,#9caec0)}.art-full i:nth-child(2),.art-full i:nth-child(3){display:none}.art-full b{left:22%;top:auto;bottom:17%;width:45%}
        .art-video{background:linear-gradient(135deg,#101827,#384e6c)}.art-video i{left:0;top:0;width:100%;height:100%;opacity:.5}.art-video i:nth-child(2),.art-video i:nth-child(3){display:none}.art-video b{left:12%;top:72%;width:55%;height:7px}
        .art-portfolio{background:#e9e9e7}.art-portfolio i{width:24%;height:76%;top:12%;background:linear-gradient(135deg,#9e8a72,#e4d5c1)}.art-portfolio b{display:none}
        @media(max-width:700px){.fpi-visual-picker{grid-template-columns:repeat(2,minmax(0,1fr))}}
        </style>';
    }
}
