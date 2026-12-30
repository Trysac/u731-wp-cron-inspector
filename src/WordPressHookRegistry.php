<?php

declare(strict_types=1);

namespace Trysac\WpCronInspector;

/**
 * Hook registry that delegates to WordPress' has_action().
 *
 * This class is safe to use outside WordPress: if has_action() is not defined,
 * it always returns false.
 */
final class WordPressHookRegistry implements HookRegistry
{
    /**
     * Returns true when WordPress' has_action() reports a callback.
     */
    public function hasAction(string $hook): bool
    {
        return function_exists('has_action') && false !== has_action($hook);
    }
}
