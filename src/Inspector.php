<?php

declare(strict_types=1);

namespace Trysac\WpCronInspector;

/**
 * Inspects a WordPress cron table and reports late, duplicate, orphan,
 * unknown-schedule, and invalid-entry problems.
 */
final class Inspector
{
    /**
     * Creates an inspector for the given cron table.
     *
     * @param CronTable $table the parsed cron table
     * @param Clock $clock provides the current time
     * @param HookRegistry $hookRegistry knows which hooks have callbacks
     * @param ScheduleRegistry $scheduleRegistry knows which schedules exist
     * @param int $margin number of seconds a task may be late before being reported
     */
    public function __construct(
        private readonly CronTable $table,
        private readonly Clock $clock,
        private readonly HookRegistry $hookRegistry,
        private readonly ScheduleRegistry $scheduleRegistry,
        private readonly int $margin = 60,
    ) {
        if ($margin < 0) {
            throw new \InvalidArgumentException('The margin cannot be negative');
        }
    }

    /**
     * Runs every check and returns the collected problems.
     */
    public function inspect(): Report
    {
        $now = $this->clock->now();
        $problems = [];

        // Late events
        foreach ($this->table->events() as $event) {
            $delay = $now - $event->timestamp;
            if ($delay > $this->margin) {
                $problems[] = new Problem(
                    'late',
                    $event->hook,
                    $event->timestamp,
                    ['delay' => $delay],
                );
            }
        }

        // Duplicates (same hook and same arguments appearing at different times)
        $groups = [];
        foreach ($this->table->events() as $event) {
            $hash = md5(serialize($event->args));
            $groups[$event->hook . '|' . $hash][] = $event;
        }
        foreach ($groups as $events) {
            if (count($events) < 2) {
                continue;
            }
            $times = array_map(
                static fn(ScheduledEvent $e): int => $e->timestamp,
                $events,
            );
            sort($times);
            $problems[] = new Problem(
                'duplicate',
                $events[0]->hook,
                $times[0],
                ['times' => $times, 'delay' => max(0, $now - $times[0])],
            );
        }

        // Orphans and unknown schedules
        foreach ($this->table->events() as $event) {
            $delay = max(0, $now - $event->timestamp);
            if (!$this->hookRegistry->hasAction($event->hook)) {
                $problems[] = new Problem('orphan', $event->hook, $event->timestamp, ['delay' => $delay]);
            }
            if ($event->schedule !== '' && !$this->scheduleRegistry->hasSchedule($event->schedule)) {
                $problems[] = new Problem(
                    'unknown-schedule',
                    $event->hook,
                    $event->timestamp,
                    ['schedule' => $event->schedule, 'delay' => $delay],
                );
            }
        }

        // Invalid entries
        foreach ($this->table->invalidEntries() as $invalid) {
            $problems[] = new Problem(
                'invalid-entry',
                null,
                null,
                ['key' => $invalid['key']],
            );
        }

        return new Report($problems);
    }

    /**
     * Returns the nearest scheduled time for the given hook, or null if the
     * hook has no events.
     */
    public function next(string $hook): ?int
    {
        return $this->table->next($hook);
    }
}
