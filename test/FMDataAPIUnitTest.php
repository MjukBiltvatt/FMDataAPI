<?php
/**
 * Created by PhpStorm.
 * User: msyk
 * Date: 2018/07/29
 * Time: 2:02
 */

namespace INTERMediator\FileMakerServer\RESTAPI;

use \PHPUnit\Framework\TestCase;
use Exception;

class FMDataAPIUnitTest extends TestCase
{
    private $fmdataapi;

    public function setUp(): void
    {
        $this->fmdataapi = new FMDataAPI("TestDB", "web", null,
            "localhost", "443", "https", null, true);
    }

    public function test_initializeObjects()
    {
        $this->assertNotNull($this->fmdataapi, 'FMDataAPI class must be instanticate.');
        $this->assertEquals($this->fmdataapi->errorCode(), -1, 'It must be no error before calling.');
        $this->assertEquals($this->fmdataapi->errorMessage(), "", 'It must be no error before calling.');
        $this->assertEquals($this->fmdataapi->httpStatus(), 0, 'It must be no status before calling.');
    }

    public function test_Query()
    {
        $result = $this->fmdataapi->person_layout->query();
        $this->assertNotNull($result, 'Returned something.');
        $this->assertEquals($result->count(), 3, 'Checking the record number.');
        $this->assertEquals($result->getTargetTable(), 'person_to', 'Checking the table occurrence name.');
        $this->assertEquals($result->getTotalCount(), 3, 'Checking the total record number.');
        $this->assertEquals($result->getFoundCount(), 3, 'Checking the found record number.');
        $this->assertEquals($result->getReturnedCount(), 3, 'Checking the returned record number.');
        $this->assertEquals($result->getPortalNames(), ['Contact', 'History'], 'The query result returns portal names.');

        $counter = 0;
        foreach ($result as $record) {
            $contacts = $record->Contact;
            if ($counter === 0) {
                $this->assertEquals($record->id, 1, 'Field value has to match with defined value.');
                $this->assertEquals($record->name, 'Masayuki Nii', 'Field value has to match with defined value.');
                $this->assertEquals($record->mail, 'msyk@msyk.net', 'Field value has to match with defined value.');

                $this->assertEquals($record->getModId(), 6, 'It has ModID.');
                $this->assertEquals($record->getRecordId(), 1, 'It has RecordID.');
                $pcounter = 0;
                $this->assertEquals($contacts->count(), 3, 'Checking the record number.');
                $this->assertEquals($contacts->getTargetTable(), 'contact_to', 'Checking the table occurrence name.');
                $this->assertNull($contacts->getTotalCount(), 'Checking NULL as the total record number.');
                $this->assertEquals($contacts->getFoundCount(), 3, 'Checking the found record number.');
                $this->assertEquals($contacts->getReturnedCount(), 3, 'Checking the returned record number.');

                foreach ($contacts as $item) {
                    $item->setPortalName("contact_to");
                    if ($pcounter === 0) {
                        $this->assertEquals($item->field("datetime"), '12/01/2009 15:23:00', 'Portal field value has to match with defined value.');
                    } else if ($pcounter === 1) {
                        $this->assertEquals($item->field("datetime"), '12/02/2009 15:23:00', 'Portal field value has to match with defined value.');
                    } else if ($pcounter === 2) {
                        $this->assertEquals($item->field("datetime"), '12/03/2009 15:23:00', 'Portal field value has to match with defined value.');
                    }
                    $pcounter += 1;
                }
                $this->assertEquals($pcounter, 3, 'Cheking the record number in portal.');
            } else if ($counter === 1) {
                $this->assertEquals($record->id, 2, '');
                $this->assertEquals($record->name, 'Someone', 'Field value has to match with defined value.');
                $this->assertEquals($record->mail, 'msyk@msyk.net', 'Field value has to match with defined value.');
                $pcounter = 0;
                $this->assertEquals($contacts->count(), 2, 'Checking the record number.');
                foreach ($contacts as $item) {
                    if ($pcounter === 0) {
                        $this->assertEquals($item->field("datetime", "contact_to"), '12/04/2009 15:23:00', 'Portal field value has to match with defined value.');
                    } else if ($pcounter === 1) {
                        $this->assertEquals($item->field("datetime", "contact_to"), '12/01/2009 15:23:00', 'Portal field value has to match with defined value.');
                    }
                    $pcounter += 1;
                }
                $this->assertEquals($pcounter, 2, 'Cheking the record number in portal.');
            } else if ($counter === 2) {
                $this->assertEquals($record->id, 3, 'Field value has to match with defined value.');
                $this->assertEquals($record->name, 'Anyone', 'Field value has to match with defined value.');
                $this->assertEquals($record->mail, 'msyk@msyk.net', 'Field value has to match with defined value.');
                $pcounter = 0;
                $this->assertEquals($contacts->count(), 2, 'Checking the record number.');
                foreach ($contacts as $item) {
                    if ($pcounter === 0) {
                        $this->assertEquals($item->field("datetime", "contact_to"), '12/02/2009 15:23:00', 'Portal field value has to match with defined value.');
                    } else if ($pcounter === 1) {
                        $this->assertEquals($item->field("datetime", "contact_to"), '12/03/2009 15:23:00', 'Portal field value has to match with defined value.');
                    }
                    $pcounter += 1;
                }
                $this->assertEquals($pcounter, 2, 'Cheking the record number in portal.');

                $recId = $record->getRecordId();
                $this->assertEquals($recId, 333, 'The record id of last record must be 333.');
            }
            $counter += 1;
        }
    }

