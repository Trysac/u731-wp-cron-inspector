<?php

declare(strict_types=1);

namespace Trysac\WpCronInspector\Tests;

use PHPUnit\Framework\TestCase;
use Trysac\WpCronInspector\CronTable;

final class CronTableTest extends TestCase
{
    public function testParsesValidTableAndIgnoresVersion(): void
    {
        $raw = [
            'version' => 2,
            1000 => [
                'hook1' => [
                    'k1' => ['schedule' => 'daily', 'args' => [1, 2], 'interval' => 86400],
                ],
            ],
            2000 => [
                'hook2' => [
                    'k2' => ['schedule' => '', 'args' => []],
                ],
            ],
        ];

        $table = CronTable::fromArray($raw);
        $events = $table->events();

        self::assertCount(2, $events);
        self::assertSame([], $table->invalidEntries());

        self::assertSame(1000, $events[0]->timestamp);
        self::assertSame('hook1', $events[0]->hook);
        self::assertSame('daily', $events[0]->schedule);
        self::assertSame([1, 2], $events[0]->args);
        self::assertSame(86400, $events[0]->interval);
        self::assertSame('k1', $events[0]->key);
    }

    public function testDamagedTimestampValue(): void
    {
        $raw = ['bad' => 'not-an-array'];
        $table = CronTable::fromArray($raw);
        self::assertSame([], $table->events());
        self::assertCount(1, $table->invalidEntries());
        self::assertSame(['key' => 'bad'], $table->invalidEntries()[0]);
    }

    public function testDamagedHookValue(): void
    {
        $raw = [123 => ['hook' => 'not-an-array']];
        $table = CronTable::fromArray($raw);
        self::assertCount(1, $table->invalidEntries());
        self::assertSame(['key' => '123/hook'], $table->invalidEntries()[0]);
    }

    public function testDamagedEventValue(): void
    {
        $raw = [123 => ['hook' => ['eventkey' => 'not-an-array']]];
        $table = CronTable::fromArray($raw);
        self::assertCount(1, $table->invalidEntries());
        self::assertSame(['key' => '123/hook/eventkey'], $table->invalidEntries()[0]);
    }

    public function testMissingScheduleKey(): void
    {
        $raw = [123 => ['hook' => ['eventkey' => ['args' => []]]]];
        $table = CronTable::fromArray($raw);
        self::assertCount(1, $table->invalidEntries());
        self::assertSame(['key' => '123/hook/eventkey'], $table->invalidEntries()[0]);
    }

    public function testNonArrayArgs(): void
    {
        $raw = [123 => ['hook' => ['eventkey' => ['schedule' => '', 'args' => 'bad']]]];
        $table = CronTable::fromArray($raw);
        self::assertCount(1, $table->invalidEntries());
        self::assertSame(['key' => '123/hook/eventkey'], $table->invalidEntries()[0]);
    }

    public function testNoPHPWarningsForDamagedInput(): void
    {
        $warnings = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$warnings): bool {
            $warnings[] = $errstr;
            return true;
        });

        try {
            CronTable::fromArray([
                'version' => 2,
                'bad' => 'garbage',
                123 => ['hook' => ['eventkey' => ['missing-schedule']]],
            ]);
        } finally {
            restore_error_handler();
        }

        self::assertSame([], $warnings);
    }

    public function testSingleEventWithFalseScheduleIsValid(): void
    {
        $raw = [
            123 => [
                'publish_future_post' => [
                    'eventkey' => ['schedule' => false, 'args' => [42]],
                ],
            ],
        ];

        $table = CronTable::fromArray($raw);
        $events = $table->events();

        self::assertSame([], $table->invalidEntries());
        self::assertCount(1, $events);
        self::assertSame('publish_future_post', $events[0]->hook);
        self::assertSame('', $events[0]->schedule);
        self::assertSame([42], $events[0]->args);
    }

    public function testNextComputesNearest(): void
    {
        $table = CronTable::fromArray([
            500 => ['sync' => ['k1' => ['schedule' => '', 'args' => []]]],
            300 => ['sync' => ['k2' => ['schedule' => '', 'args' => []]]],
            400 => ['other' => ['k3' => ['schedule' => '', 'args' => []]]],
        ]);

        self::assertSame(300, $table->next('sync'));
        self::assertSame(400, $table->next('other'));
        self::assertNull($table->next('nonexistent'));
    }
}
