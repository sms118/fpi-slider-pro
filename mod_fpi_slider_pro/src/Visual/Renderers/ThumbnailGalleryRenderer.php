<?php
declare(strict_types=1);
namespace FpiSliderPro\Site\Visual\Renderers;

defined('_JEXEC') or die;
final class ThumbnailGalleryRenderer extends AbstractRenderer
{
    public function render(array $slide, int $index, int $total): string
    {
        $media = $this->media($slide, $index);
        $copy = $this->copy($slide);
        $body = '<div class="fpi-thumbnail-stage"><figure class="fpi-engine-media-wrap fpi-thumbnail-artwork">'.$media.'</figure><div class="fpi-thumbnail-caption">'.$copy.'</div></div>';
        return $this->article($body, $index, $total, 'fpi-thumbnail-item');
    }
}