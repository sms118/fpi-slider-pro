<?php
declare(strict_types=1);
namespace FpiSliderPro\Site\Visual\Renderers;

defined('_JEXEC') or die;
final class HorizontalCardsRenderer extends AbstractRenderer
{
    public function render(array $slide, int $index, int $total): string
    {
        $media = $this->media($slide, $index);
        $copy = $this->copy($slide);
        $body = '<div class="fpi-horizontal-card"><div class="fpi-engine-media-wrap fpi-horizontal-card-media">'.$media.'</div><div class="fpi-horizontal-card-content">'.$copy.'</div></div>';
        return $this->article($body, $index, $total, 'fpi-horizontal-card-item');
    }
}