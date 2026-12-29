<?php

declare(strict_types=1);

namespace INTERMediator\FileMakerServer\RESTAPI\SessionCache;

use RuntimeException;

/**
 * APCu-based session cache implementation.
 *
 * Caches FileMaker Data API session tokens using APCu, which stores data in
 * shared memory on the server. Note that depending on your setup APCu cache
 * may be shared across PHP processes on the same server, so cache keys must be
 * sufficiently unique to avoid collisions between different users and applications.
 *
 * Requires that the APCu extension is installed and enabled. See the
 * documentation here for more information: https://www.php.net/apcu
 *
 * As this cache stores sensitive FileMaker Data API session tokens, APCu is
 * only appropriate in environments where server memory access is properly
 * restricted.
 *
 * Sessions can be kept in a pool so that requests from different PHP processes
 * can run their database work in FileMaker in parallel. Requests handled in
 * threads of one process share a slot. See {@see AbstractSessionCache} for
 * details.
 *
 * When a slot is empty, a short login lock taken with apcu_add() lets one process
 * log in while the others in the slot wait for the token it stores, so a burst of
 * requests on a cold cache creates one session per slot. See {@see LoginLockInterface}.
 * The lock lasts 3 seconds unless released sooner, and can be turned off with the
 * $loginLock constructor parameter. When a login fails, or its token cannot be stored,
 * a marker lets processes log in without the lock for 1 second, so that while FileMaker
 * rejects logins or cannot be reached, requests don't retry the failing login one after
 * another. The marker has an entry of its own, so that it is also set when the login took
 * so long that another process has taken over the lock. The lock's value holds its owner and its expiry
 * time, so apcu_cas() can release it, or take it over once it has expired, only while
 * it still holds the value expected. It expires by the clock rather than by an APCu
 * TTL, so that apc.use_request_time does not affect it. Its APCu entry has the tokens'
 * TTL only so that the locks of keys no longer used are removed. Other cache
 * operations are not atomic, so concurrent requests sharing the same cache key may
 * occasionally still result in redundant re-authentication against the FileMaker
 * Server, for example when a login takes longer than the lock lasts. This is
 * considered an acceptable trade-off given the constraints of the current
 * implementation.
 *
 * @package INTERMediator\FileMakerServer\RESTAPI\SessionCache
 * @link https://github.com/msyk/FMDataAPI GitHub Repository
 * @version 38
 */
class ApcuSessionCache extends AbstractSessionCache implements LoginLockInterface
{
    /**
     * Milliseconds after which the login lock expires, if its holder has not released it.
     */
    private const LOGIN_LOCK_MS = 3000;

    /**
     * Milliseconds after a failed login during which processes log in without the lock.
     */
    private const LOGIN_FAILED_MS = 1000;

    /**
     * Whether to take the login lock.
     */
    private bool $loginLock;

    /**
     * Value of the login lock while this process holds it: the lock's expiry time in
     * milliseconds times 1000, plus a random number below 1000. A released lock holds 0.
     */
    private int|null $loginLockOwner = null;

    /**
     * ApcuSessionCache constructor.
     * @param int $poolSize Number of cache slots, each holding one shared Data API
     *                      session. Defaults to 1, a single shared session. If your
     *                      web server runs requests in separate PHP processes, such
     *                      as PHP-FPM, a larger pool, such as 8, is recommended.
     *                      See {@see AbstractSessionCache::__construct()}.
     * @param bool $loginLock Whether to take a short login lock when a slot is empty, so
     *                        that one process logs in while the others wait for its token.
     *                        Defaults to true. Set to false to log in without a lock, so
     *                        that every process that finds the slot empty logs in. The lock
     *                        needs 64-bit integers, so 32-bit PHP always logs in without it.
     *                        See {@see LoginLockInterface}.
     * @throws RuntimeException If APCu is not available.
     * @throws \InvalidArgumentException If $poolSize is less than 1.
     */
    public function __construct(int $poolSize = 1, bool $loginLock = true)
    {
        parent::__construct(poolSize: $poolSize);
        // PHP_INT_SIZE is the size of an int in bytes: 8 on 64-bit PHP, 4 on 32-bit PHP. The lock's
        // value, its expiry time in milliseconds times 1000, needs about 51 bits, and apcu_cas()
        // works only on ints, so 32-bit PHP logs in without the lock.
        $this->loginLock = $loginLock && PHP_INT_SIZE >= 8;
        if (!function_exists('apcu_enabled') || !apcu_enabled()) {
            throw new RuntimeException("APCu is required to use ApcuSessionCache.");
        }
    }

