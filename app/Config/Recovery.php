<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Limits for the public "request a recovery code" form.
 *
 * The limits are applied only after the submitted address matches an active
 * account, so a typo or a duplicate submission cannot silently burn a legit
 * user's budget. Unknown addresses are covered by the looser probe limit.
 *
 * Every value can be overridden from .env with the `recovery.` prefix, e.g.:
 *
 *     recovery.ipLimit = 40
 *     recovery.emailLimit = 5
 *     recovery.cooldownSeconds = 30
 *
 * Raising a limit is safe when email delivery and CAPTCHA/network controls are
 * in place. Setting a very high number effectively disables that bucket.
 */
class Recovery extends BaseConfig
{
    /** New requests accepted from one IP address inside one window. */
    public int $ipLimit = 20;

    /** Per-IP window in seconds (default: one hour). */
    public int $ipWindow = 3600;

    /** New requests accepted for one email address inside one window. */
    public int $emailLimit = 3;

    /** Per-email window in seconds (default: thirty minutes). */
    public int $emailWindow = 1800;

    /** Hard daily ceiling for one email address. */
    public int $emailDailyLimit = 5;

    /** Per-email daily window in seconds (default: one day). */
    public int $emailDailyWindow = 86400;

    /** Requests for the same email from the same IP inside one window. */
    public int $pairLimit = 5;

    /** Per email + IP window in seconds (default: one hour). */
    public int $pairWindow = 3600;

    /**
     * Minimum seconds between two accepted requests for the same email + IP.
     * This is the "please wait a moment" guard, not a security lockout.
     */
    public int $cooldownSeconds = 60;

    /**
     * Budget for malformed or unregistered addresses. Kept separate so honest
     * typos do not consume the real account's budget.
     */
    public int $probeLimit = 15;

    /** Per-IP probe window in seconds (default: one hour). */
    public int $probeWindow = 3600;

    /**
     * Multiplier applied to every limit while ENVIRONMENT is "development".
     * Localhost and LAN testing would otherwise exhaust a realistic budget.
     */
    public int $developmentMultiplier = 3;

    /** How long the browser may display its last submission status. */
    public int $statusTtlSeconds = 3600;

    /**
     * Show the detailed pending/approved/declined card to the browser that
     * submitted the request.
     *
     * Disabled by default: a visitor can submit any guessed address, so the
     * detailed card can confirm whether an account exists. The generic
     * "request received" and "last submission" notices are always shown.
     * Enable only on a trusted intranet where enumeration is acceptable.
     */
    public bool $showRequestStatus = false;
}
