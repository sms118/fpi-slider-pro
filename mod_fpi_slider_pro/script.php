<?php
/** Installer hooks for the FPI Slider Pro module. */

defined('_JEXEC') or die;

use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Log\Log;

return new class () implements InstallerScriptInterface {
    public function preflight(string $type, InstallerAdapter $parent): bool { return true; }
    public function install(InstallerAdapter $parent): bool { return true; }
    public function update(InstallerAdapter $parent): bool { return true; }

    public function postflight(string $type, InstallerAdapter $parent): bool
    {
        if (in_array($type, ['install', 'update'], true)) {
            foreach ([
                JPATH_SITE . '/modules/mod_fpi_slider_pro/helper.php',
                JPATH_SITE . '/modules/mod_fpi_slider_pro/src/Helper/FpiSliderProHelper.php',
                JPATH_SITE . '/modules/mod_fpi_slider_pro/src/Service/ImportExportService.php',
                JPATH_SITE . '/modules/mod_fpi_slider_pro/src/Helper/UrlValidator.php',
            ] as $obsolete) {
                if (is_file($obsolete) && !is_link($obsolete)) {
                    @unlink($obsolete);
                }
            }
            foreach (['src/Service', 'src/Helper'] as $relative) {
                $directory = JPATH_SITE . '/modules/mod_fpi_slider_pro/' . $relative;
                if (is_dir($directory) && !is_link($directory) && array_diff(scandir($directory) ?: [], ['.', '..']) === []) {
                    @rmdir($directory);
                }
            }
        }
        return true;
    }

    public function uninstall(InstallerAdapter $parent): bool
    {
        $root = JPATH_ADMINISTRATOR . '/modules/mod_fpi_slider_pro';
        foreach (['helper.php','services/provider.php','src/Dispatcher/Dispatcher.php','src/Helper/FpiSliderProHelper.php'] as $relative) {
            $path = $root . '/' . $relative;
            if (is_file($path) && !is_link($path)) { @unlink($path); }
        }
        foreach (['src/Helper','src/Dispatcher','src','services',''] as $relative) {
            $directory = $root . ($relative !== '' ? '/' . $relative : '');
            if (is_dir($directory) && !is_link($directory) && array_diff(scandir($directory) ?: [], ['.','..']) === []) { @rmdir($directory); }
        }
        return true;
    }
};
