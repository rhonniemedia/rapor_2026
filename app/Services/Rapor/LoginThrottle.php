<?php

namespace App\Services\Rapor;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Login rate limiting shared by LoginController (apply) and UserController (admin unblock).
 *
 *  - 5 failed attempts for one login_id on one IP -> that login_id is blocked on that IP
 *  - 60 failed attempts from one IP (any login_id) -> that IP is blocked
 *  - a block lasts 1 hour counted from the LAST attempt (see EXTEND_BLOCK_ON_ATTEMPT)
 *
 * Lock keys are hashes of "login_id|ip", so an admin cannot rebuild them from a user row.
 * Therefore every failed attempt of an EXISTING account is registered in an index per user id,
 * which lets the admin list and clear the blocks of that account.
 */
class LoginThrottle
{
    public const MAX_USER_ATTEMPTS = 5;
    public const MAX_IP_ATTEMPTS = 60;
    public const BLOCK_SECONDS = 3600;

    /** true  = every attempt made while blocked restarts the 1 hour (counted from the last attempt).
     *  false = the block ends exactly 1 hour after it started. */
    public const EXTEND_BLOCK_ON_ATTEMPT = true;

    private const INDEX_PREFIX = 'login-block:index:';

    /** Cache keys used for one login attempt. */
    public function keys(string $loginId, string $ip): array
    {
        $user = hash('sha256', Str::lower($loginId) . '|' . $ip);
        $ipHash = hash('sha256', $ip);

        return [
            'user_lock'    => 'login-lock:user:' . $user,
            'ip_lock'      => 'login-lock:ip:' . $ipHash,
            'user_counter' => 'login-fail:user:' . $user,
            'ip_counter'   => 'login-fail:ip:' . $ipHash,
        ];
    }

    public function isBlocked(array $keys): bool
    {
        return Cache::has($keys['user_lock']) || Cache::has($keys['ip_lock']);
    }

    public function isIpBlocked(array $keys): bool
    {
        return Cache::has($keys['ip_lock']);
    }

    /** Called for an attempt made while blocked: restart the 1 hour from now. */
    public function extendBlock(array $keys): void
    {
        if (! self::EXTEND_BLOCK_ON_ATTEMPT) {
            return;
        }

        foreach (['user_lock', 'ip_lock'] as $name) {
            if (Cache::has($keys[$name])) {
                $this->lock($keys[$name]);
            }
        }
    }

    /**
     * Count a failed attempt and start a block when a limit is reached.
     *
     * @return array{user: bool, ip: bool} which block was started by this attempt
     */
    public function recordFailure(array $keys, ?string $userId): array
    {
        RateLimiter::hit($keys['user_counter'], self::BLOCK_SECONDS);
        RateLimiter::hit($keys['ip_counter'], self::BLOCK_SECONDS);

        $blocked = ['user' => false, 'ip' => false];

        if (RateLimiter::tooManyAttempts($keys['user_counter'], self::MAX_USER_ATTEMPTS)) {
            $this->lock($keys['user_lock']);
            RateLimiter::clear($keys['user_counter']);
            $blocked['user'] = true;
        }

        if (RateLimiter::tooManyAttempts($keys['ip_counter'], self::MAX_IP_ATTEMPTS)) {
            $this->lock($keys['ip_lock']);
            RateLimiter::clear($keys['ip_counter']);
            $blocked['ip'] = true;
        }

        if ($userId !== null) {
            $this->register($userId, $keys);
        }

        return $blocked;
    }

    /** Successful login: reset only this account's counter (the IP counter keeps counting). */
    public function recordSuccess(array $keys): void
    {
        RateLimiter::clear($keys['user_counter']);
    }

    /** Ids (from $userIds) whose account is currently blocked, by account or by IP. */
    public function blockedUserIds(array $userIds): array
    {
        $blocked = [];

        foreach ($userIds as $userId) {
            foreach (Cache::get(self::INDEX_PREFIX . $userId, []) as $entry) {
                if ($this->entryIsBlocked($entry)) {
                    $blocked[] = (string) $userId;
                    break;
                }
            }
        }

        return $blocked;
    }

    /**
     * Admin action: clear every block and failed-attempt counter recorded for this account
     * (including the IP block of the IPs it was attempted from, otherwise the user still cannot log in).
     *
     * @return int number of blocks that were active
     */
    public function unblock(string $userId): int
    {
        $index = Cache::get(self::INDEX_PREFIX . $userId, []);
        $active = 0;

        foreach ($index as $entry) {
            if ($this->entryIsBlocked($entry)) {
                $active++;
            }

            Cache::forget($entry['user_lock']);
            Cache::forget($entry['ip_lock']);
            RateLimiter::clear($entry['user_counter']);
            RateLimiter::clear($entry['ip_counter']);
        }

        Cache::forget(self::INDEX_PREFIX . $userId);

        return $active;
    }

    private function lock(string $lockKey): void
    {
        Cache::put($lockKey, now()->addSeconds(self::BLOCK_SECONDS)->timestamp, self::BLOCK_SECONDS);
    }

    private function entryIsBlocked(array $entry): bool
    {
        return Cache::has($entry['user_lock']) || Cache::has($entry['ip_lock']);
    }

    private function register(string $userId, array $keys): void
    {
        $indexKey = self::INDEX_PREFIX . $userId;

        // Drop entries whose blocks have expired, then add/refresh this one.
        $index = array_filter(
            Cache::get($indexKey, []),
            fn(array $entry) => $this->entryIsBlocked($entry)
        );

        $index[$keys['user_lock']] = $keys;

        Cache::forever($indexKey, $index);
    }
}
