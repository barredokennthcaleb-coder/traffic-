<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class App extends BaseConfig
{
    /**
     * --------------------------------------------------------------------------
     * Base Site URL
     * --------------------------------------------------------------------------
     *
     * URL to your CodeIgniter root. Typically, this will be your base URL,
     * WITH a trailing slash:
     *
     * E.g., http://example.com/
     */
    public string $baseURL = 'http://localhost/traffic-/public/';

    /**
     * Allowed Hostnames in the Site URL other than the hostname in the baseURL.
     * If you want to accept multiple Hostnames, set this.
     *
     * E.g.,
     * When your site URL ($baseURL) is 'http://example.com/', and your site
     * also accepts 'http://media.example.com/' and 'http://accounts.example.com/':
     *     ['media.example.com', 'accounts.example.com']
     *
     * @var list<string>
     */
    public array $allowedHostnames = [
        'localhost',
        '127.0.0.1',
        '192.168.1.7',
        '192.168.1.10',
    ];

    /**
     * --------------------------------------------------------------------------
     * Index File
     * --------------------------------------------------------------------------
     *
     * Typically, this will be your `index.php` file, unless you've renamed it to
     * something else. If you have configured your web server to remove this file
     * from your site URIs, set this variable to an empty string.
     */
    public string $indexPage = '';

    /**
     * --------------------------------------------------------------------------
     * URI PROTOCOL
     * --------------------------------------------------------------------------
     *
     * This item determines which server global should be used to retrieve the
     * URI string. The default setting of 'REQUEST_URI' works for most servers.
     * If your links do not seem to work, try one of the other delicious flavors:
     *
     *  'REQUEST_URI': Uses $_SERVER['REQUEST_URI']
     * 'QUERY_STRING': Uses $_SERVER['QUERY_STRING']
     *    'PATH_INFO': Uses $_SERVER['PATH_INFO']
     *
     * WARNING: If you set this to 'PATH_INFO', URIs will always be URL-decoded!
     */
    public string $uriProtocol = 'REQUEST_URI';

    /*
    |--------------------------------------------------------------------------
    | Allowed URL Characters
    |--------------------------------------------------------------------------
    |
    | This lets you specify which characters are permitted within your URLs.
    | When someone tries to submit a URL with disallowed characters they will
    | get a warning message.
    |
    | As a security measure you are STRONGLY encouraged to restrict URLs to
    | as few characters as possible.
    |
    | By default, only these are allowed: `a-z 0-9~%.:_-`
    |
    | Set an empty string to allow all characters -- but only if you are insane.
    |
    | The configured value is actually a regular expression character group
    | and it will be used as: '/\A[<permittedURIChars>]+\z/iu'
    |
    | DO NOT CHANGE THIS UNLESS YOU FULLY UNDERSTAND THE REPERCUSSIONS!!
    |
    */
    public string $permittedURIChars = 'a-z 0-9~%.:_\-';

    /**
     * --------------------------------------------------------------------------
     * Default Locale
     * --------------------------------------------------------------------------
     *
     * The Locale roughly represents the language and location that your visitor
     * is viewing the site from. It affects the language strings and other
     * strings (like currency markers, numbers, etc), that your program
     * should run under for this request.
     */
    public string $defaultLocale = 'en';

    /**
     * --------------------------------------------------------------------------
     * Negotiate Locale
     * --------------------------------------------------------------------------
     *
     * If true, the current Request object will automatically determine the
     * language to use based on the value of the Accept-Language header.
     *
     * If false, no automatic detection will be performed.
     */
    public bool $negotiateLocale = false;

    /**
     * --------------------------------------------------------------------------
     * Supported Locales
     * --------------------------------------------------------------------------
     *
     * If $negotiateLocale is true, this array lists the locales supported
     * by the application in descending order of priority. If no match is
     * found, the first locale will be used.
     *
     * IncomingRequest::setLocale() also uses this list.
     *
     * @var list<string>
     */
    public array $supportedLocales = ['en'];

    /**
     * --------------------------------------------------------------------------
     * Application Timezone
     * --------------------------------------------------------------------------
     *
     * The default timezone that will be used in your application to display
     * dates with the date helper, and can be retrieved through app_timezone()
     *
     * System timestamps are stored on this same clock. Changing it again needs
     * a database timestamp migration, or every saved time will shift.
     *
     * @see https://www.php.net/manual/en/timezones.php for list of timezones
     *      supported by PHP.
     */
    public string $appTimezone = 'Asia/Manila';

    /**
     * --------------------------------------------------------------------------
     * Default Character Set
     * --------------------------------------------------------------------------
     *
     * This determines which character set is used by default in various methods
     * that require a character set to be provided.
     *
     * @see http://php.net/htmlspecialchars for a list of supported charsets.
     */
    public string $charset = 'UTF-8';

    /**
     * --------------------------------------------------------------------------
     * Force Global Secure Requests
     * --------------------------------------------------------------------------
     *
     * If true, this will force every request made to this application to be
     * made via a secure connection (HTTPS). If the incoming request is not
     * secure, the user will be redirected to a secure version of the page
     * and the HTTP Strict Transport Security (HSTS) header will be set.
     */
    public bool $forceGlobalSecureRequests = false;

    /**
     * --------------------------------------------------------------------------
     * Reverse Proxy IPs
     * --------------------------------------------------------------------------
     *
     * If your server is behind a reverse proxy, you must whitelist the proxy
     * IP addresses from which CodeIgniter should trust headers such as
     * X-Forwarded-For or Client-IP in order to properly identify
     * the visitor's IP address.
     *
     * You need to set a proxy IP address or IP address with subnets and
     * the HTTP header for the client IP address.
     *
     * Here are some examples:
     *     [
     *         '10.0.1.200'     => 'X-Forwarded-For',
     *         '192.168.5.0/24' => 'X-Real-IP',
     *     ]
     *
     * @var array<string, string>
     */
    public array $proxyIPs = [];

    /**
     * --------------------------------------------------------------------------
     * Content Security Policy
     * --------------------------------------------------------------------------
     *
     * Enables the Response's Content Secure Policy to restrict the sources that
     * can be used for images, scripts, CSS files, audio, video, etc. If enabled,
     * the Response object will populate default values for the policy from the
     * `ContentSecurityPolicy.php` file. Controllers can always add to those
     * restrictions at run time.
     *
     * For a better understanding of CSP, see these documents:
     *
     * @see http://www.html5rocks.com/en/tutorials/security/content-security-policy/
     * @see http://www.w3.org/TR/CSP/
     */
    public bool $CSPEnabled = false;

    /**
     * Work out the site URL from the actual request instead of hard-coding one
     * machine's address, so the app runs unchanged on localhost:8080 (offline
     * or dev), on the office LAN IP and on any other whitelisted hostname.
     *
     * The request's Host header is only trusted when it is a private LAN IP,
     * the machine's own hostname/IP, or listed in $allowedHostnames above;
     * anything else keeps the configured $baseURL, so a spoofed Host header
     * cannot rewrite asset or form URLs.
     */
    public function __construct()
    {
        parent::__construct();

        if (is_cli()) {
            return;
        }

        $httpHost = (string) ($_SERVER['HTTP_HOST'] ?? '');

        // host[:port] only - no userinfo, no path, no junk.
        if ($httpHost === '' || preg_match('/\A[A-Za-z0-9\-\.]+(:\d{1,5})?\z/', $httpHost) !== 1) {
            return;
        }

        $host = strtolower((string) preg_replace('/:\d{1,5}\z/', '', $httpHost));

        $allowedHosts = array_map('strtolower', $this->allowedHostnames);

        // Render exposes the public hostname of the running service at runtime.
        // Trust it automatically so the app can build HTTPS asset and form URLs
        // without hard-coding the generated *.onrender.com address here.
        $renderUrl = (string) (getenv('RENDER_EXTERNAL_URL') ?: '');
        if ($renderUrl !== '') {
            $renderHost = strtolower((string) parse_url($renderUrl, PHP_URL_HOST));
            if ($renderHost !== '') {
                $allowedHosts[] = $renderHost;
            }
        }

        // Phones and tablets on the office LAN reach the app by its private IP
        // (10.x, 172.16-31.x, 192.168.x), and that address can change when the
        // router hands out a new lease. Private ranges are therefore trusted
        // without having to edit the allow-list every time the IP moves; the
        // public internet is still refused, so a spoofed Host header from
        // outside cannot rewrite asset or form URLs.
        $isPrivateLan = preg_match(
            '/\A(?:10\.\d{1,3}\.\d{1,3}\.\d{1,3}'
            . '|192\.168\.\d{1,3}\.\d{1,3}'
            . '|172\.(?:1[6-9]|2\d|3[01])\.\d{1,3}\.\d{1,3})\z/',
            $host
        ) === 1;

        // Some local networks (hotspots, campus/hotel WiFi, CGNAT-style
        // routers) hand out public-looking addresses such as 199.x.x.x instead
        // of an RFC1918 one. Those would otherwise fall through to $baseURL and
        // every asset/form would point back at localhost on the phone. Trust
        // the machine's own resolved hostname/IP so the LAN address works no
        // matter which range the router uses, and stays correct after DHCP
        // hands out a new lease.
        $selfName  = strtolower((string) gethostname());
        $selfHosts = $selfName === '' ? [] : (gethostbynamel($selfName) ?: []);
        if (! empty($_SERVER['SERVER_ADDR'])) {
            $selfHosts[] = (string) $_SERVER['SERVER_ADDR'];
        }
        $selfHosts = array_map('strtolower', $selfHosts);
        $isSelf    = $host === $selfName || in_array($host, $selfHosts, true);

        if (! $isPrivateLan && ! $isSelf && ! in_array($host, $allowedHosts, true)) {
            return;
        }

        $https = (! empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') === '443')
            || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');

        // Keep any sub-directory the app is served from (e.g. /traffic-/public/).
        $scriptDir = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php')));
        $path      = in_array($scriptDir, ['', '.', '/'], true) ? '/' : rtrim($scriptDir, '/') . '/';

        $this->baseURL = ($https ? 'https' : 'http') . '://' . $httpHost . $path;
    }
}
