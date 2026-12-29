<?php

declare(strict_types=1);

namespace INTERMediator\FileMakerServer\RESTAPI\SessionCache;

/**
 * Optional interface for session caches that can hold a short login lock.
 *
 * When the cache slot is empty, the library logs in to FileMaker and stores the
 * new token. Without a lock, every PHP process that finds the slot empty at the
 * same moment logs in, so a burst of requests on a cold cache creates a session
 * for each of them, and all but the last stored are logged out when their
 * requests end. A session cache that implements this interface lets one process
 * per slot log in while the others wait briefly for the token it stores.
 *
 * The lock is only an optimization, never needed for correctness: the library
 * waits 6 seconds at most, then logs in without the lock.
 *
 * Implement this interface on a class that also implements
 * {@see SessionCacheInterface}, usually by extending {@see AbstractSessionCache}.
 * The lock applies to the current cache key, as set by
 * {@see SessionCacheInterface::setKey()}, so each slot of the pool has its own lock.
 *
 * @see ApcuSessionCache for an example implementation using APCu.
 */
interface LoginLockInterface
{
    /**
     * Tries to take the login lock for the current key, without waiting.
     *
     * Taking the lock must be atomic, so that only one process can hold it. The lock
     * must also expire by itself after a few seconds, well within the 6 seconds the
     * library waits, so that if a process dies while holding it, a waiting process can
     * take it over.
     *
     * @return bool False if another process holds the lock. True if this process now
     *              holds it, or if the caller is to log in without it: when the lock
     *              cannot be stored, or for a moment after a login failed (see
     *              {@see releaseLoginLock()}).
     */
    public function acquireLoginLock(): bool;

    /**
     * Releases the login lock taken by {@see acquireLoginLock()}.
     *
     * Must not release a lock that expired and was then taken by another process. If the
     * cache cannot rule that out, it may leave the lock to expire by itself instead.
     * Called by the library only after storing the new token, or after failing to get or
     * store one.
     *
     * When the login failed, or its token could not be stored, the cache should let processes
     * log in without the lock for a moment, about a second, by having
     * {@see acquireLoginLock()} return true without taking it, even if another process has
     * taken the lock since. Otherwise, while FileMaker rejects logins or cannot be reached, the
     * waiting processes would each take the lock in turn and retry the failing login one
     * after another, so that requests fail only after seconds instead of at once.
     *
     * @param bool $loginFailed Whether the login failed, or its token could not be stored.
     */
    public function releaseLoginLock(bool $loginFailed = false): void;
}
