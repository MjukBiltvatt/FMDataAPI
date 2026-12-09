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
 * Sessions are kept in a pool so that requests from different PHP processes can
 * run their database work in FileMaker in parallel. See {@see AbstractSessionCache}
 * for details.
 *
 * When a slot is empty, a short login lock taken with apcu_add() lets one process
 * log in while the others in the slot wait for the token it stores, so a burst of
 * requests on a cold cache creates one session per slot. See {@see LoginLockInterface}.
 * The lock expires after a few seconds, and can be turned off with the $loginLock
 * constructor parameter. Other cache operations are not atomic, so
 * concurrent requests sharing the same cache key may occasionally still result in
 * redundant re-authentication against the FileMaker Server, for example when a
 * login takes longer than the lock lasts. This is considered an acceptable
 * trade-off given the constraints of the current implementation.
 *
 * @package INTERMediator\FileMakerServer\RESTAPI\SessionCache
 * @link https://github.com/msyk/FMDataAPI GitHub Repository
 * @version 38
 */
class ApcuSessionCache extends AbstractSessionCache implements LoginLockInterface
{
    /**
     * Seconds after which the login lock expires by itself. APCu checks expiry in whole
     * seconds, so the lock lasts between 3 and 4 seconds.
     */
    private const LOGIN_LOCK_TTL = 3;

    /**
     * Whether to take the login lock.
     */
    private bool $loginLock;

    /**
     * Value stored in the login lock while this process holds it, so that it releases only its own lock.
     */
    private string|null $loginLockOwner = null;

    /**
     * ApcuSessionCache constructor.
     * @param int $poolSize Number of cache slots, each holding one shared Data API
     *                      session. Defaults to 8. Use 1 for a single shared session.
     *                      See {@see AbstractSessionCache::__construct()}.
     * @param bool $loginLock Whether to take a short login lock when a slot is empty, so
     *                        that one process logs in while the others wait for its token.
     *                        Defaults to true. Set to false to log in without a lock, so
     *                        that every process that finds the slot empty logs in.
     *                        See {@see LoginLockInterface}.
     * @throws RuntimeException If APCu is not available.
     * @throws \InvalidArgumentException If $poolSize is less than 1.
     */
    public function __construct(int $poolSize = 8, bool $loginLock = true)
    {
        parent::__construct(poolSize: $poolSize);
        $this->loginLock = $loginLock;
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
     * The lock expires after a few seconds. If the lock is turned off, or APCu cannot store
     * it, for example because the cache is full, returns true so the caller logs in without
     * a lock rather than wait.
     *
     * @return bool False if another process holds the lock, true otherwise.
     */
    public function acquireLoginLock(): bool
    {
        if (!$this->loginLock) {
            return true;
        }
        $owner = bin2hex(random_bytes(8));
        if (apcu_add($this->loginLockKey(), $owner, self::LOGIN_LOCK_TTL)) {
            $this->loginLockOwner = $owner;
            return true;
        }
        return !apcu_exists($this->loginLockKey());
    }

    /**
     * Releases the login lock if this process still holds it.
     *
     * Leaves the lock alone if it expired and another process has taken it since, and also
     * if it is about to expire: APCu cannot check the owner and delete in one step, so the
     * lock is deleted only while it cannot expire, and be taken by another process, between
     * the check and the delete. A lock left alone expires within a second or so.
     */
    public function releaseLoginLock(): void
    {
        if ($this->loginLockOwner === null) {
            return;
        }
        $owner = $this->loginLockOwner;
        $this->loginLockOwner = null;
        // APCu expires an entry once time() passes its creation time plus its TTL, so this
        // leaves at least a second before the lock can expire.
        $info = apcu_key_info($this->loginLockKey());
        if (!is_array($info) || $info['creation_time'] + $info['ttl'] - time() < 1) {
            return;
        }
        $success = false;
        $value = apcu_fetch($this->loginLockKey(), $success);
        if ($success && $value === $owner) {
            apcu_delete($this->loginLockKey());
        }
    }

    private function loginLockKey(): string
    {
        return "{$this->key}_login_lock";
    }
}
