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
 * little database work are barely slowed by sharing a session, but when every
 * PHP process shares a single cached token, requests with slow finds wait for
 * each other, however many PHP processes are running. By default the cache
 * holds a single shared session. With a pool size greater than 1, the cache
 * keeps a pool of slots instead, each holding one shared session: each PHP
 * process uses the slot given by its process ID modulo the pool size, so
 * requests in different slots can run their database work in parallel, and
 * processes that share a slot take turns on its session.
 *
 * The pool only spreads requests across PHP processes, because the slot comes
 * from the process ID when the cache is constructed. It gives no parallelism
 * on servers that handle every request in a single process, such as PHP's
 * built-in web server, or in threads of one process, such as FrankenPHP, or
 * Apache with a threaded MPM and thread-safe PHP: all their requests share one
 * process ID, and so one slot. Processes forked after the cache was
 * constructed also keep the slot of the process that constructed it. Pooling
 * suits servers that run requests in separate processes, such as PHP-FPM or
 * Apache's prefork MPM with mod_php.
 *
 * The pool size is not a hard limit on Data API sessions. The cache is not
 * locked, so processes that find a slot empty at the same moment each log in.
 * The last token stored becomes the slot's session, and the others are logged
 * out when their requests end.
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
     *                      work in FileMaker at the same time. Not a hard limit: processes
     *                      that find a slot empty at the same moment each log in,
     *                      briefly creating extra sessions. Defaults to 1, a single
     *                      shared session. A larger pool only helps on servers that
     *                      run requests in separate PHP processes; see the class
     *                      description. Keep it modest: parallel sessions share the
     *                      server's capacity, so each added session speeds up slow
     *                      operations less, and every parallel request also competes
     *                      with other FileMaker users.
     * @throws InvalidArgumentException If $poolSize is less than 1.
     */
    public function __construct(int $defaultTtl = 840, int $poolSize = 1)
    {
        if ($poolSize < 1) {
            throw new InvalidArgumentException("The session pool size must be at least 1.");
        }
        $this->ttl = $defaultTtl;
        if ($poolSize > 1) {
            $pid = getmypid();
            $this->slot = $pid === false ? random_int(0, $poolSize - 1) : $pid % $poolSize;
        }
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