    public function test_ErrorQuery()
    {
        $fm = new FMDataAPI("TestDB", "web", null, "localserver123",
            "443", "https", null, true);
        try {
            $fm->person_layout->query();    // Host name is DNS unaware.
            $this->fail('An exception should be thrown on login failure.');
        } catch (Exception $e) {
            $this->assertStringContainsString('Failed to login', $e->getMessage());
        }
        $this->assertEquals($fm->httpStatus(), 0, 'Returns 0 for http status.');
        $this->assertEquals($fm->errorCode(), -1, 'The error code has to be -1.');
//        $this->assertEquals($fm->curlErrorCode(), 6, 'The error code has to be 6.');
    }

    public function test_SingleRecord()
    {
        $result = $this->fmdataapi->person_layout->query();
        $record = $result->getFirstRecord();
        $this->assertEquals($record->id, 1, 'Field value has to match with defined value.');
        $this->assertEquals($record->name, 'Masayuki Nii', 'Field value has to match with defined value.');
        $this->assertEquals($record->mail, 'msyk@msyk.net', 'Field value has to match with defined value.');
        $pcounter = 0;
        $contacts = $record->Contact;
        $this->assertEquals($contacts->count(), 3, 'Checking the record number.');
        $this->assertEquals($contacts->getTargetTable(), 'contact_to', 'Checking the table occurrence name.');
        $this->assertNull($contacts->getTotalCount(), 'Checking NULL as the total record number.');
        $this->assertEquals($contacts->getFoundCount(), 3, 'Checking the found record number.');
        $this->assertEquals($contacts->getReturnedCount(), 3, 'Checking the returned record number.');

        foreach ($contacts as $item) {
            if ($pcounter === 0) {
                $this->assertEquals($item->field("datetime", "contact_to"), '12/01/2009 15:23:00', 'Portal field value has to match with defined value.');
            } else if ($pcounter === 1) {
                $this->assertEquals($item->field("datetime", "contact_to"), '12/02/2009 15:23:00', 'Portal field value has to match with defined value.');
            } else if ($pcounter === 2) {
                $this->assertEquals($item->field("datetime", "contact_to"), '12/03/2009 15:23:00', 'Portal field value has to match with defined value.');
            }
            $pcounter += 1;
        }
        $this->assertEquals($pcounter, 3, 'Cheking the record number in portal.');

        $this->assertEquals($record->count(), 1, 'The single record is just one record.');
        $currentRecord = $record->current();
        $this->assertEquals($currentRecord->id, 1, 'The single record can call current and return a Relation.');
        $this->assertEquals($record->getPortalNames(), ['Contact', 'History'], 'The single record returns portal names.');
        $this->assertEquals($record->getModId(), 6, 'The single record returns ModID.');
        $this->assertEquals($record->getRecordId(), 1, 'The single record returns RecordID.');
        $this->assertEquals($record->getTargetTable(),  'person_to', 'The single record returns the target table.');

        $pcount = 0;
        foreach ($record as $item) {
            $this->assertEquals($item->id, 1, 'The single record can iterate.');
            $pcount++;
        }
        $this->assertEquals($pcount, 1, 'The single record has to repeat just once.');
        $this->assertEquals($record->getTotalCount(), 3,'Checking the total record number for queried data.');
        $this->assertEquals($record->getFoundCount(), 3, 'Checking the found record number for queried data.');
        $this->assertEquals($record->getReturnedCount(), 1, 'Checking the returned record number.');

    }

