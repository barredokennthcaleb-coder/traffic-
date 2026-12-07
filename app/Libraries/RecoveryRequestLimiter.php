<?php

namespace App\Libraries;

use CodeIgniter\Cache\CacheInterface;
use Config\Recovery;
use Throwable;

/**
 * Fair, configurable limiter for the public recovery-request form.
 *
 * Why not the framework throttler alone: its token bucket cannot explain how
 * long a blocked visitor must wait, and the controller used to charge the
 * bucket before checking whether the address even matched an account. A typo
 * or a duplicate submit therefore locked real users out.
 *
 * This limiter keeps separate fixed-window counters for:
 *
 *   - email + IP (the tightest, "stop hammering one account")
 *   - email       (a single account)
 *   - email/day   (a hard daily ceiling)
 *   - IP          (shared NAT/proxy headroom)
 *
 * Unknown or malformed addresses are charged to a looser IP "probe" bucket
 * instead, so they never consume a registered user's budget. The decision
 * includes `retry_after` so the page can show a real countdown instead of the
 * old dead-end generic response.
 */
class RecoveryRequestLimiter
{
    public const SCOPE_IP        = 'ip';
    public const SCOPE_EMAIL     = 'email';
    public const SCOPE_EMAIL_DAY = 'email-day';
    public const SCOPE_PAIR      = 'pair';
    public const SCOPE_PROBE     = 'probe';
    public const SCOPE_COOLDOWN  = 'cooldown';

    private const CACHE_PREFIX = 'recovery-limit-';

    private Recovery $config;

    private CacheInterface $cache;

    public function __construct(?Recovery $config = null, ?CacheInterface $cache = null)
    {
        $this->config = $config ?? config('Recovery');
        $this->cache  = $cache ?? service('cache');
    }

    /**
     * Check every bucket and the per-address cooldown, then charge the
     * buckets only when the whole request is allowed. A rejected request
     * therefore cannot make the next honest attempt worse.
     *
     * @return array{allowed:bool, reason:string, retry_after:int, retry_at:int, message:string}
     */
    public function evaluate(string $email, string $ip): array
    {
        $email  = strtolower(trim($email));
        $ip     = trim($ip);
        $pairId = $email . '|' . $ip;

        $checks = [
            [
                'scope'   => self::SCOPE_PAIR,
                'id'      => $pairId,
                'limit'   => $this->config->pairLimit,
                'window'  => $this->config->pairWindow,
                'message' => 'Too many recovery requests for this address from this network.',
            ],
            [
                'scope'   => self::SCOPE_EMAIL,
                'id'      => $email,
                'limit'   => $this->config->emailLimit,
                'window'  => $this->config->emailWindow,
                'message' => 'Too many recovery requests for this address.',
            ],
            [
                'scope'   => self::SCOPE_EMAIL_DAY,
                'id'      => $email,
                'limit'   => $this->config->emailDailyLimit,
                'window'  => $this->config->emailDailyWindow,
                'message' => 'This address has reached its daily recovery limit.',
            ],
            [
                'scope'   => self::SCOPE_IP,
                'id'      => $ip,
                'limit'   => $this->config->ipLimit,
                'window'  => $this->config->ipWindow,
                'message' => 'Too many recovery requests were sent from this network.',
            ],
        ];

        $blocked = $this->firstBlocked($checks);

        if ($blocked !== null) {
            return $blocked;
        }

        $cooldown = $this->cooldownDecision($pairId);

        if ($cooldown !== null) {
            return $cooldown;
        }

        foreach ($checks as $check) {
            $this->increment($check['scope'], $check['id'], $check['window']);
        }

        $this->rememberCooldown($pairId);

        return $this->allowed();
    }

    /**
     * Charge one attempt against the loose IP bucket used for malformed or
     * unknown addresses. These attempts never touch a real account's budget.
     *
     * @return array{allowed:bool, reason:string, retry_after:int, retry_at:int, message:string}
     */
    public function probe(string $ip): array
    {
        $ip     = trim($ip);
        $limit  = $this->effectiveLimit($this->config->probeLimit);
        $window = max(1, $this->config->probeWindow);
        $bucket = $this->bucket(self::SCOPE_PROBE, $ip, $window);

        if ($bucket['count'] >= $limit) {
            $retry = max(1, $bucket['reset_at'] - time());

            return [
                'allowed'     => false,
                'reason'      => self::SCOPE_PROBE,
                'retry_after' => $retry,
                'retry_at'    => time() + $retry,
                'message'     => 'Too many recovery attempts were sent from this network.',
            ];
        }

        $this->increment(self::SCOPE_PROBE, $ip, $window);

        return $this->allowed();
    }

