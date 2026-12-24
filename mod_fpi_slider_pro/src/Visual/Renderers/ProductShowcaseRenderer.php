<?php
declare(strict_types=1);
namespace FpiSliderPro\Site\Visual\Renderers;

defined('_JEXEC') or die;
final class ProductShowcaseRenderer extends AbstractRenderer
{
    public function render(array $slide, int $index, int $total): string
    {
        $media = $this->media($slide, $index);
        $copy = $this->copy($slide);
        $body = '<div class="fpi-product-card"><div class="fpi-engine-media-wrap fpi-product-card-media">'.$media.'</div><div class="fpi-product-meta"><span class="fpi-product-index">'.sprintf('%02d', $index + 1).'</span>'.$copy.'</div></div>';
        return $this->article($body, $index, $total, 'fpi-product-item');
    }
}