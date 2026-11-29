<?php

namespace Sunnysideup\ExternalURLField;

/**
 * Rebuilds a url from the parts returned by parse_url(), replacing the
 * http_build_url() function from pecl_http.
 *
 * Anything suspicious (control characters, whitespace, odd hosts, invalid
 * ports, schemes other than http(s)) results in an empty string.
 */
final class URLBuilder
{
    private const array ALLOWED_SCHEMES = ['http', 'https'];

    /**
     * Parts in $parts replace the ones in $defaults.
     *
     * @param array<string, mixed>       $defaults
     * @param array<string, mixed>|false $parts
     */
    public static function build(array $defaults, array|false $parts = []): string
    {
        if (! is_array($parts)) {
            return '';
        }

        $url = [];
        foreach (['scheme', 'user', 'pass', 'host', 'port', 'path', 'query', 'fragment'] as $key) {
            $value = $parts[$key] ?? $defaults[$key] ?? null;
            if (null !== $value && '' !== $value && ! is_scalar($value)) {
                return '';
            }

            if (null !== $value && '' !== (string) $value) {
                $url[$key] = (string) $value;
                if (preg_match('/[\x00-\x20\x7f]/', $url[$key])) {
                    return '';
                }
            }
        }

        if (isset($url['scheme']) && ! isset($url['host'])) {
            return '';
        }

        $out = '';

        if (isset($url['scheme'])) {
            $scheme = strtolower($url['scheme']);
            if (! in_array($scheme, self::ALLOWED_SCHEMES, true)) {
                return '';
            }

            $out .= $scheme . '://';
        }

        if (isset($url['user'])) {
            $out .= self::encode($url['user'], '@:/?#[]');
            if (isset($url['pass'])) {
                $out .= ':' . self::encode($url['pass'], '@:/?#[]');
            }

            $out .= '@';
        }

        if (isset($url['host'])) {
            if (! self::isValidHost($url['host'])) {
                return '';
            }

            $out .= strtolower($url['host']);
        }

        if (isset($url['port'])) {
            if (! ctype_digit($url['port']) || (int) $url['port'] < 1 || (int) $url['port'] > 65535) {
                return '';
            }

            $out .= ':' . (int) $url['port'];
        }

        if (isset($url['path'])) {
            $path = self::encode($url['path'], '?#');
            $out .= ('/' !== $path[0] && isset($url['host'])) ? '/' . $path : $path;
        }

        if (isset($url['query'])) {
            $out .= '?' . self::encode($url['query'], '#');
        }

        if (isset($url['fragment'])) {
            $out .= '#' . self::encode($url['fragment'], '');
        }

        return $out;
    }

    private static function isValidHost(string $host): bool
    {
        // IPv6 literal
        if (preg_match('/^\[[0-9a-f:.]+\]$/i', $host)) {
            return false !== filter_var(trim($host, '[]'), FILTER_VALIDATE_IP, FILTER_FLAG_IPV6);
        }

        // names (including IDN / unicode) and IPv4: no delimiters or reserved characters.
        return 1 === preg_match('/^[\p{L}\p{N}](?:[\p{L}\p{N}._-]*[\p{L}\p{N}])?$/u', $host);
    }

    /**
     * Percent-encode characters that could break out of a url, a html attribute or a script,
     * leaving existing percent-escapes alone. Characters in $extra are encoded as well.
     */
    private static function encode(string $value, string $extra): string
    {
        $unsafe = '"<>\\^`{|}\'' . $extra;

        return (string) preg_replace_callback(
            '/[' . preg_quote($unsafe, '/') . ']/',
            static fn (array $m): string => rawurlencode($m[0]),
            $value
        );
    }
}