    /**
     * An in-memory session cache with a login lock, so the pooling in AbstractSessionCache and the
     * login lock can be tested without APCu. The lock does not expire.
     * @param int ...$args Constructor arguments for AbstractSessionCache: TTL, pool size.
     */
    private function makeMemorySessionCache(int ...$args)
    {
        return new class(...$args) extends SessionCache\AbstractSessionCache implements SessionCache\LoginLockInterface {
            /** @var array<string, string> */
            private array $store = [];

            /**
             * Closures run before a numbered call of a method, as in 'get#2' for the second call
             * of get(), to act as another process at that moment.
             * @var array<string, \Closure>
             */
            public array $before = [];

            /** @var array<string, int> */
            private array $callCounts = [];

            /** @var list<bool> Whether the login lock was held at each call of set(). */
            public array $lockedWhenSet = [];

            /** @var list<bool> The $loginFailed argument of each call of releaseLoginLock(). */
            public array $releases = [];

            /** Whether set() rejects tokens, as when the cache is full. */
            public bool $rejectsTokens = false;

            private ?string $lockOwner = null;

            private function runBefore(string $method): void
            {
                $count = $this->callCounts[$method] = ($this->callCounts[$method] ?? 0) + 1;
                if (isset($this->before["$method#$count"])) {
                    ($this->before["$method#$count"])();
                }
            }

            public function get(): ?string
            {
                $this->runBefore('get');
                return $this->store[$this->key] ?? null;
            }

            public function set(string $value): bool
            {
                $this->runBefore('set');
                $this->lockedWhenSet[] = $this->loginLockHeld();
                if ($this->rejectsTokens) {
                    return false;
                }
                $this->store[$this->key] = $value;
                return true;
            }

            public function delete(): bool
            {
                $existed = isset($this->store[$this->key]);
                unset($this->store[$this->key]);
                return $existed;
            }

            public function acquireLoginLock(): bool
            {
                $this->runBefore('acquireLoginLock');
                if ($this->loginLockHeld()) {
                    return false;
                }
                $this->lockOwner = uniqid('', true);
                $this->store["{$this->key}_login_lock"] = $this->lockOwner;
                return true;
            }

            public function releaseLoginLock(bool $loginFailed = false): void
            {
                $this->releases[] = $loginFailed;
                if ($this->lockOwner !== null && ($this->store["{$this->key}_login_lock"] ?? null) === $this->lockOwner) {
                    unset($this->store["{$this->key}_login_lock"]);
                }
                $this->lockOwner = null;
            }

            /** Whether any process holds the login lock of the current key. */
            public function loginLockHeld(): bool
            {
                return isset($this->store["{$this->key}_login_lock"]);
            }

            public function currentKey(): string
            {
                return $this->key;
            }

            /** Use the same store as $other, as PHP processes share one APCu cache. */
            public function shareStoreWith(self $other): void
            {
                $this->store = &$other->store;
            }
        };
    }

    /** Returns the pool slot that the given cache uses. */
    private function slotOf(SessionCache\AbstractSessionCache $cache): ?int
    {
        return (new \ReflectionProperty(SessionCache\AbstractSessionCache::class, 'slot'))->getValue($cache);
    }

    public function test_SessionCacheSingleSessionKeepsKey()
    {
        $cache = $this->makeMemorySessionCache(840, 1);
        $cache->setKey('fm_token_abc');
        $this->assertEquals('fm_token_abc', $cache->currentKey(),
            'A pool size of 1 must keep the key from the library unchanged.');
    }

    public function test_SessionCachePoolAddsSlotToKey()
    {
        $cache = $this->makeMemorySessionCache(840, 4);
        $cache->setKey('fm_token_abc');
        $this->assertContains($this->slotOf($cache), [0, 1, 2, 3], 'The slot must be within the pool.');
        $this->assertEquals('fm_token_abc_' . $this->slotOf($cache), $cache->currentKey(),
            'A pool must add the slot of this PHP process to the key.');
    }

    public function test_SessionCachePoolSpreadsProcessesOverAllSlots()
    {
        $slotForProcess = new \ReflectionMethod(SessionCache\AbstractSessionCache::class, 'slotForProcess');
        // Eight processes with neighbouring process IDs, which are multiples of 4 on Windows.
        foreach (['Linux' => range(4120, 4127), 'Windows' => range(4120, 4148, 4)] as $osFamily => $pids) {
            foreach ([4, 8] as $poolSize) {
                $slots = array_map(fn($pid) => $slotForProcess->invoke(null, $pid, $poolSize, $osFamily), $pids);
                $this->assertEquals(array_fill(0, $poolSize, 8 / $poolSize), array_count_values($slots),
                    "The processes must be spread evenly over a pool of $poolSize on $osFamily.");
            }
        }
    }

