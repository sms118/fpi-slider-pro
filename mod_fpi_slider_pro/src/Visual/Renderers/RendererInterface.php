<?php
declare(strict_types=1);
namespace FpiSliderPro\Site\Visual\Renderers;
interface RendererInterface { public function render(array $slide, int $index, int $total): string; }
