<?php

declare(strict_types=1);

namespace Trysac\WpCronInspector;

/**
 * Provides the current Unix timestamp for the inspector.
 */
interface Clock
{
    /**
     * Returns the current Unix timestamp.
     */
    public function now(): int;
}
