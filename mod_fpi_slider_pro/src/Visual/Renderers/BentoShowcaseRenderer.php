<?php
declare(strict_types=1);
namespace FpiSliderPro\Site\Visual\Renderers;

defined('_JEXEC') or die;
final class BentoShowcaseRenderer extends AbstractRenderer
{
    public function render(array $slide, int $index, int $total): string
    {
        $media = $this->media($slide, $index);
        $copy = $this->copy($slide);
        $body = '<div class="fpi-engine-media-wrap">'.$media.'</div>'.$copy;
        $extra = $index === 0 ? 'is-featured' : '';
        return $this->article($body, $index, $total, $extra);
    }
}