    public function test_SessionCachePoolWorksWithoutGetmypid()
    {
        // disable_functions can only be set when PHP starts, so this needs a PHP process of its own.
        // It runs without php.ini (-n), so that local settings can't affect the output.
        $src = var_export(dirname(__DIR__) . '/src/SessionCache/', true);
        $code = "require $src . 'SessionCacheInterface.php'; require $src . 'AbstractSessionCache.php';"
            . ' $cache = new class(840, 4) extends ' . SessionCache\AbstractSessionCache::class . ' {'
            . ' public function get(): ?string { return $this->key; }'
            . ' public function set(string $value): bool { return true; }'
            . ' public function delete(): bool { return true; } };'
            . " \$cache->setKey('key'); echo function_exists('getmypid') ? 'enabled ' : 'disabled ', \$cache->get();";
        $process = proc_open([PHP_BINARY, '-n', '-d', 'disable_functions=getmypid', '-r', $code],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        $this->assertIsResource($process, 'PHP must start.');
        $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
        proc_close($process);

        $this->assertMatchesRegularExpression('/disabled key_[0-3]$/', trim($output),
            'Without getmypid(), the cache must still pick a slot within the pool.');
    }

    public function test_SessionCacheDefaultPoolSize()
    {
        $cache = $this->makeMemorySessionCache();
        $cache->setKey('fm_token_abc');
        $this->assertEquals('fm_token_abc', $cache->currentKey(),
            'The default pool size must be 1, a single shared session with the key from the library.');
    }

    public function test_SessionCachePoolKeepsTokensPerSlot()
    {
        // Three caches on one store, standing in for PHP processes: $mine and $sameSlot
        // in this process's slot, $otherSlot in the next one.
        $mine = $this->makeMemorySessionCache(840, 8);
        $sameSlot = $this->makeMemorySessionCache(840, 8);
        $otherSlot = $this->makeMemorySessionCache(840, 8);
        $sameSlot->shareStoreWith($mine);
        $otherSlot->shareStoreWith($mine);
        (new \ReflectionProperty(SessionCache\AbstractSessionCache::class, 'slot'))
            ->setValue($otherSlot, ($this->slotOf($mine) + 1) % 8);
        foreach ([$mine, $sameSlot, $otherSlot] as $cache) {
            $cache->setKey('fm_token_abc');
        }
        $this->assertNotEquals($mine->currentKey(), $otherSlot->currentKey(),
            'Different slots must use different keys.');

        $this->assertTrue($mine->set('token1'), 'Storing a token must succeed.');
        $this->assertTrue($otherSlot->set('token2'), 'Storing a token must succeed.');
        $this->assertEquals('token1', $sameSlot->get(), 'Processes in the same slot must share its token.');
        $this->assertEquals('token1', $mine->get(), 'Each slot must return its own token.');
        $this->assertEquals('token2', $otherSlot->get(), 'Each slot must return its own token.');

        $this->assertTrue($mine->delete(), 'Deleting a stored token must succeed.');
        $this->assertNull($mine->get(), 'A deleted token must not be returned.');
        $this->assertEquals('token2', $otherSlot->get(), 'Deleting one slot\'s token must leave other slots intact.');
    }

    public function test_SessionCacheRejectsInvalidPoolSize()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->makeMemorySessionCache(840, 0);
    }

    public function test_SessionCacheKeyIsSetByLibrary()
    {
        $cache = $this->makeMemorySessionCache(840, 8);
        new FMDataAPI("TestDB", "web", null, "localhost", 443, "https", null, true, $cache);
        $this->assertMatchesRegularExpression('/^fm_token_[0-9a-f]{64}_' . $this->slotOf($cache) . '$/',
            $cache->currentKey(), 'The library must set a key that includes the slot of this PHP process.');
    }

    /**
     * A provider that answers each Data API call with the next of $responses, in order,
     * and records the method, path parameters and token of every call.
     * @param SessionCache\SessionCacheInterface $cache The session cache for the provider.
     * @param array<array{int, string}> $responses Pairs of FileMaker error code and token; the
     *                                            token is returned by a login and ignored otherwise.
     */
    private function makeScriptedProvider(SessionCache\SessionCacheInterface $cache, array $responses)
    {
        return new class($cache, $responses) extends Supporting\CommunicationProvider {
            /** @var list<array{method: string, params: array, token: ?string}> */
            public array $calls = [];

            /** @param array<array{int, string}> $responses */
            public function __construct(SessionCache\SessionCacheInterface $cache, private array $responses)
            {
                parent::__construct("TestDB", "web", "password", "localhost", "443", "https", null, $cache);
                $this->loginLockWait = 1.0;
                $this->loginLockPollInterval = 1000;
            }

            public function setLoginLockWait(float $seconds): void
            {
                $this->loginLockWait = $seconds;
            }

            protected function callRestAPIWithoutRetry(array             $params,
                                                       bool              $isAddToken,
                                                       string            $method = 'GET',
                                                       string|array|null $request = null,
                                                       array|null        $addHeader = null,
                                                       bool              $isSystem = false,
                                                       string|null|false $directPath = null): void
            {
                $this->calls[] = ['method' => $method, 'params' => $params,
                    'token' => $isAddToken ? $this->accessToken : null];
                [$code, $token] = array_shift($this->responses)
                    ?? throw new Exception("No scripted response left for $method.");
                $this->curlInfo = ['http_code' => $code === 0 ? 200 : 401];
                $this->responseBody = json_decode(json_encode([
                    'response' => $code === 0 ? ['token' => $token] : new \stdClass(),
                    'messages' => [['code' => (string)$code, 'message' => $code === 0 ? 'OK' : 'Error']],
                ]));
                if ($code !== 0) {
                    throw new Exception("FileMaker Data API / Error Code: $code", $code);
                }
            }
        };
    }