    /**
     * Retrieves the cached FileMaker Data API session token for the current session.
     *
     * @return string|null The cached session token, or null if no token exists
     *                     for the current key.
     */
    public function get(): string|null
    {
        $success = false;
        $value = apcu_fetch($this->key, $success);
        return $success && is_string($value) ? $value : null;
    }

    /**
     * Persists a FileMaker Data API session token in APCu.
     *
     * @param string $value The FileMaker Data API session token to store.
     *                      This is a sensitive credential and must be treated as such.
     * @return bool True on success, false on failure.
     */
    public function set(string $value): bool
    {
        return apcu_store($this->key, $value, $this->ttl);
    }

    /**
     * Deletes the cached FileMaker Data API session token.
     *
     * Returns false both when the key does not exist and when deletion fails.
     *
     * @return bool True on success, false if the key did not exist or deletion failed.
     */
    public function delete(): bool
    {
        return apcu_delete($this->key);
    }

    /**
     * Tries to take the login lock for the current key with apcu_add(), without waiting.
     *
     * Takes over a lock that was released or has expired with apcu_cas(), so that only one
     * waiting process gets it. If the lock is turned off, or APCu cannot store it, for
     * example because the cache is full, returns true so the caller logs in without a lock
     * rather than wait.
     *
     * @return bool False if another process holds the lock, true otherwise.
     */
    public function acquireLoginLock(): bool
    {
        if (!$this->loginLock) {
            return true;
        }
        $key = $this->loginLockKey();
        $now = (int)floor(microtime(true) * 1000);
        if ((int)apcu_fetch($this->loginFailedKey()) > $now) {
            // A login failed a moment ago: log in without the lock until the marker expires,
            // so that requests don't retry the failing login one after another.
            return true;
        }
        $owner = ($now + self::LOGIN_LOCK_MS) * 1000 + random_int(0, 999);
        // The expiry time in the value decides when the lock expires. The tokens' TTL only
        // removes the entry once the key is no longer used; apcu_add() then creates it again.
        if (apcu_add($key, $owner, $this->ttl)) {
            $this->loginLockOwner = $owner;
            return true;
        }
        $success = false;
        $current = apcu_fetch($key, $success);
        if (!$success) {
            // The lock was cleared since apcu_add() failed, or APCu cannot store it.
            if (apcu_add($key, $owner, $this->ttl)) {
                $this->loginLockOwner = $owner;
                return true;
            }
            return !apcu_exists($key);
        }
        if (!is_int($current)) {
            return false;
        }
        if (intdiv($current, 1000) > $now) {
            return false;
        }
        if (apcu_cas($key, $current, $owner)) {
            $this->loginLockOwner = $owner;
            return true;
        }
        return false; // Another process took it over first.
    }

    /**
     * Releases the login lock if this process still holds it.
     *
     * apcu_cas() replaces the lock's value only if it is still this process's value, so a
     * lock that expired and was then taken by another process is left alone. After a
     * failed login, a marker first lets processes log in without the lock for a moment,
     * whether or not this process still holds the lock.
     *
     * @param bool $loginFailed Whether the login failed, or its token could not be stored.
     */
    public function releaseLoginLock(bool $loginFailed = false): void
    {
        if ($loginFailed && $this->loginLock) {
            $until = (int)floor(microtime(true) * 1000) + self::LOGIN_FAILED_MS;
            apcu_store($this->loginFailedKey(), $until, $this->ttl);
        }
        if ($this->loginLockOwner === null) {
            return;
        }
        apcu_cas($this->loginLockKey(), $this->loginLockOwner, 0);
        $this->loginLockOwner = null;
    }

    private function loginLockKey(): string
    {
        return "{$this->key}_login_lock";
    }

    private function loginFailedKey(): string
    {
        return "{$this->key}_login_failed";
    }
}
