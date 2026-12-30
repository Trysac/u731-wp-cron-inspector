<?php

declare(strict_types=1);

namespace Trysac\WpCronInspector\Tests {
    use PHPUnit\Framework\TestCase;
    use Trysac\WpCronInspector\SystemClock;
    use Trysac\WpCronInspector\WordPressHookRegistry;
    use Trysac\WpCronInspector\WordPressScheduleRegistry;

    final class RegistryTest extends TestCase
    {
        public function testSystemClockReturnsCurrentTime(): void
        {
            $clock = new SystemClock();
            $before = time();
            $now = $clock->now();
            $after = time();
            self::assertGreaterThanOrEqual($before, $now);
            self::assertLessThanOrEqual($after, $now);
        }

        public function testWordPressHookRegistryDelegatesToHasAction(): void
        {
            $registry = new WordPressHookRegistry();

            \RegistryStubState::$hasActionResult = 10;
            self::assertTrue($registry->hasAction('anything'));

            \RegistryStubState::$hasActionResult = 0;
            self::assertTrue($registry->hasAction('anything'));

            \RegistryStubState::$hasActionResult = false;
            self::assertFalse($registry->hasAction('anything'));
        }

        public function testWordPressScheduleRegistryDelegatesToWpGetSchedules(): void
        {
            $registry = new WordPressScheduleRegistry();
            self::assertTrue($registry->hasSchedule('daily'));
            self::assertFalse($registry->hasSchedule('hourly'));
        }
    }
}

namespace {
    final class RegistryStubState
    {
        public static int|false $hasActionResult = false;

        /** @var list<string> */
        public static array $hooksWithoutAction = [];
    }

    if (!function_exists('has_action')) {
        function has_action(mixed ...$args): int|false
        {
            return in_array($args[0] ?? null, \RegistryStubState::$hooksWithoutAction, true)
                ? false
                : \RegistryStubState::$hasActionResult;
        }
    }

    if (!function_exists('wp_get_schedules')) {
        function wp_get_schedules(): mixed
        {
            return [
                'daily' => ['interval' => 86400],
            ];
        }
    }
}
