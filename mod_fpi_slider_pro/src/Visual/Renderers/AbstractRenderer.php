<?php
declare(strict_types=1);
namespace FpiSliderPro\Site\Visual\Renderers;
abstract class AbstractRenderer implements RendererInterface
{
    protected function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
    protected function url(string $url): string {
        $url=trim($url); if($url==='' || preg_match('/[\x00-\x20]/',$url) || preg_match('/^(javascript|data|vbscript):/i',$url)) return '';
        if(str_starts_with($url,'/') || str_starts_with($url,'#') || str_starts_with($url,'./') || str_starts_with($url,'../')) return $url;
        return filter_var($url,FILTER_VALIDATE_URL) && in_array(strtolower((string)parse_url($url,PHP_URL_SCHEME)),['http','https'],true) ? $url : '';
    }
    protected function media(array $s,int $index): string {
        $video=$this->url((string)($s['video']??'')); $image=$this->url((string)($s['image']??'')); $poster=$this->url((string)($s['video_poster']??$image));
        if(($s['type']??'')==='video' && $video!=='') return '<video class="fpi-engine-media" playsinline preload="metadata" poster="'.$this->e($poster).'" muted><source src="'.$this->e($video).'"></video>';
        return $image!=='' ? '<img class="fpi-engine-media" src="'.$this->e($image).'" alt="'.$this->e((string)($s['image_alt']??$s['title']??'')).'" loading="'.($index===0?'eager':'lazy').'">' : '';
    }
    protected function copy(array $s): string {
        $title=$this->e((string)($s['title']??'')); $content=strip_tags((string)($s['content']??''),'<p><br><strong><b><em><i><ul><ol><li><span>');
        $html='<div class="fpi-engine-copy">'; if($title!=='') $html.='<h2>'.$title.'</h2>'; if($content!=='') $html.='<div class="fpi-engine-description">'.$content.'</div>';
        $link=$this->url((string)($s['link']??'')); $button=$this->e((string)($s['button_text']??''));
        if($link!=='' && $button!=='') { $blank=($s['link_target']??'_self')==='_blank'; $html.='<a class="fpi-engine-button" href="'.$this->e($link).'" target="'.($blank?'_blank':'_self').'"'.($blank?' rel="noopener noreferrer"':'').'>'.$button.'</a>'; }
        return $html.'</div>';
    }
    protected function article(string $body,int $index,int $total,string $extra=''): string {
        return '<article class="fpi-engine-slide'.($index===0?' is-active':'').($extra!==''?' '.$extra:'').'" data-fpi-slide="'.$index.'" aria-label="'.($index+1).' of '.$total.'" aria-hidden="'.($index===0?'false':'true').'">'.$body.'</article>';
    }
}