    /**
     * Remove every counter for one email + IP pair. Used by tests and by an
     * administrator who has just resolved a stuck request.
     */
    public function clear(string $email, string $ip): void
    {
        $email = strtolower(trim($email));
        $ip    = trim($ip);

        foreach ([
            [self::SCOPE_PAIR, $email . '|' . $ip],
            [self::SCOPE_EMAIL, $email],
            [self::SCOPE_EMAIL_DAY, $email],
            [self::SCOPE_IP, $ip],
            [self::SCOPE_PROBE, $ip],
            [self::SCOPE_COOLDOWN, $email . '|' . $ip],
        ] as [$scope, $identifier]) {
            $this->cache->delete($this->cacheKey($scope, $identifier));
        }
    }

    /**
     * Cache key helper kept public so operators and tests can inspect or
     * expire one specific counter without guessing the hash.
     */
    public function cacheKey(string $scope, string $identifier): string
    {
        return self::CACHE_PREFIX . $scope . '-' . md5(strtolower(trim($identifier)));
    }

    /**
     * @param list<array{scope:string, id:string, limit:int, window:int, message:string}> $checks
     *
     * @return array{allowed:false, reason:string, retry_after:int, retry_at:int, message:string}|null
     */
    private function firstBlocked(array $checks): ?array
    {
        $now     = time();
        $blocked = null;

        foreach ($checks as $check) {
            $limit  = $this->effectiveLimit($check['limit']);
            $bucket = $this->bucket($check['scope'], $check['id'], $check['window']);

            if ($bucket['count'] < $limit) {
                continue;
            }

            $retry = max(1, $bucket['reset_at'] - $now);

            // Prefer the shortest wait: that is the first bucket the visitor
            // can actually recover from.
            if ($blocked === null || $retry < $blocked['retry_after']) {
                $blocked = [
                    'allowed'     => false,
                    'reason'      => $check['scope'],
                    'retry_after' => $retry,
                    'retry_at'    => $now + $retry,
                    'message'     => $check['message'],
                ];
            }
        }

        return $blocked;
    }

    /**
     * @return array{allowed:false, reason:string, retry_after:int, retry_at:int, message:string}|null
     */
    private function cooldownDecision(string $pairId): ?array
    {
        $seconds = max(0, $this->config->cooldownSeconds);

        if ($seconds === 0) {
            return null;
        }

        $last = $this->cache->get($this->cacheKey(self::SCOPE_COOLDOWN, $pairId));

        if (! is_numeric($last)) {
            return null;
        }

        $elapsed = time() - (int) $last;

        if ($elapsed >= $seconds) {
            return null;
        }

        $retry = max(1, $seconds - $elapsed);

        return [
            'allowed'     => false,
            'reason'      => self::SCOPE_COOLDOWN,
            'retry_after' => $retry,
            'retry_at'    => time() + $retry,
            'message'     => 'Please wait a moment before requesting another code for this address.',
        ];
    }

    private function rememberCooldown(string $pairId): void
    {
        $seconds = max(1, $this->config->cooldownSeconds);

        $this->cache->save($this->cacheKey(self::SCOPE_COOLDOWN, $pairId), time(), $seconds);
    }

    /**
     * @return array{count:int, reset_at:int}
     */
    private function bucket(string $scope, string $identifier, int $window): array
    {
        $now  = time();
        $data = $this->cache->get($this->cacheKey($scope, $identifier));

        if (
            is_array($data)
            && isset($data['count'], $data['reset_at'])
            && (int) $data['reset_at'] > $now
        ) {
            return [
                'count'    => (int) $data['count'],
                'reset_at' => (int) $data['reset_at'],
            ];
        }

        return ['count' => 0, 'reset_at' => $now + max(1, $window)];
    }

    /**
     * @return array{count:int, reset_at:int}
     */
    private function increment(string $scope, string $identifier, int $window): array
    {
        $bucket = $this->bucket($scope, $identifier, $window);
        $bucket['count']++;

        try {
            $this->cache->save(
                $this->cacheKey($scope, $identifier),
                $bucket,
                max(1, $bucket['reset_at'] - time())
            );
        } catch (Throwable $e) {
            log_message('error', 'Recovery request limiter could not save the {scope} counter: {message}', [
                'scope'   => $scope,
                'message' => $e->getMessage(),
            ]);
        }

        return $bucket;
    }

    private function effectiveLimit(int $limit): int
    {
        $limit = max(1, $limit);

        if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
            $multiplier = max(1.0, (float) $this->config->developmentMultiplier);
            $limit      = (int) ceil($limit * $multiplier);
        }

        return $limit;
    }

    /**
     * @return array{allowed:true, reason:string, retry_after:int, retry_at:int, message:string}
     */
    private function allowed(): array
    {
        return [
            'allowed'     => true,
            'reason'      => 'ok',
            'retry_after' => 0,
            'retry_at'    => 0,
            'message'     => '',
        ];
    }
}
