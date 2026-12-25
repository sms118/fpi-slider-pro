<?php
/** Package migration script for FPI Slider Pro 13 architecture. */

defined('_JEXEC') or die;

use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\CMS\Cache\CacheControllerFactoryInterface;

return new class () implements InstallerScriptInterface {
    public function preflight(string $type, InstallerAdapter $parent): bool
    {
        return true;
    }

    public function install(InstallerAdapter $parent): bool { return true; }
    public function update(InstallerAdapter $parent): bool { return true; }
    public function uninstall(InstallerAdapter $parent): bool
    {
        self::removeOwnedAdministratorLanguageFiles();
        return true;
    }

    public function postflight(string $type, InstallerAdapter $parent): bool
    {
        if (!in_array($type, ['install', 'update'], true)) {
            return true;
        }

        $db = null;

        try {
            $db = \Joomla\CMS\Factory::getContainer()->get(DatabaseInterface::class);

            // Disable the obsolete transport, if it exists.
            $query = $db->getQuery(true)
                ->update($db->quoteName('#__extensions'))
                ->set($db->quoteName('enabled') . ' = 0')
                ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                ->where($db->quoteName('folder') . ' = ' . $db->quote('system'))
                ->where($db->quoteName('element') . ' = ' . $db->quote('fpiimport'));
            $db->setQuery($query)->execute();

            // The nested Ajax plugin is required for the import/export UI to work.
            $query = $db->getQuery(true)
                ->select($db->quoteName('extension_id'))
                ->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                ->where($db->quoteName('folder') . ' = ' . $db->quote('ajax'))
                ->where($db->quoteName('element') . ' = ' . $db->quote('fpiimport'));
            $pluginId = (int) $db->setQuery($query)->loadResult();

            if ($pluginId < 1 || !is_file(JPATH_PLUGINS . '/ajax/fpiimport/fpiimport.php')) {
                throw new RuntimeException('The FPI Slider Pro Ajax plugin was not installed by the package.');
            }

            $query = $db->getQuery(true)
                ->update($db->quoteName('#__extensions'))
                ->set($db->quoteName('enabled') . ' = 1')
                ->where($db->quoteName('extension_id') . ' = ' . $pluginId);
            $db->setQuery($query)->execute();

            $query = $db->getQuery(true)
                ->select($db->quoteName('enabled'))
                ->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('extension_id') . ' = ' . $pluginId);
            if ((int) $db->setQuery($query)->loadResult() !== 1) {
                throw new RuntimeException('The FPI Slider Pro Ajax plugin could not be enabled.');
            }

            // A site module's <languages> manifest installs to /language, but its
            // configuration form runs in the administrator application. Copy the
            // module's own language files to /administrator/language; the Ajax plugin
            // intentionally does not ship a duplicate language directory.
            self::ensureAdministratorLanguageFiles();
        } catch (\Throwable $exception) {
            \Joomla\CMS\Log\Log::add(
                'FPI Slider Pro could not activate its required Ajax plugin: ' . $exception->getMessage(),
                \Joomla\CMS\Log\Log::ERROR,
                'fpi_slider'
            );
            return false;
        }

        // Legacy data conversion is best-effort because the runtime adapter can
        // still read legacy layer values if this optional migration is interrupted.
        try {
            self::migrateExistingModuleData($db);
            // Legacy administrator-side files are intentionally left untouched:
            // this site module does not own administrator/modules paths.
        } catch (\Throwable $exception) {
            \Joomla\CMS\Log\Log::add(
                'FPI Slider Pro legacy data migration was deferred: ' . $exception->getMessage(),
                \Joomla\CMS\Log\Log::WARNING,
                'fpi_slider'
            );
        }

        return true;
    }



    private static function languageOwnershipMarker(): string
    {
        return JPATH_ADMINISTRATOR . '/cache/fpi-slider-pro-language-files.json';
    }

    private static function recordOwnedLanguageFile(string $relativePath): void
    {
        $marker = self::languageOwnershipMarker();
        $owned = [];
        if (is_file($marker) && !is_link($marker)) {
            $decoded = json_decode((string) file_get_contents($marker), true);
            if (is_array($decoded) && isset($decoded['files']) && is_array($decoded['files'])) {
                $owned = array_values(array_filter($decoded['files'], 'is_string'));
            }
        }
        if (!in_array($relativePath, $owned, true)) {
            $owned[] = $relativePath;
        }
        $json = json_encode(['files' => $owned], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $temporary = $marker . '.tmp';
        if (is_link($temporary) || file_put_contents($temporary, $json, LOCK_EX) === false || !@rename($temporary, $marker)) {
            @unlink($temporary);
            throw new RuntimeException('Unable to record ownership of administrator language files.');
        }
    }

    private static function removeOwnedAdministratorLanguageFiles(): void
    {
        $marker = self::languageOwnershipMarker();
        if (!is_file($marker) || is_link($marker)) {
            return;
        }
        $decoded = json_decode((string) file_get_contents($marker), true);
        $owned = is_array($decoded) && is_array($decoded['files'] ?? null) ? $decoded['files'] : [];
        foreach ($owned as $relativePath) {
            if (!is_string($relativePath) || !preg_match('#^(fa-IR|en-GB)/\1\.(mod_fpi_slider_pro\.ini|mod_fpi_slider_pro\.sys\.ini)$#', $relativePath)) {
                continue;
            }
            $target = JPATH_ADMINISTRATOR . '/language/' . $relativePath;
            if (is_file($target) && !is_link($target)) {
                @unlink($target);
            }
        }
        @unlink($marker);
        foreach (['fa-IR', 'en-GB'] as $tag) {
            $directory = JPATH_ADMINISTRATOR . '/language/' . $tag;
            if (is_dir($directory) && !is_link($directory) && array_diff(scandir($directory) ?: [], ['.', '..']) === []) {
                @rmdir($directory);
            }
        }
    }

    private static function ensureAdministratorLanguageFiles(): void
    {
        $languages = ['fa-IR', 'en-GB'];
        $files = ['mod_fpi_slider_pro.ini', 'mod_fpi_slider_pro.sys.ini'];
        $moduleLanguageRoot = JPATH_SITE . '/modules/mod_fpi_slider_pro/language';
        $adminLanguageRoot = JPATH_ADMINISTRATOR . '/language';
        $owned = [];
        $marker = self::languageOwnershipMarker();
        if (is_file($marker) && !is_link($marker)) {
            $decoded = json_decode((string) file_get_contents($marker), true);
            if (is_array($decoded) && is_array($decoded['files'] ?? null)) {
                $owned = array_values(array_filter($decoded['files'], 'is_string'));
            }
        }
        $owned = [];
        $marker = self::languageOwnershipMarker();
        if (is_file($marker) && !is_link($marker)) {
            $decoded = json_decode((string) file_get_contents($marker), true);
            if (is_array($decoded) && is_array($decoded['files'] ?? null)) {
                $owned = array_values(array_filter($decoded['files'], 'is_string'));
            }
        }

        foreach ($languages as $tag) {
            $sourceDirectory = $moduleLanguageRoot . '/' . $tag;
            $targetDirectory = $adminLanguageRoot . '/' . $tag;
            if (is_link($targetDirectory)) {
                throw new RuntimeException('Administrator language directory must not be a symbolic link: ' . $targetDirectory);
            }
            if (!is_dir($targetDirectory) && !@mkdir($targetDirectory, 0755, true) && !is_dir($targetDirectory)) {
                throw new RuntimeException('Unable to create administrator language directory for ' . $tag . '.');
            }

            foreach ($files as $baseName) {
                $source = $sourceDirectory . '/' . $tag . '.' . $baseName;
                $target = $targetDirectory . '/' . $tag . '.' . $baseName;
                if (!is_file($source) || is_link($source)) {
                    throw new RuntimeException('Required FPI Slider language source is missing: ' . $source);
                }
                if (is_link($target)) {
                    throw new RuntimeException('Administrator language file must not be a symbolic link: ' . $target);
                }
                $relativePath = $tag . '/' . $tag . '.' . $baseName;
                $relativePath = $tag . '/' . $tag . '.' . $baseName;
                if (!is_file($target)) {
                    if (!@copy($source, $target)) {
                        throw new RuntimeException('Unable to install administrator language file: ' . $target);
                    }
                    try {
                        self::recordOwnedLanguageFile($relativePath);
                        $owned[] = $relativePath;
                    } catch (\Throwable $exception) {
                        @unlink($target);
                        throw $exception;
                    }
                    continue;
                }

                // Refresh package-owned files on update; preserve files that were
                // already present and are therefore administrator-managed.
                if (in_array($relativePath, $owned, true)) {
                    $temporary = $target . '.fpi-tmp';
                    if (is_link($temporary) || !@copy($source, $temporary) || !@rename($temporary, $target)) {
                        @unlink($temporary);
                        throw new RuntimeException('Unable to update owned administrator language file: ' . $target);
                    }
                }
            }
        }
    }

    private static function migrateExistingModuleData(DatabaseInterface $db): void
    {
        $modelFile = JPATH_LIBRARIES . '/fpi_slider_pro/src/Responsive/LayerModel.php';
        if (!is_file($modelFile)) {
            throw new RuntimeException('The shared responsive model is missing; module data migration was not run.');
        }
        require_once $modelFile;

        $query = $db->getQuery(true)
            ->select([$db->quoteName('id'), $db->quoteName('params')])
            ->from($db->quoteName('#__modules'))
            ->where($db->quoteName('module') . ' = ' . $db->quote('mod_fpi_slider_pro'))
            ->where($db->quoteName('client_id') . ' = 0');
        $db->setQuery($query);
        $rows = $db->loadAssocList();
        if (!$rows) {
            return;
        }

        $updates = [];
        foreach ($rows as $row) {
            $params = json_decode((string) ($row['params'] ?? ''), true, 64);
            if (!is_array($params) || !array_key_exists('slides', $params)) {
                continue;
            }
            $slides = self::normalizeStoredCollection($params['slides']);
            if ($slides === []) {
                continue;
            }

            $changed = !is_array($params['slides']);
            $params['slides'] = $slides;
            foreach ($params['slides'] as $slideIndex => $slide) {
                $originalSlide = $slide;
                $slide = self::normalizeStoredCollection($slide);
                if ($slide === [] || !array_key_exists('layers', $slide)) {
                    continue;
                }
                if (!is_array($originalSlide)) {
                    $changed = true;
                }
                $params['slides'][$slideIndex] = $slide;
                $layers = self::normalizeStoredCollection($slide['layers']);
                if ($layers === []) {
                    continue;
                }
                if (!is_array($params['slides'][$slideIndex]['layers'] ?? null)) {
                    $changed = true;
                }
                $params['slides'][$slideIndex]['layers'] = $layers;
                foreach ($params['slides'][$slideIndex]['layers'] as $layerIndex => $layer) {
                    $originalLayer = $layer;
                    $layer = self::normalizeStoredCollection($layer);
                    if ($layer === []) {
                        continue;
                    }
                    if (!is_array($originalLayer)) {
                        $changed = true;
                    }
                    $params['slides'][$slideIndex]['layers'][$layerIndex] = $layer;
                    $canonical = \FpiSliderPro\Library\Responsive\LayerModel::encode(
                        \FpiSliderPro\Library\Responsive\LayerModel::migrateLegacyLayer($layer)
                    );
                    if (($layer['l_responsive'] ?? null) !== $canonical) {
                        $params['slides'][$slideIndex]['layers'][$layerIndex]['l_responsive'] = $canonical;
                        $changed = true;
                    }
                }
            }

            if ($changed) {
                $updates[] = [
                    'id' => (int) $row['id'],
                    'params' => json_encode($params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                ];
            }
        }

        if (!$updates) {
            return;
        }

        $db->transactionStart();
        try {
            foreach ($updates as $update) {
                $query = $db->getQuery(true)
                    ->update($db->quoteName('#__modules'))
                    ->set($db->quoteName('params') . ' = :params')
                    ->where($db->quoteName('id') . ' = :id')
                    ->where($db->quoteName('module') . ' = ' . $db->quote('mod_fpi_slider_pro'))
                    ->where($db->quoteName('client_id') . ' = 0')
                    ->bind(':params', $update['params'], ParameterType::STRING)
                    ->bind(':id', $update['id'], ParameterType::INTEGER);
                $db->setQuery($query)->execute();
            }
            $db->transactionCommit();
        } catch (\Throwable $exception) {
            $db->transactionRollback();
            throw $exception;
        }

        $cacheFactory = \Joomla\CMS\Factory::getContainer()->get(CacheControllerFactoryInterface::class);
        foreach (['com_modules', 'mod_fpi_slider_pro', 'page'] as $group) {
            try {
                $cacheFactory->createCacheController('callback', ['defaultgroup' => $group])->clean($group);
            } catch (\Throwable $exception) {
                \Joomla\CMS\Log\Log::add('FPI Slider migration cache cleanup failed for ' . $group . ': ' . $exception->getMessage(), \Joomla\CMS\Log\Log::WARNING, 'fpi_slider');
            }
        }
    }

    private static function normalizeStoredCollection(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if (is_object($value)) {
            return get_object_vars($value);
        }
        if (is_string($value) && $value !== '' && strlen($value) <= 2097152) {
            try {
                $decoded = json_decode($value, true, 64, JSON_THROW_ON_ERROR);
                return is_array($decoded) ? $decoded : [];
            } catch (\JsonException) {
                return [];
            }
        }
        return [];
    }


};
