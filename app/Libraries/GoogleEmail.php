<?php

namespace App\Libraries;

/**
 * Gmail-aware email comparison used by Google Sign-In.
 *
 * The rest of the app stores and signs in with the exact address in the
 * users table. Google can return the same mailbox with different dots or a
 * +tag, so the identity lookup falls back to Gmail's canonical mailbox form
 * (lowercase, dots removed, +tag removed). The stored address is never
 * rewritten by this class.
 */
final class GoogleEmail
{
    public static function normalize(string $email): string
    {
        return strtolower(trim($email));
    }

    /**
     * Canonical mailbox form for duplicate/login matching. Non-Gmail
     * addresses are only lowercased and trimmed.
     */
    public static function canonical(string $email): string
    {
        $email = self::normalize($email);

        if (! str_contains($email, '@')) {
            return $email;
        }

        [$local, $domain] = explode('@', $email, 2);

        if ($domain === 'googlemail.com') {
            $domain = 'gmail.com';
        }

        if ($domain !== 'gmail.com') {
            return $email;
        }

        $local = explode('+', $local, 2)[0];
        $local = str_replace('.', '', $local);

        return $local === '' ? $email : $local . '@gmail.com';
    }

    public static function sameMailbox(string $left, string $right): bool
    {
        return self::canonical($left) === self::canonical($right);
    }

    /**
     * The app's account policy is Gmail-only. This checks the address that
     * will be used for the app session (the users-table address).
     */
    public static function isGmailAddress(string $email): bool
    {
        return str_ends_with(self::normalize($email), '@gmail.com');
    }

    /**
     * Google may return a @googlemail.com alias. Both domains belong to the
     * same mailbox, but the app only stores @gmail.com addresses.
     */
    public static function isGoogleMailbox(string $email): bool
    {
        $email = self::normalize($email);

        return str_ends_with($email, '@gmail.com') || str_ends_with($email, '@googlemail.com');
    }
}
