<?php

declare(strict_types=1);

namespace Trysac\WpCronInspector\Tests;

use PHPUnit\Framework\TestCase;
use Trysac\WpCronInspector\Problem;
use Trysac\WpCronInspector\Report;

final class TextTest extends TestCase
{
    public function testToTextCountsEveryCodeInSeverityOrder(): void
    {
        $report = new Report([
            new Problem('invalid-entry', null, null, ['key' => 'bad']),
            new Problem('unknown-schedule', 'sched', 400, ['schedule' => 'x']),
            new Problem('orphan', 'd', 400),
            new Problem('duplicate', 'c', 300, ['times' => [300, 400]]),
            new Problem('late', 'b', 200, ['delay' => 2]),
            new Problem('late', 'a', 100, ['delay' => 1]),
        ]);

        self::assertSame(
            '2 late, 1 duplicate, 1 orphan, 1 unknown-schedule, 1 invalid-entry',
            $report->toText(),
        );
    }

    public function testToTextForSingleProblem(): void
    {
        $report = new Report([new Problem('orphan', 'h', 1)]);

        self::assertSame('1 orphan', $report->toText());
    }
}
