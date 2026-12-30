<?php

declare(strict_types=1);

namespace Trysac\WpCronInspector;

/**
 * Clock implementation that delegates to PHP's time() function.
 */
final class SystemClock implements Clock
{
    /**
     * Returns the current Unix timestamp from PHP's clock.
     */
    public function now(): int
    {
        return time();
    }
}
