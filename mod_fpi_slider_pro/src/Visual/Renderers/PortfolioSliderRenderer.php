<?php
declare(strict_types=1);
namespace FpiSliderPro\Site\Visual\Renderers;

defined('_JEXEC') or die;
final class PortfolioSliderRenderer extends AbstractRenderer
{
    public function render(array $slide, int $index, int $total): string
    {
        $media = $this->media($slide, $index);
        $copy = $this->copy($slide);
        $category = $this->e((string) ($slide['category'] ?? ''));
        $meta = $category !== '' ? '<span class="fpi-portfolio-category">'.$category.'</span>' : '';
        $body = '<div class="fpi-portfolio-project"><div class="fpi-engine-media-wrap fpi-portfolio-artwork">'.$media.'</div><div class="fpi-portfolio-copy">'.$meta.$copy.'<span class="fpi-portfolio-index">'.sprintf('%02d', $index + 1).'</span></div></div>';
        return $this->article($body, $index, $total, 'fpi-portfolio-item');
    }
}