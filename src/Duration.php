<?php

declare(strict_types=1);

namespace Trysac\WpCronInspector;

/**
 * Formats a duration in seconds as a compact human-readable string.
 */
final class Duration
{
    /**
     * Formats a duration in seconds as hours, minutes and seconds.
     *
     * @throws \InvalidArgumentException when the duration is negative
     */
    public static function format(int $seconds): string
    {
        if ($seconds < 0) {
            throw new \InvalidArgumentException('Duration cannot be negative');
        }

        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        if ($hours > 0) {
            return sprintf('%dh %dm %ds', $hours, $minutes, $secs);
        }
        if ($minutes > 0) {
            return sprintf('%dm %ds', $minutes, $secs);
        }

        return sprintf('%ds', $secs);
    }
}
