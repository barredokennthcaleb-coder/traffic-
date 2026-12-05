<?php

namespace App\Libraries;

use CodeIgniter\Config\Services;
use CodeIgniter\Encryption\EncrypterInterface;
use Config\Encryption as EncryptionConfig;
use Throwable;

/**
 * Small, deliberately narrow wrapper around CodeIgniter's encrypter.
 *
 * Email settings contain a Gmail App Password. It must never be stored in
 * plaintext or rendered back to the browser. This class base64-encodes the
 * ciphertext (so MySQL's text columns never receive invalid UTF-8) and falls
 * back to a key derived from the existing auth.masterRecoveryKey when the
 * application has no dedicated encryption.key yet.
 *
 * The fallback keeps the feature usable on an existing install, but a
 * dedicated encryption.key is still the recommended setup.
 */
class CredentialCipher
{
    private ?EncrypterInterface $encrypter = null;
    private bool $initialised = false;

    public function isReady(): bool
    {
        return $this->encrypter() !== null;
    }

    public function encrypt(string $plaintext): ?string
    {
        if ($plaintext === '') {
            return null;
        }

        $encrypter = $this->encrypter();

        if ($encrypter === null) {
            return null;
        }

        try {
            return $encrypter->encrypt($plaintext);
        } catch (Throwable $e) {
            // Never log the plaintext or the derived key.
            log_message('error', 'Could not encrypt an email delivery credential: {class}', [
                'class' => $e::class,
            ]);

            return null;
        }
    }

    public function decrypt(?string $ciphertext): ?string
    {
        $ciphertext = trim((string) $ciphertext);

        if ($ciphertext === '') {
            return null;
        }

        $encrypter = $this->encrypter();

        if ($encrypter === null) {
            return null;
        }

        try {
            $plain = $encrypter->decrypt($ciphertext);

            return is_string($plain) && $plain !== '' ? $plain : null;
        } catch (Throwable $e) {
            log_message('error', 'Could not decrypt an email delivery credential: {class}', [
                'class' => $e::class,
            ]);

            return null;
        }
    }

    private function encrypter(): ?EncrypterInterface
    {
        if ($this->initialised) {
            return $this->encrypter;
        }

        $this->initialised = true;

        try {
            $config = clone config(EncryptionConfig::class);

            // Base64 ciphertext is safe for a MySQL TEXT column and for
            // logging/debugging without accidentally writing raw binary.
            $config->rawData = false;

            if (trim((string) $config->key) === '') {
                $master = trim((string) env('auth.masterRecoveryKey'));

                if ($master === '') {
                    return null;
                }

                $config->key = hash_hkdf('sha256', $master, 32, 'traffic-email-delivery-v1');
            }

            $this->encrypter = Services::encrypter($config, false);
        } catch (Throwable $e) {
            log_message('error', 'Email delivery credential encryption is unavailable: {class}', [
                'class' => $e::class,
            ]);

            $this->encrypter = null;
        }

        return $this->encrypter;
    }
}
