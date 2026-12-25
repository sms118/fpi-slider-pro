<?php
/**
 * FPI Slider Pro Import/Export transport plugin.
 *
 * The plugin owns only the Joomla com_ajax transport boundary. All backup
 * validation, normalization, ACL checks and persistence live in the shared
 * FPI Slider Pro library.
 *
 * @package     FPI.SliderPro.Plugin.Ajax
 * @copyright   (C) 2026 Fasle Paeiz Iranian
 * @license     GNU General Public License version 2 or later
 */

defined('_JEXEC') or die;

use FpiSliderPro\Library\Backup\BackupService;
use Joomla\CMS\Factory;
use Joomla\CMS\Cache\CacheControllerFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\Attribute\AllowUnauthorizedAdministratorAccess;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Event\Result\ResultAwareInterface;
use Joomla\Event\Event;
use Joomla\Event\SubscriberInterface;

$libraryFile = JPATH_LIBRARIES . '/fpi_slider_pro/src/Backup/BackupService.php';
if (is_file($libraryFile)) {
    require_once $libraryFile;
} else {
    Log::add('FPI Slider Pro shared backup service is not installed.', Log::ERROR, 'fpi_slider');
}

/** Ajax transport for FPI Slider Pro backups. */
final class PlgAjaxFpiimport extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return Factory::getApplication()->isClient('administrator')
            ? ['onAjaxFpiimport' => 'onAjaxFpiimport']
            : [];
    }

    private const MAX_BACKUP_BYTES = 2097152;

    /**
     * com_ajax endpoint: plugin=fpiimport, format=json.
     * Both import and export use POST so the Joomla form token is validated
     * consistently and sensitive token values never enter the query string.
     */
    #[AllowUnauthorizedAdministratorAccess]
    public function onAjaxFpiimport(Event $event): void
    {
        $result = $this->handleRequest();
        if ($event instanceof ResultAwareInterface) {
            $event->addResult($result);
            return;
        }

        $results = $event->getArgument('result') ?? [];
        $results[] = $result;
        $event->setArgument('result', $results);
    }

    private function handleRequest(): array
    {
        $app = Factory::getApplication();
        $input = $app->getInput();
        $app->getLanguage()->load('mod_fpi_slider_pro', JPATH_ADMINISTRATOR, $app->getLanguage()->getTag(), true);
        $app->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0', true);
        $app->setHeader('Pragma', 'no-cache', true);
        $app->setHeader('X-Content-Type-Options', 'nosniff', true);

        if (!$app->isClient('administrator')) {
            return $this->failure('ADMIN_CLIENT_REQUIRED', Text::_('JERROR_ALERTNOAUTHOR'));
        }

        if (strtoupper($input->getMethod()) !== 'POST') {
            return $this->failure('METHOD_NOT_ALLOWED', 'This endpoint accepts POST requests only.');
        }

        $identity = $app->getIdentity();
        if (!$identity || $identity->guest) {
            return $this->failure('AUTHENTICATION_REQUIRED', Text::_('JERROR_ALERTNOAUTHOR'));
        }

        $contentLength = $input->server->getInt('CONTENT_LENGTH', 0);
        if ($contentLength > self::MAX_BACKUP_BYTES + 4096) {
            return $this->failure('PAYLOAD_TOO_LARGE', Text::_('MOD_FPI_SLIDER_PRO_FILE_TOO_LARGE'));
        }

        // JSON requests do not populate Joomla's form-urlencoded POST token field.
        // Validate the same session-bound token through the custom request header.
        $headerToken = $input->server->getString('HTTP_X_CSRF_TOKEN', '');
        $validHeaderToken = $headerToken !== '' && hash_equals(Session::getFormToken(), $headerToken);
        if (!$validHeaderToken && !Session::checkToken('post')) {
            return $this->failure('INVALID_TOKEN', Text::_('JINVALID_TOKEN_NOTICE'));
        }

        $task = '';
        $moduleId = 0;
        try {
            $requestStream = fopen('php://input', 'rb');
            if (!is_resource($requestStream)) {
                throw new InvalidArgumentException('Unable to read the request body.');
            }
            try {
                // Read at most one byte beyond the limit; never buffer an unbounded body.
                $rawBody = stream_get_contents($requestStream, self::MAX_BACKUP_BYTES + 4097);
            } finally {
                fclose($requestStream);
            }
            if (!is_string($rawBody) || $rawBody === '' || strlen($rawBody) > self::MAX_BACKUP_BYTES + 4096) {
                throw new InvalidArgumentException('Request body is empty or exceeds the allowed size.');
            }
            $payload = json_decode($rawBody, true, 64, JSON_THROW_ON_ERROR);
            if (!is_array($payload)) {
                throw new InvalidArgumentException('Request body must be a JSON object.');
            }
            $task = is_string($payload['task'] ?? null) ? $payload['task'] : '';
            $moduleId = is_numeric($payload['id'] ?? null) ? (int) $payload['id'] : 0;

            if (!class_exists(BackupService::class)) {
                return $this->failure('BACKUP_SERVICE_UNAVAILABLE', Text::_('MOD_FPI_SLIDER_PRO_IMPORT_ERROR'));
            }

            $container = Factory::getContainer();
            $service = new BackupService(
                $app,
                $container->get(DatabaseInterface::class),
                $container->get(CacheControllerFactoryInterface::class)
            );

            if ($task === 'export') {
                $json = $service->exportModuleParams($moduleId);
                $backup = json_decode($json, true, 64, JSON_THROW_ON_ERROR);

                if (!is_array($backup) || ($backup['format'] ?? '') !== 'fpi-slider-pro-backup') {
                    throw new RuntimeException('Backup serializer returned an invalid document.');
                }

                return ['success' => true, 'task' => 'export', 'backup' => $backup];
            }

            if ($task === 'import') {
                $backup = $payload['backup'] ?? null;
                if (!is_array($backup) || $backup === []) {
                    throw new InvalidArgumentException('Backup payload is empty or invalid.');
                }
                $backupBytes = strlen(json_encode($backup, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
                if ($backupBytes > self::MAX_BACKUP_BYTES) {
                    throw new InvalidArgumentException('Backup payload exceeds the 2 MB limit.');
                }

                $service->importModuleParams($moduleId, $backup);
                return ['success' => true, 'task' => 'import', 'message' => Text::_('MOD_FPI_SLIDER_PRO_IMPORT_SUCCESS')];
            }

            return $this->failure('UNKNOWN_TASK', 'Unknown FPI Slider backup operation.');
        } catch (\Throwable $exception) {
            Log::add(
                'FPI Slider Ajax backup error [' . $task . ']: ' . $exception->getMessage(),
                Log::ERROR,
                'fpi_slider'
            );

            $message = $task === 'import'
                ? Text::_('MOD_FPI_SLIDER_PRO_IMPORT_ERROR')
                : Text::_('MOD_FPI_SLIDER_PRO_EXPORT_ERROR');

            // Keep the diagnostic visible to authenticated administrators;
            // detailed stack traces remain in Joomla's fpi_slider log.
            return $this->failure('BACKUP_OPERATION_FAILED', $message);
        }
    }

    private function failure(string $code, string $message): array
    {
        return ['success' => false, 'error_code' => $code, 'message' => $message];
    }
}
