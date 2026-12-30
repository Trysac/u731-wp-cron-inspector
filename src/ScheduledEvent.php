<?php

declare(strict_types=1);

namespace Trysac\WpCronInspector;

/**
 * Immutable representation of a single event stored in the WordPress cron table.
 */
final class ScheduledEvent
{
    /**
     * Creates a scheduled event value object.
     *
     * @param int $timestamp Unix timestamp when the event is due
     * @param string $hook action hook name
     * @param string $schedule recurring schedule slug ('' for one-off events)
     * @param array<int|string, mixed> $args arguments passed to the callback
     * @param int $interval recurrence interval in seconds (0 for one-off events)
     * @param string $key event key inside the cron table
     */
    public function __construct(
        public readonly int $timestamp,
        public readonly string $hook,
        public readonly string $schedule,
        public readonly array $args,
        public readonly int $interval,
        public readonly string $key,
    ) {}
}
