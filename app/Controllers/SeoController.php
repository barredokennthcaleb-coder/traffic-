<?php

namespace App\Controllers;

use CodeIgniter\Controller;

/**
 * Generates robots.txt and sitemap.xml from the configured base URL.
 *
 * These used to be static files, which meant the sitemap shipped with a
 * YOUR-DOMAIN placeholder and the robots file could not point at it. Serving
 * them through the app keeps every URL correct for localhost, a LAN address,
 * or the production host without a build step.
 */
class SeoController extends Controller
{
    public function robots()
    {
        $base = rtrim((string) (parse_url(base_url(), PHP_URL_PATH) ?? ''), '/');
        $path = static fn (string $suffix): string => $base . $suffix;

        $lines = [
            'User-agent: *',
            'Allow: ' . $path('/'),
            'Allow: ' . $path('/lookup'),
            'Allow: ' . $path('/privacy'),
            'Allow: ' . $path('/terms'),
            'Disallow: ' . $path('/login'),
            'Disallow: ' . $path('/register'),
            'Disallow: ' . $path('/forgot-password'),
            'Disallow: ' . $path('/auth'),
            'Disallow: ' . $path('/admin'),
            'Disallow: ' . $path('/dashboard'),
            'Disallow: ' . $path('/violators'),
            'Disallow: ' . $path('/users'),
            'Disallow: ' . $path('/penalties'),
            'Disallow: ' . $path('/reports'),
            'Disallow: ' . $path('/settings'),
            'Disallow: ' . $path('/officer'),
            'Disallow: ' . $path('/user'),
            'Disallow: ' . $path('/receipt'),
            'Disallow: ' . $path('/pay'),
            'Disallow: ' . $path('/uploads/'),
            '',
            'Sitemap: ' . base_url('sitemap.xml'),
            '',
        ];

        return $this->response
            ->setHeader('Cache-Control', 'public, max-age=3600')
            ->setContentType('text/plain')
            ->setBody(implode("\n", $lines));
    }

    public function sitemap()
    {
        $pages = [
            ['loc' => base_url(), 'priority' => '1.0', 'changefreq' => 'weekly'],
            ['loc' => base_url('lookup'), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => base_url('privacy'), 'priority' => '0.3', 'changefreq' => 'yearly'],
            ['loc' => base_url('terms'), 'priority' => '0.3', 'changefreq' => 'yearly'],
        ];

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach ($pages as $page) {
            $xml .= '  <url>'
                . '<loc>' . esc($page['loc']) . '</loc>'
                . '<lastmod>' . date('Y-m-d') . '</lastmod>'
                . '<changefreq>' . $page['changefreq'] . '</changefreq>'
                . '<priority>' . $page['priority'] . '</priority>'
                . '</url>' . "\n";
        }

        $xml .= '</urlset>' . "\n";

        return $this->response
            ->setHeader('Cache-Control', 'public, max-age=3600')
            ->setContentType('application/xml')
            ->setBody($xml);
    }
}
