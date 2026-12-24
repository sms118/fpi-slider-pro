<?php
/** Installer hooks for the FPI Slider Pro module. */

defined('_JEXEC') or die;

use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Factory;

return new class () implements InstallerScriptInterface {
    public function preflight(string $type, InstallerAdapter $parent): bool { return true; }
    public function install(InstallerAdapter $parent): bool { return true; }
    public function update(InstallerAdapter $parent): bool { return true; }

    public function postflight(string $type, InstallerAdapter $parent): bool
    {
        if (in_array($type, ['install', 'update'], true)) {
            $this->enforceSafeCacheMode();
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

    private function enforceSafeCacheMode(): void
    {
        try {
            $db = Factory::getDbo();
            $query = $db->getQuery(true)
                ->select([$db->quoteName('id'), $db->quoteName('params')])
                ->from($db->quoteName('#__modules'))
                ->where($db->quoteName('module') . ' = ' . $db->quote('mod_fpi_slider_pro'))
                ->where($db->quoteName('client_id') . ' = 0');
            $db->setQuery($query);

            foreach ($db->loadObjectList() as $row) {
                $params = json_decode((string) ($row->params ?? ''), true);
                if (!is_array($params) || ($params['cachemode'] ?? 'itemid') === 'itemid') {
                    continue;
                }

                // Itemid mode includes the active menu item and authorised view levels in Joomla's cache key.
                $params['cachemode'] = 'itemid';
                $encoded = json_encode($params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
                $update = $db->getQuery(true)
                    ->update($db->quoteName('#__modules'))
                    ->set($db->quoteName('params') . ' = ' . $db->quote($encoded))
                    ->where($db->quoteName('id') . ' = ' . (int) $row->id)
                    ->where($db->quoteName('module') . ' = ' . $db->quote('mod_fpi_slider_pro'))
                    ->where($db->quoteName('client_id') . ' = 0');
                $db->setQuery($update)->execute();
            }
        } catch (\Throwable $exception) {
            Log::add('FPI Slider Pro cache-mode migration could not be completed: ' . $exception->getMessage(), Log::WARNING, 'fpi_slider');
        }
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
