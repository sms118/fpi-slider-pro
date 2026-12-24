<?php
declare(strict_types=1);
namespace FpiSliderPro\Site\Visual\Renderers;

defined('_JEXEC') or die;
final class LuxuryMinimalRenderer extends AbstractRenderer
{
    public function render(array $slide, int $index, int $total): string
    {
        $media = $this->media($slide, $index);
        $copy = $this->copy($slide);
        $body = '<div class="fpi-luxury-composition"><figure class="fpi-engine-media-wrap fpi-luxury-frame">'.$media.'</figure><div class="fpi-luxury-copy"><span class="fpi-luxury-rule" aria-hidden="true"></span>'.$copy.'</div></div>';
        return $this->article($body, $index, $total, 'fpi-luxury-item');
    }
}