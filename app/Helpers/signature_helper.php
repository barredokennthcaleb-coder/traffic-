<?php

/**
 * Account-level e-signature shared by every printable document.
 *
 * A user registers their signature once; the citation form, the report
 * sign-off and the Official Receipt all read it from here instead of asking
 * the same person to draw it again on each screen.
 */

if (! function_exists('app_user_signature')) {
    /**
     * The e-signature data URL saved on a user account, or '' when none is set.
     */
    function app_user_signature(?int $userId = null): string
    {
        $userId = $userId ?? (int) (session()->get('id') ?? 0);

        if ($userId <= 0) {
            return '';
        }

        try {
            $db = \Config\Database::connect();

            if (! $db->fieldExists('signature_image', 'users')) {
                return '';
            }

            $row = $db->table('users')
                ->select('signature_image')
                ->where('id', $userId)
                ->get()
                ->getRowArray();
        } catch (\Throwable $e) {
            // A missing/restored schema must never break a print preview.
            return '';
        }

        return trim((string) ($row['signature_image'] ?? ''));
    }
}

if (! function_exists('app_is_signature_data_url')) {
    /**
     * Only an image data URL produced by a signature pad or image uploader may
     * be stored, never arbitrary posted markup.
     */
    function app_is_signature_data_url(string $value, int $maxBytes = 5000000): bool
    {
        return $value !== ''
            && strlen($value) <= $maxBytes
            && preg_match('/^data:image\/(?:png|jpeg|webp);base64,[A-Za-z0-9+\/=\s]+$/', $value) === 1;
    }
}
