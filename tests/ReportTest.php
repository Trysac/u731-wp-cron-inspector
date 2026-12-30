<?php

declare(strict_types=1);

namespace Trysac\WpCronInspector\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Trysac\WpCronInspector\Duration;
use Trysac\WpCronInspector\Problem;
use Trysac\WpCronInspector\Report;

final class ReportTest extends TestCase
{
    public function testToJsonOrdersBySeverityHookTimeAndIsDeterministic(): void
    {
        $problems = [
            new Problem('invalid-entry', null, null, ['key' => 'bad']),
            new Problem('late', 'b_hook', 200, ['delay' => 10]),
            new Problem('late', 'a_hook', 100, ['delay' => 20]),
            new Problem('duplicate', 'dup', 500, ['times' => [500, 600]]),
            new Problem('orphan', 'orphan', 300),
            new Problem('unknown-schedule', 'sched', 400, ['schedule' => 'x']),
        ];

        $report = new Report($problems);
        $json1 = $report->toJson();
        $json2 = $report->toJson();

        self::assertSame($json1, $json2);
        $decoded = json_decode($json1, true, 512, JSON_THROW_ON_ERROR);

        $expected = [
            ['code' => 'late', 'reason' => 'the event has not run; due 20s ago', 'hook' => 'a_hook', 'time' => 100, 'details' => ['delay' => 20]],
            ['code' => 'late', 'reason' => 'the event has not run; due 10s ago', 'hook' => 'b_hook', 'time' => 200, 'details' => ['delay' => 10]],
            ['code' => 'duplicate', 'reason' => '2 events have the same arguments', 'hook' => 'dup', 'time' => 500, 'details' => ['times' => [500, 600]]],
            ['code' => 'orphan', 'reason' => 'no callback is registered for the hook', 'hook' => 'orphan', 'time' => 300],
            ['code' => 'unknown-schedule', 'reason' => 'the schedule is not registered', 'hook' => 'sched', 'time' => 400, 'details' => ['schedule' => 'x']],
            ['code' => 'invalid-entry', 'reason' => 'the entry is damaged', 'details' => ['key' => 'bad']],
        ];

        self::assertSame($expected, $decoded);
    }

    public function testBytesThatAreNotUtf8AreReplacedInJson(): void
    {
        $report = new Report([new Problem('invalid-entry', null, null, ['key' => "bad\xFFkey"])]);

        self::assertStringContainsString('bad\ufffdkey', $report->toJson());
    }

    public function testHooksThatLookLikeNumbersAreOrderedAsText(): void
    {
        $report = new Report([new Problem('orphan', '1e2', 1), new Problem('orphan', '1e1', 2), new Problem('orphan', '10.0', 3)]);

        self::assertSame(['10.0', '1e1', '1e2'], array_map(static fn(Problem $p) => $p->hook, $report->problems()));
    }

    public function testToTextSummary(): void
    {
        $report = new Report([
            new Problem('late', 'a', 100, ['delay' => 1]),
            new Problem('late', 'b', 200, ['delay' => 2]),
            new Problem('duplicate', 'c', 300, ['times' => [300, 400]]),
            new Problem('orphan', 'd', 400),
        ]);

        self::assertSame('2 late, 1 duplicate, 1 orphan', $report->toText());
    }

    public function testToTextEmptyReport(): void
    {
        $report = new Report([]);
        self::assertSame('', $report->toText());
    }

    /** @return iterable<string, array{int, string}> */
    public static function durationExamples(): iterable
    {
        yield 'zero' => [0, '0s'];
        yield 'fifty nine' => [59, '59s'];
        yield 'one hour' => [3600, '1h 0m 0s'];
        yield 'large' => [90061, '25h 1m 1s'];
    }

    #[DataProvider('durationExamples')]
    public function testDurationFormat(int $seconds, string $expected): void
    {
        self::assertSame($expected, Duration::format($seconds));
    }

    public function testDurationRejectsNegative(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Duration::format(-1);
    }
}
