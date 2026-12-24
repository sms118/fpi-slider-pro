<?php
declare(strict_types=1);
namespace FpiSliderPro\Site\Visual\Renderers;

defined('_JEXEC') or die;
final class FullscreenGalleryRenderer extends AbstractRenderer
{
    public function render(array $slide, int $index, int $total): string
    {
        $media = $this->media($slide, $index);
        $copy = $this->copy($slide);
        $body = '<figure class="fpi-fullscreen-frame"><div class="fpi-engine-media-wrap">'.$media.'</div><figcaption class="fpi-gallery-caption">'.$copy.'</figcaption></figure>';
        return $this->article($body, $index, $total, 'fpi-fullscreen-item');
    }
}