<?php
/** Installer hooks for the FPI Slider Pro module. */

defined('_JEXEC') or die;

use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Factory;
use Joomla\Database\ParameterType;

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

            $updates = [];
            foreach ($db->loadObjectList() as $row) {
                $params = json_decode((string) ($row->params ?? ''), true);
                if (!is_array($params) || ($params['cachemode'] ?? 'itemid') === 'itemid') {
                    continue;
                }

                // Itemid mode includes the active menu item and authorised view levels in Joomla's cache key.
                $params['cachemode'] = 'itemid';
                $updates[] = [
                    'id' => (int) $row->id,
                    'params' => json_encode($params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                ];
            }

            if ($updates === []) {
                return;
            }

            // Keep the migration atomic: never leave only some module instances converted.
            $db->transactionStart();
            try {
                foreach ($updates as $item) {
                    $update = $db->getQuery(true)
                        ->update($db->quoteName('#__modules'))
                        ->set($db->quoteName('params') . ' = :params')
                        ->where($db->quoteName('id') . ' = :id')
                        ->where($db->quoteName('module') . ' = ' . $db->quote('mod_fpi_slider_pro'))
                        ->where($db->quoteName('client_id') . ' = 0')
                        ->bind(':params', $item['params'], ParameterType::STRING)
                        ->bind(':id', $item['id'], ParameterType::INTEGER);
                    $db->setQuery($update)->execute();
                }
                $db->transactionCommit();
            } catch (\\Throwable $exception) {
                $db->transactionRollback();
                throw $exception;
            }
        } catch (\Throwable $exception) {
            Log::add('FPI Slider Pro cache-mode migration could not be completed: ' . $exception->getMessage(), Log::WARNING, 'fpi_slider');
        }
    }

    public function uninstall(InstallerAdapter $parent): bool
    {
        // This is a site module. Do not delete administrator/modules files:
        // the current manifest does not install or own anything in that tree.
        return true;
    }
};
