<?php
declare(strict_types=1);
namespace FpiSliderPro\Site\Visual\Renderers;

defined('_JEXEC') or die;
final class VideoShowcaseRenderer extends AbstractRenderer
{
    public function render(array $slide, int $index, int $total): string
    {
        $media = $this->media($slide, $index);
        if (($slide['type'] ?? '') === 'video') {
            // Preserve the controls decision made by AbstractRenderer::media().
            // Appending controls here would override the per-engine show_controls setting.
            $media = str_replace('<video class="fpi-engine-media"', '<video class="fpi-engine-media fpi-showcase-video"', $media);
        }
        $copy = $this->copy($slide);
        $body = '<div class="fpi-video-stage"><div class="fpi-engine-media-wrap fpi-video-frame">'.$media.'</div><div class="fpi-video-overlay">'.$copy.'</div></div>';
        return $this->article($body, $index, $total, 'fpi-video-item');
    }
}