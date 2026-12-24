<?php
declare(strict_types=1);
namespace FpiSliderPro\Site\Visual\Renderers;
final class LuxuryMinimalRenderer extends AbstractRenderer
{
    public function render(array $slide, int $index, int $total): string
    {
        $media = $this->media($slide, $index);
        $copy = $this->copy($slide);
        $body = '<div class="fpi-engine-media-wrap">'.$media.'</div><div class="fpi-luxury-copy">'.$copy.'</div>';
        $extra = '' ;
        return $this->article($body, $index, $total, $extra);
    }
}
