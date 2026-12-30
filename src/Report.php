<?php

declare(strict_types=1);

namespace Trysac\WpCronInspector;

/**
 * An immutable, deterministically ordered collection of problems.
 */
final class Report
{
    /** @var list<Problem> */
    private array $problems;

    /**
     * Creates a deterministically ordered report.
     *
     * @param list<Problem> $problems
     */
    public function __construct(array $problems)
    {
        $this->problems = $problems;
        usort($this->problems, static function (Problem $a, Problem $b): int {
            $severity = $a->severity() <=> $b->severity();
            if ($severity !== 0) {
                return $severity;
            }
            $hook = strcmp($a->hook ?? '', $b->hook ?? '');
            if ($hook !== 0) {
                return $hook;
            }
            return ($a->time ?? PHP_INT_MAX) <=> ($b->time ?? PHP_INT_MAX);
        });
    }

    /**
     * Returns the problems in deterministic order.
     *
     * @return list<Problem>
     */
    public function problems(): array
    {
        return $this->problems;
    }

    /**
     * Returns a deterministic JSON representation of all problems.
     */
    public function toJson(): string
    {
        $data = array_map(static function (Problem $problem): array {
            $row = ['code' => $problem->code, 'reason' => $problem->reason()];
            if ($problem->hook !== null) {
                $row['hook'] = $problem->hook;
            }
            if ($problem->time !== null) {
                $row['time'] = $problem->time;
            }
            if ($problem->details() !== []) {
                $row['details'] = $problem->details();
            }

            return $row;
        }, $this->problems);

        return json_encode(
            $data,
            JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE,
        );
    }

    /**
     * Returns a human-readable summary, e.g. "2 late, 1 duplicate, 1 orphan".
     */
    public function toText(): string
    {
        $counts = [];
        foreach ($this->problems as $problem) {
            $counts[$problem->code] = ($counts[$problem->code] ?? 0) + 1;
        }

        $order = ['late', 'duplicate', 'orphan', 'unknown-schedule', 'invalid-entry'];
        $parts = [];
        foreach ($order as $code) {
            if (isset($counts[$code])) {
                $parts[] = $counts[$code] . ' ' . $code;
            }
        }

        return implode(', ', $parts);
    }
}