    public function test_TokenRejectionKeepsNewerCachedToken()
    {
        // This process holds 'stale'; another worker has since stored 'fresh' in the cache.
        $cache = $this->makeMemorySessionCache(840, 1);
        $provider = $this->makeScriptedProvider($cache, [[952, ''], [0, '']]);
        $cache->set('fresh');
        $provider->accessToken = 'stale';

        $provider->callRestAPI(['layouts' => null], true);

        $this->assertEquals('fresh', $cache->get(),
            'A rejected token must not clear a different token another worker stored in the cache.');
        $this->assertEquals([['GET', 'stale'], ['GET', 'fresh']],
            array_map(fn($call) => [$call['method'], $call['token']], $provider->calls),
            'The request must be retried with the cached token, without logging in again.');
    }

    public function test_TokenRejectionReplacesDeadCachedToken()
    {
        // This process holds 'stale'; the cache holds 'fresh', which the server rejects too.
        $cache = $this->makeMemorySessionCache();
        $provider = $this->makeScriptedProvider($cache, [[952, ''], [952, ''], [0, 'new'], [0, '']]);
        $cache->set('fresh');
        $provider->accessToken = 'stale';

        $provider->callRestAPI(['layouts' => null], true);

        $this->assertEquals('new', $cache->get(), 'A rejected cached token must be replaced by a new login.');
        $this->assertEquals([['GET', 'stale'], ['GET', 'fresh'], ['POST', null], ['GET', 'new']],
            array_map(fn($call) => [$call['method'], $call['token']], $provider->calls),
            'After the cached token is rejected too, the request must be retried after logging in again.');
    }

    public function test_TokenRejectionDoesNotResendAfterSessionClosedMidRequest()
    {
        // This process holds 'stale'; the cache holds 'fresh', whose session is closed while the
        // retry with it runs, so the server answers 112 after the request may have partly run.
        $cache = $this->makeMemorySessionCache();
        $provider = $this->makeScriptedProvider($cache, [[952, ''], [112, '']]);
        $cache->set('fresh');
        $provider->accessToken = 'stale';

        try {
            $provider->callRestAPI(['layouts' => null], true, 'POST');
            $this->fail('The 112 error of the retry must be thrown.');
        } catch (Exception $e) {
            $this->assertEquals(112, $e->getCode(), 'The 112 error of the retry must be thrown.');
        }

        $this->assertEquals([['POST', 'stale'], ['POST', 'fresh']],
            array_map(fn($call) => [$call['method'], $call['token']], $provider->calls),
            'A request that may have partly run must not be sent a third time.');
    }

    public function test_TokenRejectionReplacesDeadTokenCachedDuringRelogin()
    {
        // The cache holds the rejected 'stale'. Right after it is cleared, another worker stores
        // 'fresh', which the re-login adopts, and which the server rejects too.
        $cache = new class extends SessionCache\AbstractSessionCache {
            public ?string $token = 'stale';
            private int $deletes = 0;

            public function get(): ?string
            {
                return $this->token;
            }

            public function set(string $value): bool
            {
                $this->token = $value;
                return true;
            }

            public function delete(): bool
            {
                $this->token = $this->deletes++ === 0 ? 'fresh' : null;
                return true;
            }
        };
        $provider = $this->makeScriptedProvider($cache, [[952, ''], [952, ''], [0, 'new'], [0, '']]);
        $provider->accessToken = 'stale';

        $provider->callRestAPI(['layouts' => null], true);

        $this->assertEquals('new', $cache->get(), 'A rejected token adopted during the re-login must be replaced.');
        $this->assertEquals([['GET', 'stale'], ['GET', 'fresh'], ['POST', null], ['GET', 'new']],
            array_map(fn($call) => [$call['method'], $call['token']], $provider->calls),
            'After the adopted token is rejected too, the request must be retried after logging in again.');
    }

    public function test_TokenRejectionClearsSameCachedToken()
    {
        $cache = $this->makeMemorySessionCache(840, 1);
        $provider = $this->makeScriptedProvider($cache, [[952, ''], [0, 'new'], [0, '']]);
        $cache->set('stale');
        $provider->accessToken = 'stale';

        $provider->callRestAPI(['layouts' => null], true);

        $this->assertEquals('new', $cache->get(), 'A rejected token in the cache must be replaced by a new login.');
        $this->assertEquals([['GET', 'stale'], ['POST', null], ['GET', 'new']],
            array_map(fn($call) => [$call['method'], $call['token']], $provider->calls),
            'The request must be retried after logging in again.');
        $this->assertEquals(['sessions' => null], $provider->calls[1]['params'], 'The second call must be a login.');
    }
    /**
     * A second cache on the same store and key as $cache, standing in for another PHP process.
     */
    private function makeOtherProcessCache($cache)
    {
        $other = $this->makeMemorySessionCache(840, 1);
        $other->shareStoreWith($cache);
        $other->setKey($cache->currentKey());
        return $other;
    }

