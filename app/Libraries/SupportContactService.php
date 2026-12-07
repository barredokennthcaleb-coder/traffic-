<?php

namespace App\Libraries;

use App\Models\SupportContactSettingModel;
use App\Models\UserModel;
use Throwable;

/**
 * Resolves the public support-contact details used by the sign-in and account
 * recovery screens.
 *
 * Priority:
 *  1. The administrator-saved record in support_contact_settings.
 *  2. The legacy app.adminContact* values in .env.
 *  3. The first active administrator's name, email and phone.
 *  4. No contact channels (the login view shows generic copy).
 *
 * A saved record is authoritative, including an intentionally blank channel.
 * This lets an administrator publish only the channels they want instead of
 * silently inheriting an old .env or user-record value.
 */
class SupportContactService
{
    /**
     * The public channels, in the order shown in the login chooser.
     *
     * @var array<string, string>
     */
    public const CHANNELS = [
        'contact_page' => 'Contact page',
        'facebook'     => 'Facebook',
        'messenger'    => 'Messenger',
        'email'        => 'Email via Gmail',
        'phone'        => 'Call or text',
    ];

    private ?SupportContactSettingModel $model = null;

    private ?array $savedRecord = null;

    private bool $recordLoaded = false;

    private string $loadError = '';

    public function __construct(?SupportContactSettingModel $model = null)
    {
        $this->model = $model;
    }

    /**
     * Resolve the contact details for a public page.
     *
     * @return array{
     *     name:string,
     *     email:string,
     *     phone:string,
     *     facebook:string,
     *     messenger:string,
     *     contactPage:string,
     *     preferred:string,
     *     source:string,
     *     has_saved:bool,
     *     updated_at:?string,
     *     updated_by_name:string,
     *     load_error:string
     * }
     */
    public function resolve(): array
    {
        $record = $this->saved();

        if ($record !== null) {
            return $this->fromSaved($record);
        }

        return $this->fromFallback();
    }

    /**
     * Values for the administrator settings page, including the current source
     * and the fallback values used before the first save.
     *
     * @return array{
     *     name:string,
     *     email:string,
     *     phone:string,
     *     facebook:string,
     *     messenger:string,
     *     contactPage:string,
     *     preferred:string,
     *     source:string,
     *     has_saved:bool,
     *     updated_at:?string,
     *     updated_by_name:string,
     *     load_error:string
     * }
     */
    public function settingsForDisplay(): array
    {
        $record = $this->saved();

        if ($record !== null) {
            return [
                'name'           => trim((string) ($record['display_name'] ?? '')),
                'email'          => trim((string) ($record['email'] ?? '')),
                'phone'          => trim((string) ($record['phone'] ?? '')),
                'facebook'       => trim((string) ($record['facebook_url'] ?? '')),
                'messenger'      => trim((string) ($record['messenger_url'] ?? '')),
                'contactPage'    => trim((string) ($record['contact_page_url'] ?? '')),
                'preferred'      => trim((string) ($record['preferred_channel'] ?? '')),
                'source'         => 'database',
                'has_saved'      => true,
                'updated_at'     => isset($record['updated_at']) ? (string) $record['updated_at'] : null,
                'updated_by_name' => trim((string) ($record['updated_by_name'] ?? '')),
                'load_error'     => $this->loadError,
            ];
        }

        $fallback = $this->fromFallback();

        return [
            'name'           => $fallback['name'],
            'email'          => $fallback['email'],
            'phone'          => $fallback['phone'],
            'facebook'       => $fallback['facebook'],
            'messenger'      => $fallback['messenger'],
            'contactPage'    => $fallback['contactPage'],
            'preferred'      => $fallback['preferred'],
            'source'         => 'fallback',
            'has_saved'      => false,
            'updated_at'     => null,
            'updated_by_name' => '',
            'load_error'     => $this->loadError,
        ];
    }

    public function hasSavedSettings(): bool
    {
        return $this->saved() !== null;
    }

    public function loadError(): string
    {
        return $this->loadError;
    }

    /**
     * Remove the saved record so the fallback values become active again.
     *
     * @return array{ok:bool, message:string}
     */
    public function reset(): array
    {
        try {
            (new SupportContactSettingModel())->where('id >', 0)->delete();
            $this->savedRecord = null;
            $this->recordLoaded = true;
        } catch (Throwable $e) {
            log_message('error', 'Support contact settings could not be reset: {class}', [
                'class' => $e::class,
            ]);

            return [
                'ok'      => false,
                'message' => 'The saved support contact settings could not be removed. Please try again.',
            ];
        }

        return [
            'ok'      => true,
            'message' => 'Saved support contact settings removed. The public pages are using fallback details again.',
        ];
    }

