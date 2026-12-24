<?php
declare(strict_types=1);
namespace FpiSliderPro\Site\Visual\Renderers;

defined('_JEXEC') or die;
final class Coverflow3DRenderer extends AbstractRenderer
{
    public function render(array $slide, int $index, int $total): string
    {
        $media = $this->media($slide, $index);
        $copy = $this->copy($slide);
        $body = '<div class="fpi-coverflow-card"><figure class="fpi-engine-media-wrap fpi-coverflow-artwork">'.$media.'</figure><div class="fpi-coverflow-caption">'.$copy.'</div></div>';
        return $this->article($body, $index, $total, 'fpi-coverflow-item');
    }
}