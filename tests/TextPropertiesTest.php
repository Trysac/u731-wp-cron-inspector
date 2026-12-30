<?php

declare(strict_types=1);

namespace Trysac\WpCronInspector\Tests;

use PHPUnit\Framework\TestCase;
use Trysac\WpCronInspector\Problem;
use Trysac\WpCronInspector\Report;

final class TextPropertiesTest extends TestCase
{
    public function testInputOrderDoesNotChangeJsonOrText(): void
    {
        $lateB = new Problem('late', 'b', 200, ['delay' => 10]);
        $lateA = new Problem('late', 'a', 100, ['delay' => 20]);
        $duplicate = new Problem('duplicate', 'dup', 500, ['times' => [500, 600]]);
        $orphan = new Problem('orphan', 'orphan', 300);
        $unknown = new Problem('unknown-schedule', 'sched', 400, ['schedule' => 'x']);
        $invalid = new Problem('invalid-entry', null, null, ['key' => 'bad']);

        $reference = new Report([$lateB, $lateA, $duplicate, $orphan, $unknown, $invalid]);
        $reversed = new Report([$invalid, $unknown, $orphan, $duplicate, $lateA, $lateB]);
        $shuffled = new Report([$duplicate, $lateB, $unknown, $lateA, $invalid, $orphan]);

        self::assertSame($reference->toJson(), $reversed->toJson());
        self::assertSame($reference->toJson(), $shuffled->toJson());
        self::assertSame($reference->toText(), $reversed->toText());
        self::assertSame($reference->toText(), $shuffled->toText());
    }

    public function testJsonIsStableAcrossRepeatedCalls(): void
    {
        $report = new Report([
            new Problem('late', 'b', 200, ['delay' => 10]),
            new Problem('late', 'a', 100, ['delay' => 20]),
        ]);

        self::assertSame($report->toJson(), $report->toJson());
    }
}