    /**
     * Only absolute HTTP(S) destinations are safe to publish as links.
     */
    public static function isHttpUrl(mixed $value): bool
    {
        $url = trim((string) $value);

        if ($url === '' || preg_match('/[\s\x00-\x1F\x7F]/', $url) === 1) {
            return false;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host   = parse_url($url, PHP_URL_HOST);

        return in_array($scheme, ['http', 'https'], true)
            && is_string($host)
            && $host !== ''
            && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    public static function cleanHttpUrl(mixed $value): string
    {
        $url = trim((string) $value);

        return self::isHttpUrl($url) ? $url : '';
    }

    private function saved(): ?array
    {
        if ($this->recordLoaded) {
            return $this->savedRecord;
        }

        $this->recordLoaded = true;

        try {
            $this->savedRecord = ($this->model ??= new SupportContactSettingModel())->current();
        } catch (Throwable $e) {
            $this->loadError = 'The support contact settings table could not be read. Run "php spark migrate" and try again.';

            log_message('error', 'Support contact settings could not be loaded: {class}', [
                'class'   => $e::class,
                'message' => $e->getMessage(),
            ]);
        }

        return $this->savedRecord;
    }

    /**
     * @return array{
     *     name:string,
     *     email:string,
     *     phone:string,
     *     facebook:string,
     *     messenger:string,
     *     contactPage:string,
     *     preferred:string,
     *     source:string,
     *     has_saved:bool,
     *     updated_at:?string,
     *     updated_by_name:string,
     *     load_error:string
     * }
     */
    private function fromSaved(array $record): array
    {
        $facebook    = self::cleanHttpUrl($record['facebook_url'] ?? '');
        $messenger   = self::cleanHttpUrl($record['messenger_url'] ?? '');
        $contactPage = self::cleanHttpUrl($record['contact_page_url'] ?? '');
        $email       = self::cleanEmail($record['email'] ?? '');
        $phone       = self::cleanPhone($record['phone'] ?? '');

        $preferred = self::validPreferred(
            (string) ($record['preferred_channel'] ?? ''),
            [
                'contact_page' => $contactPage,
                'facebook'     => $facebook,
                'messenger'    => $messenger,
                'email'        => $email,
                'phone'        => $phone,
            ]
        );

        return [
            'name'           => trim((string) ($record['display_name'] ?? '')),
            'email'          => $email,
            'phone'          => $phone,
            'facebook'       => $facebook,
            'messenger'      => $messenger,
            'contactPage'    => $contactPage,
            'preferred'      => $preferred,
            'source'         => 'database',
            'has_saved'      => true,
            'updated_at'     => isset($record['updated_at']) ? (string) $record['updated_at'] : null,
            'updated_by_name' => trim((string) ($record['updated_by_name'] ?? '')),
            'load_error'     => $this->loadError,
        ];
    }

    /**
     * @return array{
     *     name:string,
     *     email:string,
     *     phone:string,
     *     facebook:string,
     *     messenger:string,
     *     contactPage:string,
     *     preferred:string,
     *     source:string,
     *     has_saved:bool,
     *     updated_at:?string,
     *     updated_by_name:string,
     *     load_error:string
     * }
     */
    private function fromFallback(): array
    {
        $name  = trim((string) (env('app.adminContactName') ?? ''));
        $email = self::cleanEmail(env('app.adminContactEmail'));
        $phone = self::cleanPhone(env('app.adminContactNumber'));

        $facebook    = self::cleanHttpUrl(env('app.adminContactFacebook'));
        $messenger   = self::cleanHttpUrl(env('app.adminContactMessenger'));
        $contactPage = self::cleanHttpUrl(env('app.adminContactUrl'));

        if ($name === '' || $email === '' || $phone === '') {
            try {
                $admin = (new UserModel())
                    ->select('username, firstname, lastname, email, contact_number')
                    ->where('role', 'admin')
                    ->where('status', 'active')
                    ->orderBy('id', 'ASC')
                    ->first();

                if (is_array($admin)) {
                    if ($name === '') {
                        $name = trim((string) ($admin['firstname'] ?? '') . ' ' . (string) ($admin['lastname'] ?? ''));
                        $name = $name !== '' ? $name : trim((string) ($admin['username'] ?? ''));
                    }

                    if ($email === '') {
                        $email = self::cleanEmail($admin['email'] ?? '');
                    }

                    if ($phone === '') {
                        $phone = self::cleanPhone($admin['contact_number'] ?? '');
                    }
                }
            } catch (Throwable $e) {
                // Public screens must still render during a database outage;
                // the generic "contact your administrator" copy is enough
                // until the next request.
                log_message('error', 'Administrator contact details could not be loaded: {message}', [
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return [
            'name'           => $name,
            'email'          => $email,
            'phone'          => $phone,
            'facebook'       => $facebook,
            'messenger'      => $messenger,
            'contactPage'    => $contactPage,
            'preferred'      => '',
            'source'         => 'fallback',
            'has_saved'      => false,
            'updated_at'     => null,
            'updated_by_name' => '',
            'load_error'     => $this->loadError,
        ];
    }

    private static function cleanEmail(mixed $value): string
    {
        $email = strtolower(trim((string) $value));

        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $email : '';
    }

    private static function cleanPhone(mixed $value): string
    {
        $phone = trim((string) $value);

        return preg_match('/\d/', $phone) === 1 ? $phone : '';
    }

    /**
     * @param array<string, string> $values
     */
    private static function validPreferred(string $preferred, array $values): string
    {
        if ($preferred === '' || ! array_key_exists($preferred, self::CHANNELS)) {
            return '';
        }

        return ($values[$preferred] ?? '') !== '' ? $preferred : '';
    }
}
