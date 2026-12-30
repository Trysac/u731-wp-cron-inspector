<?php

declare(strict_types=1);

namespace Trysac\WpCronInspector;

/**
 * Schedule registry that delegates to WordPress' wp_get_schedules().
 *
 * This class is safe to use outside WordPress: if wp_get_schedules() is not
 * defined, it always returns false.
 */
final class WordPressScheduleRegistry implements ScheduleRegistry
{
    /**
     * Returns true when WordPress' wp_get_schedules() lists the schedule.
     */
    public function hasSchedule(string $schedule): bool
    {
        if (!function_exists('wp_get_schedules')) {
            return false;
        }

        $schedules = wp_get_schedules();

        return is_array($schedules) && array_key_exists($schedule, $schedules);
    }
}
