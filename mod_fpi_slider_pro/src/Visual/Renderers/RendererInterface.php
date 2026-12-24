<?php
declare(strict_types=1);
namespace FpiSliderPro\Site\Visual\Renderers;

defined('_JEXEC') or die;
interface RendererInterface { public function render(array $slide, int $index, int $total): string; }
