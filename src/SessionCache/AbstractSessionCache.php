<?php

declare(strict_types=1);

namespace INTERMediator\FileMakerServer\RESTAPI\SessionCache;

use InvalidArgumentException;

/**
 * Base class for session cache implementations.
 *
 * Provides the cache key and TTL to concrete implementations, both of which
 * are managed internally by the library. The cache key and TTL will not change
 * during a single PHP request.
 *
 * FileMaker Server accepts several calls on one Data API session at once, but
 * runs the session's database work, such as finds, one at a time. Calls that do
 * little database work are barely slowed by sharing a session, but if every PHP
 * process shared a single cached token, requests with slow finds would wait for
 * each other, however many PHP processes are running. To avoid that, the cache
 * can keep a pool of slots, each holding one shared session: each PHP process
 * uses the slot given by its process ID, so requests in different slots can run
 * their database work in parallel, and processes that share a slot take turns
 * on its session. The pool size defaults to 1, a single shared session.
 *
 * The pool spreads requests only across PHP processes, because each cache
 * object takes its slot from the process ID when it is constructed, and a
 * process forked after that keeps the object's slot. Requests handled in
 * threads of one process share a slot: a server that runs every request in
 * one process, such as FrankenPHP, gains nothing from the pool, and Apache's
 * worker or event MPM with thread-safe PHP gains only across its child
 * processes. Servers whose processes each handle one request at a time, such
 * as PHP-FPM, Apache's prefork MPM with mod_php, or PHP's built-in server with
 * PHP_CLI_SERVER_WORKERS, gain the most.
 *
 * The pool size is not a hard limit on Data API sessions. Without a lock,
 * processes that find a slot empty at the same moment each log in. The last
 * token stored becomes the slot's session, and the others are logged out when
 * their requests end. A cache that also implements {@see LoginLockInterface},
 * as {@see ApcuSessionCache} does by default, lets one process per slot log in
 * while the others wait briefly for its token, so a burst of requests on a cold
 * cache creates about one session per slot. Extra sessions can then still
 * appear, for example when a login takes longer than the lock lasts.
 *
 * As this cache stores FileMaker Data API session tokens, which are sensitive
 * credentials granting full API access on behalf of the authenticated user,
 * implementors must ensure that the underlying cache storage is secure and
 * not accessible to unauthorized parties.
 *
 * To provide a custom cache backend, extend this class and implement
 * {@see SessionCacheInterface::get()}, {@see SessionCacheInterface::set()},
 * and {@see SessionCacheInterface::delete()}, using {@see self::$key}
 * and {@see self::$ttl} in your implementations.
 *
 * @see ApcuSessionCache for an example implementation using APCu.
 * @see SessionCacheInterface for an alternative way to implement session caching without
 * extending this class.
 */
abstract class AbstractSessionCache implements SessionCacheInterface
{
    /**
     * The cache key for the current session.
     *
     * Always set by the library via {@see SessionCacheInterface::setKey()} before any cache
     * operation is performed. Includes the pool slot when the pool size is greater than 1.
     * Will not change during a single PHP request.
     * Implementing classes should use this property directly in their
     * {@see SessionCacheInterface::get()}, {@see SessionCacheInterface::set()},
     * and {@see SessionCacheInterface::delete()} implementations.
     */
    protected string $key;

    /**
     * The time-to-live in seconds for cached session tokens.
     *
     * Set by the library via {@see SessionCacheInterface::setTtl()} before any cache operation
     * is performed, defaulting to the value provided at construction time.
     * Will not change during a single PHP request. Implementing classes should
     * use this property directly in their {@see SessionCacheInterface::set()} implementation.
     *
     */
    protected int $ttl;

    /**
     * The pool slot used by this PHP process, or null for a single shared session.
     */
    private int|null $slot = null;

    /**
     * @param int $defaultTtl Default time-to-live in seconds for cached session tokens.
     *                        Defaults to 840 seconds (14 minutes), reflecting the
     *                        default FileMaker Data API session timeout. Adjust this
     *                        value if your FileMaker Server is configured with a
     *                        different session timeout.
     * @param int $poolSize Number of cache slots, each holding one shared Data API
     *                      session, and so about how many requests can run database
     *                      work in FileMaker at the same time. Not a hard limit: unless the
     *                      cache takes a login lock ({@see LoginLockInterface}), processes
     *                      that find a slot empty at the same moment each log in,
     *                      briefly creating extra sessions. Defaults to 1, a single
     *                      shared session, as in earlier versions. If your web
     *                      server runs requests in separate PHP processes, such as
     *                      PHP-FPM, a larger pool, such as 8, is recommended, so that
     *                      requests with slow finds don't wait for each other; see
     *                      the class description for the servers where it helps.
     *                      Keep it modest: parallel sessions share the server's
     *                      capacity, so each added session speeds up slow
     *                      operations less, and every parallel request also
     *                      competes with other FileMaker users.
     * @throws InvalidArgumentException If $poolSize is less than 1.
     */
    public function __construct(int $defaultTtl = 840, int $poolSize = 1)
    {
        if ($poolSize < 1) {
            throw new InvalidArgumentException("The session pool size must be at least 1.");
        }
        $this->ttl = $defaultTtl;
        if ($poolSize > 1) {
            // PHP removes the functions listed in disable_functions, so calling a disabled
            // getmypid() would throw an Error.
            $pid = function_exists('getmypid') ? getmypid() : false;
            $this->slot = $pid === false
                ? random_int(0, $poolSize - 1)
                : self::slotForProcess($pid, $poolSize, PHP_OS_FAMILY);
        }
    }

    /**
     * Returns the pool slot for a process ID.
     *
     * Consecutive process IDs, as PHP-FPM workers often have, get different slots. Windows
     * process IDs are multiples of 4, so they are divided by 4 first: otherwise a pool of 4
     * would use only one slot, and a pool of 8 only two.
     */
    private static function slotForProcess(int $pid, int $poolSize, string $osFamily): int
    {
        return ($osFamily === 'Windows' ? intdiv($pid, 4) : $pid) % $poolSize;
    }

    final public function setKey(string $key): void
    {
        $this->key = $this->slot === null ? $key : "{$key}_$this->slot";
    }

    final public function setTtl(int $ttl): void
    {
        $this->ttl = $ttl;
    }
}