    public function test_LoginTakesLockAndStoresToken()
    {
        $cache = $this->makeMemorySessionCache(840, 1);
        $provider = $this->makeScriptedProvider($cache, [[0, 'new']]);

        $this->assertTrue($provider->login(), 'The login must succeed.');

        $this->assertEquals('new', $cache->get(), 'The new token must be stored in the cache.');
        $this->assertEquals([true], $cache->lockedWhenSet, 'The token must be stored while holding the login lock.');
        $this->assertFalse($cache->loginLockHeld(), 'The login lock must be released after the login.');
        $this->assertEquals([false], $cache->releases, 'The lock must be released as after a successful login.');
    }

    public function test_LoginWaitsForTokenFromLockHolder()
    {
        $cache = $this->makeMemorySessionCache(840, 1);
        $provider = $this->makeScriptedProvider($cache, []);
        $other = $this->makeOtherProcessCache($cache);
        $other->acquireLoginLock();
        $cache->before['get#3'] = function () use ($other) {
            $other->set('fresh');
            $other->releaseLoginLock();
        };

        $this->assertTrue($provider->login(), 'The login must succeed.');

        $this->assertEquals('fresh', $provider->accessToken, 'The token stored by the lock holder must be used.');
        $this->assertEquals([], $provider->calls, 'There must be no login while another process logs in.');
        $this->assertFalse($cache->loginLockHeld(), 'No login lock must be left behind.');
    }

    public function test_LoginUsesTokenStoredJustBeforeLockIsTaken()
    {
        $cache = $this->makeMemorySessionCache(840, 1);
        $provider = $this->makeScriptedProvider($cache, []);
        $other = $this->makeOtherProcessCache($cache);
        $other->acquireLoginLock();
        // The lock holder finishes between this process reading the cache and taking the lock.
        $cache->before['acquireLoginLock#1'] = function () use ($other) {
            $other->set('fresh');
            $other->releaseLoginLock();
        };

        $this->assertTrue($provider->login(), 'The login must succeed.');

        $this->assertEquals('fresh', $provider->accessToken, 'The cache must be read again after taking the lock.');
        $this->assertEquals([], $provider->calls, 'There must be no login when a token is cached.');
        $this->assertFalse($cache->loginLockHeld(), 'The login lock must be released when a token is found.');
    }

    public function test_LoginTakesLockAfterLockHolderFails()
    {
        $cache = $this->makeMemorySessionCache(840, 1);
        $provider = $this->makeScriptedProvider($cache, [[0, 'new']]);
        $other = $this->makeOtherProcessCache($cache);
        $other->acquireLoginLock();
        $cache->before['get#3'] = fn() => $other->releaseLoginLock(); // its login failed

        $this->assertTrue($provider->login(), 'The login must succeed.');

        $this->assertEquals('new', $cache->get(), 'The new token must be stored in the cache.');
        $this->assertEquals([true], $cache->lockedWhenSet, 'The token must be stored while holding the login lock.');
        $this->assertFalse($cache->loginLockHeld(), 'The login lock must be released after the login.');
    }

    public function test_TokenRejectionReplacesDeadTokenReceivedWhileWaiting()
    {
        // The re-login waits for another process's login, and the token that process stores is
        // rejected too, for example because FileMaker restarted while it was logging in.
        $cache = $this->makeMemorySessionCache(840, 1);
        $provider = $this->makeScriptedProvider($cache, [[952, ''], [952, ''], [0, 'new'], [0, '']]);
        $provider->accessToken = 'stale';
        $other = $this->makeOtherProcessCache($cache);
        $other->acquireLoginLock();
        $cache->before['get#3'] = function () use ($other) {
            $other->set('fresh');
            $other->releaseLoginLock();
        };

        $provider->callRestAPI(['layouts' => null], true);

        $this->assertEquals('new', $cache->get(), 'A rejected token received while waiting must be replaced.');
        $this->assertEquals([['GET', 'stale'], ['GET', 'fresh'], ['POST', null], ['GET', 'new']],
            array_map(fn($call) => [$call['method'], $call['token']], $provider->calls),
            'After the token received while waiting is rejected too, the request must be retried after logging in again.');
        $this->assertFalse($cache->loginLockHeld(), 'No login lock must be left behind.');
    }

    public function test_LoginWithoutLockAfterWaitTimesOut()
    {
        $cache = $this->makeMemorySessionCache(840, 1);
        $provider = $this->makeScriptedProvider($cache, [[0, 'new']]);
        $provider->setLoginLockWait(0.02);
        $this->makeOtherProcessCache($cache)->acquireLoginLock(); // and never releases it

        $this->assertTrue($provider->login(), 'The login must succeed after the wait.');

        $this->assertEquals('new', $cache->get(), 'The new token must be stored in the cache.');
        $this->assertTrue($cache->loginLockHeld(), 'The lock of the other process must be left alone.');
    }

