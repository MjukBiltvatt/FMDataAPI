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
     * An in-memory session cache, so the pooling in AbstractSessionCache can be tested without APCu.
     * @param int ...$args Constructor arguments for AbstractSessionCache: TTL, pool size.
     */
    private function makeMemorySessionCache(int ...$args)
    {
        return new class(...$args) extends SessionCache\AbstractSessionCache {
            /** @var array<string, string> */
            private array $store = [];

            public function get(): ?string
            {
                return $this->store[$this->key] ?? null;
            }

            public function set(string $value): bool
            {
                $this->store[$this->key] = $value;
                return true;
            }

            public function delete(): bool
            {
                $existed = isset($this->store[$this->key]);
                unset($this->store[$this->key]);
                return $existed;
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
        $this->assertEquals('fm_token_abc_' . (getmypid() % 4), $cache->currentKey(),
            'A pool must add the slot of this PHP process to the key.');
    }

    public function test_SessionCacheDefaultPoolSize()
    {
        $cache = $this->makeMemorySessionCache();
        $cache->setKey('fm_token_abc');
        $this->assertEquals('fm_token_abc_' . (getmypid() % 8), $cache->currentKey(),
            'The default pool size must be 8.');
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
            ->setValue($otherSlot, (getmypid() + 1) % 8);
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
        $this->assertMatchesRegularExpression('/^fm_token_[0-9a-f]{64}_' . (getmypid() % 8) . '$/',
            $cache->currentKey(), 'The library must set a key that includes the slot of this PHP process.');
    }
}
