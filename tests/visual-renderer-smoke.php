<?php
declare(strict_types=1);

namespace Joomla\CMS\Uri {
    final class Uri
    {
        public static function root(bool $pathOnly = false): string
        {
            return '/cms';
        }
    }
}

namespace {
    define('_JEXEC', 1);

    $root = dirname(__DIR__);
    require_once $root . '/lib_fpi_slider_pro/src/Security/UrlValidator.php';
    require_once $root . '/lib_fpi_slider_pro/src/Visual/EngineRegistry.php';
    require_once $root . '/lib_fpi_slider_pro/src/Visual/SkinRegistry.php';
    require_once $root . '/lib_fpi_slider_pro/src/Visual/MotionRegistry.php';
    require_once $root . '/lib_fpi_slider_pro/src/Visual/EngineSchemaRegistry.php';
    require_once $root . '/lib_fpi_slider_pro/src/Visual/VisualConfiguration.php';
    require_once $root . '/mod_fpi_slider_pro/src/Visual/EngineRenderer.php';

    $engines = \FpiSliderPro\Library\Visual\EngineRegistry::all();
    if (count($engines) !== 12) {
        throw new RuntimeException('Expected exactly 12 visual engines.');
    }

    foreach (array_keys($engines) as $engine) {
        foreach (['images/demo.jpg', '/cms/images/demo.jpg'] as $image) {
            $html = \FpiSliderPro\Site\Visual\EngineRenderer::render(
                [[
                    'type' => 'image',
                    'image' => $image,
                    'image_alt' => 'Renderer smoke test',
                    'title' => 'Renderer smoke test',
                    'content' => 'Test content',
                ]],
                $engine,
                'clean_minimal',
                'fade',
                'fpi-smoke-' . $engine
            );

            if ($html === '' || !str_contains($html, 'fpi-engine-' . $engine)) {
                throw new RuntimeException('Renderer produced no expected markup: ' . $engine);
            }
            if (!str_contains($html, 'src="/cms/images/demo.jpg"')) {
                throw new RuntimeException('Incorrect or missing image URL for ' . $engine . ': ' . $image);
            }
            if (str_contains($html, '/cms/cms/')) {
                throw new RuntimeException('Joomla subdirectory was prefixed twice for ' . $engine);
            }
        }
    }

    echo "PASS: all 12 visual renderers emit valid Joomla-root image URLs for relative and already-rooted media paths.\n";
}
