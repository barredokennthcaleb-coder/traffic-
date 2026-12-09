<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Redirect public HTTP requests to HTTPS without breaking local development
 * or the documented phone-on-LAN workflow.
 *
 * The framework's own ForceHTTPS filter redirects every host, including
 * http://localhost and private LAN addresses where no TLS certificate exists.
 * This version enforces HTTPS only for public hostnames, and trusts a reverse
 * proxy's X-Forwarded-Proto header so a TLS-terminating proxy does not cause a
 * redirect loop.
 */
class ForceHttps implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (is_cli() || ENVIRONMENT === 'testing') {
            return null;
        }

        $secure = $request->isSecure();
        $proto  = (string) $request->getServer('HTTP_X_FORWARDED_PROTO');

        if (! self::shouldForce($request->getUri()->getHost(), $secure, $proto)) {
            return null;
        }

        $uri = clone $request->getUri();
        $uri->setScheme('https');

        // 301 is cached by browsers for GET; 308 preserves the method and body
        // for a form posted over plain HTTP.
        $status = in_array(strtoupper($request->getMethod()), ['GET', 'HEAD'], true) ? 301 : 308;

        return redirect()->to((string) $uri, $status);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $proto = (string) $request->getServer('HTTP_X_FORWARDED_PROTO');

        if (
            ($request->isSecure() || self::forwardedHttps($proto))
            && ! self::isLocalHost($request->getUri()->getHost())
        ) {
            $response->setHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    /**
     * Pure decision helper so the redirect rules can be unit-tested without a
     * live HTTP request.
     */
    public static function shouldForce(string $host, bool $secure, string $forwardedProto): bool
    {
        if ($secure || self::forwardedHttps($forwardedProto)) {
            return false;
        }

        return ! self::isLocalHost($host);
    }

    /**
     * Localhost, loopback, private LAN, link-local and local-only TLDs are
     * allowed to stay on HTTP. Deployments that use a public domain still get
     * redirected.
     */
    public static function isLocalHost(string $host): bool
    {
        $host = strtolower(trim($host, '[]'));

        if ($host === '') {
            return true;
        }

        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return true;
        }

        if (str_ends_with($host, '.local') || str_ends_with($host, '.localhost') || str_ends_with($host, '.test')) {
            return true;
        }

        return (bool) preg_match(
            '/\A(?:10\.\d{1,3}\.\d{1,3}\.\d{1,3}|192\.168\.\d{1,3}\.\d{1,3}|172\.(?:1[6-9]|2\d|3[01])\.\d{1,3}\.\d{1,3}|169\.254\.\d{1,3}\.\d{1,3})\z/',
            $host
        );
    }

    private static function forwardedHttps(string $proto): bool
    {
        $first = strtolower(trim(explode(',', $proto)[0] ?? ''));

        return $first === 'https';
    }
}
