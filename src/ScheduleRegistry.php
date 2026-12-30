<?php

declare(strict_types=1);

namespace Trysac\WpCronInspector;

/**
 * Knows whether a cron schedule is registered in WordPress.
 */
interface ScheduleRegistry
{
    /**
     * Returns true when the schedule is registered.
     */
    public function hasSchedule(string $schedule): bool;
}
