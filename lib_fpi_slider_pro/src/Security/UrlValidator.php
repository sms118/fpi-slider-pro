<?php
/**
 * FPI Slider Pro URL Validator.
 *
 * @package     FPI Slider Pro
 * @subpackage  Site.Helper
 */

namespace FpiSliderPro\Library\Security;

defined('_JEXEC') or die;

final class UrlValidator
{
    private const LINK_SCHEMES = ['http', 'https', 'mailto', 'tel'];
    private const MEDIA_SCHEMES = ['http', 'https'];

    public static function validate(string $url): string
    {
        $url = trim($url);

        if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url) || str_contains($url, '\\') || preg_match('/%(?:0[0-9a-f]|1[0-9a-f]|7f)/i', $url)) {
            return '';
        }

        // Never accept protocol-relative URLs as local paths.
        if (str_starts_with($url, '//')) {
            return '';
        }

        $parsed = parse_url($url);

        if ($parsed === false) {
            return '';
        }

        if (!isset($parsed['scheme'])) {
            // Only Joomla/root-relative and index.php URLs are accepted locally.
            if (str_starts_with($url, '/') || preg_match('~^index\.php(?:[/?#]|$)~i', $url)) {
                return self::hasUnsafePath((string) (parse_url($url, PHP_URL_PATH) ?: $url)) ? '' : $url;
            }

            // Bare relative URLs are not emitted by Joomla's media/link fields safely.
            return '';
        }

        $scheme = strtolower($parsed['scheme']);

        if (!in_array($scheme, self::LINK_SCHEMES, true)) {
            return '';
        }

        if (in_array($scheme, ['http', 'https'], true)) {
            if (empty($parsed['host']) || isset($parsed['user']) || isset($parsed['pass']) || self::hasUnsafePath((string)($parsed['path'] ?? ''))) {
                return '';
            }
        }

        return $url;
    }

    /** Validate an absolute HTTP(S) URL, for example an external video provider URL. */
    public static function validateHttpUrl(string $url): string
    {
        $url = self::validate($url);
        if ($url === '') {
            return '';
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true) ? $url : '';
    }

    public static function validateMedia(string $url): string
    {
        $url = trim($url);

        if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url) || str_contains($url, '\\') || preg_match('/%(?:0[0-9a-f]|1[0-9a-f]|7f)/i', $url) || str_starts_with($url, '//')) {
            return '';
        }

        $parsed = parse_url($url);

        if ($parsed === false) {
            return '';
        }

        if (!isset($parsed['scheme'])) {
            return self::hasUnsafePath($url) ? '' : $url;
        }

        $scheme = strtolower($parsed['scheme']);

        if (!in_array($scheme, self::MEDIA_SCHEMES, true) || empty($parsed['host']) || isset($parsed['user']) || isset($parsed['pass'])) {
            return '';
        }

        $host = strtolower(trim((string) $parsed['host'], '[]'));
        if (
            in_array($host, ['localhost', 'localhost.', 'localdomain'], true)
            || strpos($host, '.') === false
            || preg_match('/\\.(?:localhost|local|localdomain|internal|intranet|lan|home|test|invalid|example|home\\.arpa)$/i', $host)
        ) {
            return '';
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false
            && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return '';
        }

        return self::hasUnsafePath((string)($parsed['path'] ?? '')) ? '' : $url;
    }

    private static function hasUnsafePath(string $path): bool
    {
        $path = rawurldecode($path);
        if (str_contains($path, '\\') || preg_match('/[\x00-\x1F\x7F]/', $path)) {
            return true;
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '..') {
                return true;
            }
        }

        return false;
    }
}
