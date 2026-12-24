<?php
declare(strict_types=1);
namespace FpiSliderPro\Site\Visual\Renderers;
final class VerticalStoryRenderer extends AbstractRenderer
{
    public function render(array $slide, int $index, int $total): string
    {
        $media = $this->media($slide, $index);
        $copy = $this->copy($slide);
        $body = '<div class="fpi-story-number">'.sprintf('%02d',$index+1).'</div><div class="fpi-engine-media-wrap">'.$media.'</div>'.$copy;
        $extra = '' ;
        return $this->article($body, $index, $total, $extra);
    }
}
