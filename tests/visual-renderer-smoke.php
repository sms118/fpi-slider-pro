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
    require_once $root . '/mod_fpi_slider_pro/src/Legacy/FpiSliderProHelper.php';

    $mediaHelper = new \FpiSliderProHelper(new \stdClass());
    foreach ([
        'images/demo.jpg' => '/cms/images/demo.jpg',
        '/cms/images/demo.jpg' => '/cms/images/demo.jpg',
        '/cms/images/demo.jpg?width=800' => '/cms/images/demo.jpg?width=800',
    ] as $input => $expected) {
        $resolved = $mediaHelper->getMediaUrl($input);
        if ($resolved !== $expected) {
            throw new RuntimeException('Shared helper media URL mismatch: ' . $input . ' => ' . $resolved);
        }
    }

    $engines = \FpiSliderPro\Library\Visual\EngineRegistry::all();
    $skins = \FpiSliderPro\Library\Visual\SkinRegistry::all();
    if (count($engines) !== 12) {
        throw new RuntimeException('Expected exactly 12 visual engines.');
    }
    if (count($skins) !== 6) {
        throw new RuntimeException('Expected exactly 6 visual skins.');
    }

    $visualCssPath = $root . '/mod_fpi_slider_pro/media/css/fpi-visual-engines.css';
    $visualCss = is_file($visualCssPath) ? (string) file_get_contents($visualCssPath) : '';
    if ($visualCss === '') {
        throw new RuntimeException('Visual engine stylesheet is missing or empty.');
    }
    $skinSignatures = [];
    foreach (array_keys($skins) as $skin) {
        $selector = '.fpi-skin-' . $skin . '{';
        $offset = strpos($visualCss, $selector);
        if ($offset === false) {
            throw new RuntimeException('Missing CSS skin definition: ' . $skin);
        }
        $end = strpos($visualCss, '}', $offset);
        if ($end === false) {
            throw new RuntimeException('Unclosed CSS skin definition: ' . $skin);
        }
        $skinSignatures[] = substr($visualCss, $offset, $end - $offset + 1);
    }
    if (count(array_unique($skinSignatures)) !== 6) {
        throw new RuntimeException('Visual skin CSS definitions are not six distinct token sets.');
    }

    foreach (array_keys($engines) as $engine) {
        if (!str_contains($visualCss, '.fpi-engine-' . $engine)) {
            throw new RuntimeException('Missing engine-specific CSS rules: ' . $engine);
        }
    }

    foreach ([
        '.fpi-engine-cinematic_hero .fpi-engine-slide.is-active',
        '.fpi-engine-fullscreen_gallery .fpi-engine-slide.is-active',
        '.fpi-engine-video_showcase .fpi-engine-slide.is-active',
    ] as $selector) {
        if (!str_contains($visualCss, $selector)) {
            throw new RuntimeException('Missing overlay active-slide selector: ' . $selector);
        }
    }
    if (!preg_match('/\\.fpi-engine-video_showcase \\.fpi-engine-slide\\.is-active\\s*\\{[^}]*width:100%;height:100%;min-height:inherit/s', $visualCss)) {
        throw new RuntimeException('Overlay active slides are not configured to fill their track.');
    }
    if (!str_contains($visualCss, '.fpi-visual-engine .fpi-engine-media-wrap>.fpi-engine-media{display:block;width:100%!important;height:100%!important;max-width:none!important')) {
        throw new RuntimeException('Media elements are not configured to fill their frame.');
    }

    if (substr_count($visualCss, '.fpi-visual-engine .fpi-engine-slide{position:relative}') !== 0) {
        throw new RuntimeException('A global visual-engine rule overrides the base absolute slide stacking.');
    }
    if (!str_contains($visualCss, '.fpi-engine-slide{position:absolute;inset:0;')) {
        throw new RuntimeException('Base visual-engine slides must retain absolute stacking.');
    }
    $combinations = 0;
    foreach (array_keys($engines) as $engine) {
        $definition = \FpiSliderPro\Library\Visual\EngineRegistry::get($engine);
        foreach (array_keys($skins) as $skin) {
            if (!in_array($skin, $definition['skins'], true)) {
                throw new RuntimeException('Engine/skin compatibility missing: ' . $engine . ' / ' . $skin);
            }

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
                    $skin,
                    'fade',
                    'fpi-smoke-' . $engine . '-' . $skin
                );

                if ($html === '' || !str_contains($html, 'fpi-engine-' . $engine)) {
                    throw new RuntimeException('Renderer produced no expected markup: ' . $engine . ' / ' . $skin);
                }
                if (!str_contains($html, 'fpi-skin-' . $skin)) {
                    throw new RuntimeException('Renderer omitted selected skin class: ' . $engine . ' / ' . $skin);
                }
                if (!str_contains($html, 'src="/cms/images/demo.jpg"')) {
                    throw new RuntimeException('Incorrect or missing image URL for ' . $engine . ' / ' . $skin . ': ' . $image);
                }
                if (str_contains($html, '/cms/cms/')) {
                    throw new RuntimeException('Joomla subdirectory was prefixed twice for ' . $engine . ' / ' . $skin);
                }
            }
            $combinations++;
        }
    }

    if ($combinations !== 72) {
        throw new RuntimeException('Expected all 72 engine/skin combinations; tested ' . $combinations . '.');
    }

    $radiusHtml = \FpiSliderPro\Site\Visual\EngineRenderer::render(
        [['type'=>'image','image'=>'images/demo.jpg','title'=>'Radius regression']],
        'editorial_split',
        'clean_minimal',
        'fade',
        'fpi-radius-regression',
        ['engineSettings'=>['media_radius'=>17]]
    );
    if (!str_contains($radiusHtml, '--fpi-v-media-radius:17px;')) {
        throw new RuntimeException('The editorial media_radius setting is not connected to the CSS variable consumed by the renderer.');
    }

    echo "PASS: all 72 engine/skin combinations render with their selected classes and valid Joomla-root media URLs for both relative and already-rooted paths.\n";
}