    public function test_LoginReleasesLockWhenCacheReadFails()
    {
        $cache = $this->makeMemorySessionCache(840, 1);
        $provider = $this->makeScriptedProvider($cache, []);
        // The first read finds the cache empty; the read after taking the lock fails.
        $cache->before['get#2'] = fn() => throw new \RuntimeException('Cache unavailable');

        try {
            $provider->login();
            $this->fail('A failed cache read must throw an exception.');
        } catch (\RuntimeException $e) {
            $this->assertEquals('Cache unavailable', $e->getMessage(), 'The cache error must be thrown.');
        }

        $this->assertFalse($cache->loginLockHeld(), 'The login lock must be released when the cache read fails.');
        $this->assertEquals([], $provider->calls, 'There must be no login after a failed cache read.');
    }

    public function test_LoginReleasesLockWhenLoginFails()
    {
        $cache = $this->makeMemorySessionCache(840, 1);
        $provider = $this->makeScriptedProvider($cache, [[212, '']]);

        try {
            $provider->login();
            $this->fail('A failed login must throw an exception.');
        } catch (Exception $e) {
            $this->assertEquals(212, $e->getCode(), 'The login error must be thrown.');
        }

        $this->assertNull($cache->get(), 'No token must be stored.');
        $this->assertFalse($cache->loginLockHeld(), 'The login lock must be released after a failed login.');
        $this->assertEquals([true], $cache->releases, 'The lock must be released as after a failed login.');
    }

    public function test_LoginReleasesLockAsFailedWhenTokenCannotBeStored()
    {
        // Otherwise the waiting processes would log in one after another, each finding no token.
        $cache = $this->makeMemorySessionCache(840, 1);
        $cache->rejectsTokens = true;
        $this->assertTrue($this->makeScriptedProvider($cache, [[0, 'new']])->login(),
            'The login must succeed even if the cache rejects its token.');
        $this->assertEquals([true], $cache->releases, 'The lock must be released as after a failed login.');

        $cache = $this->makeMemorySessionCache(840, 1);
        $cache->before['set#1'] = fn() => throw new \RuntimeException('Cache unavailable');
        try {
            $this->makeScriptedProvider($cache, [[0, 'new']])->login();
            $this->fail('A failed cache write must throw an exception.');
        } catch (\RuntimeException $e) {
            $this->assertEquals('Cache unavailable', $e->getMessage(), 'The cache error must be thrown.');
        }
        $this->assertEquals([true], $cache->releases,
            'The lock must be released as after a failed login when storing the token throws.');
    }

    /**
     * Returns an ApcuSessionCache for the given key, or skips the test if APCu is not enabled
     * (in the CLI, it also needs apc.enable_cli=1) or on 32-bit PHP, where the cache logs in
     * without the login lock.
     */
    private function makeApcuSessionCache(string $key)
    {
        if (!function_exists('apcu_enabled') || !apcu_enabled()) {
            $this->markTestSkipped('APCu is not enabled.');
        }
        if (PHP_INT_SIZE < 8) {
            $this->markTestSkipped('The APCu login lock needs 64-bit integers.');
        }
        $cache = new class(1) extends SessionCache\ApcuSessionCache {
            public function currentKey(): string
            {
                return $this->key;
            }
        };
        $cache->setKey($key);
        return $cache;
    }

    /**
     * Makes the login lock held by $holder look as if it expired a moment ago: the lock and the
     * owner value $holder remembers both get an expiry time in the past. A process that takes
     * the lock over then stores an expiry time in the future, so its value always differs.
     */
    private function expireApcuLoginLock($holder, string $key): void
    {
        $expired = ((int)floor(microtime(true) * 1000) - 1) * 1000;
        apcu_store("{$key}_login_lock", $expired, 840);
        (new \ReflectionProperty(SessionCache\ApcuSessionCache::class, 'loginLockOwner'))->setValue($holder, $expired);
    }

    public function test_ApcuLoginLockIsHeldByOneProcess()
    {
        $key = uniqid('fmdataapi_test_', true);
        $cache = $this->makeApcuSessionCache($key);
        $other = $this->makeApcuSessionCache($key);

        $this->assertTrue($cache->acquireLoginLock(), 'The first process must get the lock.');
        $this->assertFalse($other->acquireLoginLock(), 'Another process must not get a lock that is held.');
        $this->assertSame(840, apcu_key_info("{$key}_login_lock")['ttl'],
            'The lock\'s entry must have the tokens\' TTL, so that unused locks are removed.');
    }

