<?php
declare(strict_types=1);
namespace FpiSliderPro\Site\Visual\Renderers;

defined('_JEXEC') or die;
final class EditorialSplitRenderer extends AbstractRenderer
{
    public function render(array $slide, int $index, int $total): string
    {
        $media = $this->media($slide, $index);
        $copy = $this->copy($slide);
        $body = '<div class="fpi-editorial-layout"><div class="fpi-engine-media-wrap fpi-editorial-artwork">'.$media.'</div><div class="fpi-editorial-copy">'.$copy.'</div></div>';
        return $this->article($body, $index, $total, 'fpi-editorial-item');
    }
}