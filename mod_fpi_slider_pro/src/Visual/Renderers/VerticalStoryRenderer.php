<?php
declare(strict_types=1);
namespace FpiSliderPro\Site\Visual\Renderers;

defined('_JEXEC') or die;
final class VerticalStoryRenderer extends AbstractRenderer
{
    public function render(array $slide, int $index, int $total): string
    {
        $media = $this->media($slide, $index);
        $copy = $this->copy($slide);
        $number = sprintf('%02d', $index + 1);
        $body = '<div class="fpi-story-rail"><span class="fpi-story-number" aria-hidden="true">'.$number.'</span><span class="fpi-story-line" aria-hidden="true"></span></div><figure class="fpi-engine-media-wrap fpi-story-artwork">'.$media.'</figure><div class="fpi-story-content">'.$copy.'</div>';
        return $this->article($body, $index, $total, 'fpi-story-item');
    }
}