    public function test_ApcuLoginLockCanBeTakenAtOnceAfterRelease()
    {
        $key = uniqid('fmdataapi_test_', true);
        $cache = $this->makeApcuSessionCache($key);
        $other = $this->makeApcuSessionCache($key);

        $cache->acquireLoginLock();
        $cache->releaseLoginLock(); // as after a failed login

        $this->assertTrue($other->acquireLoginLock(), 'A released lock must be free at once.');
    }

    public function test_ApcuLoginLockIsTakenOverOnceExpired()
    {
        $key = uniqid('fmdataapi_test_', true);
        $cache = $this->makeApcuSessionCache($key);
        $other = $this->makeApcuSessionCache($key);
        $third = $this->makeApcuSessionCache($key);

        $cache->acquireLoginLock(); // and its process dies
        $this->expireApcuLoginLock($cache, $key);

        $this->assertTrue($other->acquireLoginLock(), 'An expired lock must be taken over.');
        $this->assertFalse($third->acquireLoginLock(), 'Only one process must take over an expired lock.');
    }

    public function test_ApcuLoginLockReleaseLeavesLockTakenOverByAnother()
    {
        foreach ([false, true] as $loginFailed) {
            $key = uniqid('fmdataapi_test_', true);
            $cache = $this->makeApcuSessionCache($key);
            $other = $this->makeApcuSessionCache($key);

            $cache->acquireLoginLock();
            $this->expireApcuLoginLock($cache, $key);
            $other->acquireLoginLock();
            $lock = apcu_fetch("{$key}_login_lock");
            $cache->releaseLoginLock($loginFailed); // after its lock expired and was taken over

            $this->assertSame($lock, apcu_fetch("{$key}_login_lock"),
                'The lock of the process that took it over must be left alone, whether or not the login failed.');
        }
    }

    public function test_ApcuLoginLockLetsAllLogInAfterSlowLoginFails()
    {
        $key = uniqid('fmdataapi_test_', true);
        $cache = $this->makeApcuSessionCache($key);
        $other = $this->makeApcuSessionCache($key);
        $third = $this->makeApcuSessionCache($key);

        $cache->acquireLoginLock();
        $this->expireApcuLoginLock($cache, $key);
        $other->acquireLoginLock(); // as the first login takes longer than the lock lasts
        $cache->releaseLoginLock(loginFailed: true);

        $this->assertTrue($third->acquireLoginLock(),
            'After a failed login, a process must log in at once even if another one has taken over the lock.');
    }

    public function test_ApcuLoginLockLetsAllLogInAfterFailedLogin()
    {
        $key = uniqid('fmdataapi_test_', true);
        $cache = $this->makeApcuSessionCache($key);
        $other = $this->makeApcuSessionCache($key);
        $third = $this->makeApcuSessionCache($key);

        $cache->acquireLoginLock();
        $cache->releaseLoginLock(loginFailed: true);

        $this->assertTrue($other->acquireLoginLock(), 'Right after a failed login, a process must log in at once.');
        $this->assertTrue($third->acquireLoginLock(),
            'Right after a failed login, processes must not wait for each other to retry the login.');
    }

    public function test_ApcuLoginLockIsTakenAgainOnceFailedLoginMarkerExpires()
    {
        $key = uniqid('fmdataapi_test_', true);
        $cache = $this->makeApcuSessionCache($key);
        $other = $this->makeApcuSessionCache($key);
        $third = $this->makeApcuSessionCache($key);

        $cache->acquireLoginLock();
        $cache->releaseLoginLock(loginFailed: true);
        // Make the failed-login marker look as if it expired a moment ago.
        $this->assertTrue(apcu_exists("{$key}_login_failed"), 'A failed login must leave a marker.');
        apcu_store("{$key}_login_failed", (int)floor(microtime(true) * 1000) - 1, 840);

        $this->assertTrue($other->acquireLoginLock(), 'Once the marker expires, the lock must be taken.');
        $this->assertFalse($third->acquireLoginLock(), 'Once the marker expires, only one process must hold the lock.');
    }

    public function test_ApcuReloginAfterRejectedTokenDoesNotWaitForLock()
    {
        $cache = $this->makeApcuSessionCache(uniqid('fmdataapi_test_', true));
        $first = $this->makeScriptedProvider($cache, [[0, 'first']]);
        $key = $cache->currentKey();
        apcu_delete([$key, "{$key}_login_lock", "{$key}_login_failed"]); // left by earlier runs
        $this->assertTrue($first->login(), 'The first login must succeed.');
        $cache->delete(); // FileMaker rejected the token soon after the login

        $second = $this->makeScriptedProvider($cache, [[0, 'second']]);
        $second->setLoginLockWait(2.0);
        $started = microtime(true);

        $this->assertTrue($second->login(), 'The second login must succeed.');
        $this->assertLessThan(1.0, microtime(true) - $started, 'The second login must not wait for the first login\'s lock.');
        $this->assertEquals('second', $cache->get(), 'The new token must be stored in the cache.');
    }
}
