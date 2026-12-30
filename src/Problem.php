<?php

declare(strict_types=1);

namespace Trysac\WpCronInspector;

/**
 * Immutable value object describing a single problem found in the cron table.
 */
final class Problem
{
    /** Severity of a late event. */
    public const SEVERITY_LATE = 1;

    /** Severity of a duplicated event. */
    public const SEVERITY_DUPLICATE = 2;

    /** Severity of an orphaned event. */
    public const SEVERITY_ORPHAN = 3;

    /** Severity of an unknown schedule. */
    public const SEVERITY_UNKNOWN_SCHEDULE = 4;

    /** Severity of a damaged cron table entry. */
    public const SEVERITY_INVALID_ENTRY = 5;

    /** @var array<string, mixed> */
    private array $details;

    /**
     * Creates a problem description.
     *
     * @param string $code machine-readable problem code
     * @param string|null $hook related hook name, if any
     * @param int|null $time related Unix timestamp, if any
     * @param array<string, mixed> $details additional structured information
     */
    public function __construct(
        public readonly string $code,
        public readonly ?string $hook,
        public readonly ?int $time,
        array $details = [],
    ) {
        $this->details = $details;
    }

    /**
     * Returns the structured details of the problem.
     *
     * @return array<string, mixed>
     */
    public function details(): array
    {
        return $this->details;
    }

    /**
     * Returns the severity rank of this problem's code.
     */
    public function severity(): int
    {
        return match ($this->code) {
            'late' => self::SEVERITY_LATE,
            'duplicate' => self::SEVERITY_DUPLICATE,
            'orphan' => self::SEVERITY_ORPHAN,
            'unknown-schedule' => self::SEVERITY_UNKNOWN_SCHEDULE,
            'invalid-entry' => self::SEVERITY_INVALID_ENTRY,
            default => 999,
        };
    }

    /**
     * Returns the code and its subject, for example `orphan old_plugin_task`.
     *
     * The subject is the schedule for `unknown-schedule`, the key for `invalid-entry` and the hook otherwise.
     */
    public function label(): string
    {
        $subject = match ($this->code) {
            'unknown-schedule' => $this->text('schedule'),
            'invalid-entry' => $this->text('key'),
            default => $this->hook ?? '',
        };

        return rtrim($this->code . ' ' . $subject);
    }

    /**
     * Explains the problem in one sentence, with the time since the event was due when that time has passed.
     */
    public function reason(): string
    {
        $times = $this->details['times'] ?? [];
        $reason = match ($this->code) {
            'late' => 'the event has not run',
            'duplicate' => sprintf('%d events have the same arguments', is_array($times) ? count($times) : 0),
            'orphan' => 'no callback is registered for the hook',
            'unknown-schedule' => 'the schedule is not registered',
            'invalid-entry' => 'the entry is damaged',
            default => $this->code,
        };
        $delay = $this->details['delay'] ?? null;

        return is_int($delay) && $delay > 0
            ? $reason . '; due ' . Duration::format($delay) . ' ago'
            : $reason;
    }

    private function text(string $detail): string
    {
        $value = $this->details[$detail] ?? '';

        return is_string($value) ? $value : '';
    }
}
