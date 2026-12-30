<?php

declare(strict_types=1);

namespace Trysac\WpCronInspector;

/**
 * Knows whether a WordPress action hook has at least one registered callback.
 */
interface HookRegistry
{
    /**
     * Returns true when the hook has at least one registered callback.
     */
    public function hasAction(string $hook): bool;
}
