<?php

declare(strict_types=1);

namespace Trysac\WpCronInspector\Tests {
    use PHPUnit\Framework\TestCase;
    use Trysac\WpCronInspector\Clock;
    use Trysac\WpCronInspector\CronTable;
    use Trysac\WpCronInspector\HookRegistry;
    use Trysac\WpCronInspector\Inspector;
    use Trysac\WpCronInspector\Problem;
    use Trysac\WpCronInspector\ScheduleRegistry;

    final class InspectorTest extends TestCase
    {
        private const NOW = 1000000;

        private function fixedClock(int $now = self::NOW): Clock
        {
            return new class ($now) implements Clock {
                public function __construct(private int $now) {}
                public function now(): int
                {
                    return $this->now;
                }
            };
        }

        /**
         * @param list<string> $hooksWithAction
         */
        private function hookRegistry(array $hooksWithAction = []): HookRegistry
        {
            return new class ($hooksWithAction) implements HookRegistry {
                /** @param list<string> $hooks */
                public function __construct(private array $hooks) {}
                public function hasAction(string $hook): bool
                {
                    return in_array($hook, $this->hooks, true);
                }
            };
        }

        /**
         * @param list<string> $schedules
         */
        private function scheduleRegistry(array $schedules = []): ScheduleRegistry
        {
            return new class ($schedules) implements ScheduleRegistry {
                /** @param list<string> $schedules */
                public function __construct(private array $schedules) {}
                public function hasSchedule(string $schedule): bool
                {
                    return in_array($schedule, $this->schedules, true);
                }
            };
        }

        public function testLateEventIsReportedWithDelay3600(): void
        {
            $cron = [
                996400 => [
                    'test_hook' => [
                        'some_key' => [
                            'schedule' => '',
                            'args' => [],
                        ],
                    ],
                ],
            ];

            $inspector = new Inspector(
                CronTable::fromArray($cron),
                $this->fixedClock(),
                $this->hookRegistry(['test_hook']),
                $this->scheduleRegistry(),
            );

            $report = $inspector->inspect();
            $problems = $report->problems();

            self::assertCount(1, $problems);
            $problem = $problems[0];
            self::assertSame('late', $problem->code);
            self::assertSame('test_hook', $problem->hook);
            self::assertSame(996400, $problem->time);
            self::assertSame(3600, $problem->details()['delay'] ?? null);
            self::assertSame('late test_hook', $problem->label());
            self::assertSame('the event has not run; due 1h 0m 0s ago', $problem->reason());
        }

        public function testLatenessRespectsDefaultMargin(): void
        {
            $cron = [
                999941 => [
                    'hook_a' => ['k1' => ['schedule' => '', 'args' => []]],
                ],
                999939 => [
                    'hook_b' => ['k2' => ['schedule' => '', 'args' => []]],
                ],
            ];

            $inspector = new Inspector(
                CronTable::fromArray($cron),
                $this->fixedClock(),
                $this->hookRegistry(['hook_a', 'hook_b']),
                $this->scheduleRegistry(),
            );

            $problems = $inspector->inspect()->problems();

            self::assertCount(1, $problems);
            self::assertSame('late', $problems[0]->code, 'lateness respects the default margin');
            self::assertSame(999939, $problems[0]->time);
        }

        public function testDuplicateDetection(): void
        {
            $cron = [
                100 => [
                    'sync' => [
                        'k1' => ['schedule' => '', 'args' => ['a' => 1]],
                    ],
                ],
                200 => [
                    'sync' => [
                        'k2' => ['schedule' => '', 'args' => ['a' => 1]],
                    ],
                ],
                300 => [
                    'sync' => [
                        'k3' => ['schedule' => '', 'args' => ['a' => 2]],
                    ],
                ],
            ];

            $inspector = new Inspector(
                CronTable::fromArray($cron),
                $this->fixedClock(1000),
                $this->hookRegistry(['sync']),
                $this->scheduleRegistry(),
            );

            $problems = $inspector->inspect()->problems();
            $duplicates = array_values(array_filter(
                $problems,
                static fn(Problem $p) => $p->code === 'duplicate',
            ));

            self::assertCount(1, $duplicates);
            $duplicate = $duplicates[0];
            self::assertSame('sync', $duplicate->hook);
            self::assertSame([100, 200], $duplicate->details()['times'] ?? null);
            self::assertSame('2 events have the same arguments; due 15m 0s ago', $duplicate->reason());
        }

        public function testOrphanEvent(): void
        {
            $cron = [
                self::NOW => [
                    'old_plugin_task' => [
                        'k' => ['schedule' => '', 'args' => []],
                    ],
                ],
            ];

            $inspector = new Inspector(
                CronTable::fromArray($cron),
                $this->fixedClock(),
                $this->hookRegistry(), // no hooks have actions
                $this->scheduleRegistry(),
            );

            $problems = $inspector->inspect()->problems();

            self::assertCount(1, $problems);
            self::assertSame('orphan old_plugin_task', $problems[0]->label());
            self::assertSame('no callback is registered for the hook', $problems[0]->reason());
            self::assertSame('old_plugin_task', $problems[0]->hook);
        }

        public function testUnknownSchedule(): void
        {
            $cron = [
                self::NOW => [
                    'hook' => [
                        'k' => [
                            'schedule' => 'every_5_min',
                            'args' => [],
                            'interval' => 300,
                        ],
                    ],
                ],
            ];

            $inspector = new Inspector(
                CronTable::fromArray($cron),
                $this->fixedClock(),
                $this->hookRegistry(['hook']),
                $this->scheduleRegistry(), // empty, so no schedule is known
            );

            $problems = $inspector->inspect()->problems();

            self::assertCount(1, $problems);
            self::assertSame('unknown-schedule every_5_min', $problems[0]->label());
            self::assertSame('hook', $problems[0]->hook);
            self::assertSame('every_5_min', $problems[0]->details()['schedule'] ?? null);
        }

        public function testVersionKeyIgnoredAndInvalidEntry(): void
        {
            $raw = [
                'version' => 2,
                'not-a-timestamp' => 'garbage',
            ];

            $table = CronTable::fromArray($raw);
            $inspector = new Inspector(
                $table,
                $this->fixedClock(),
                $this->hookRegistry(),
                $this->scheduleRegistry(),
            );

            $problems = $inspector->inspect()->problems();
            $invalid = array_values(array_filter(
                $problems,
                static fn(Problem $p) => $p->code === 'invalid-entry',
            ));

            self::assertCount(1, $invalid);
            self::assertSame('invalid-entry not-a-timestamp', $invalid[0]->label());
        }

        public function testNextReturnsNearestTimeAndNull(): void
        {
            $cron = [
                500 => ['sync' => ['k1' => ['schedule' => '', 'args' => []]]],
                300 => ['sync' => ['k2' => ['schedule' => '', 'args' => []]]],
                400 => ['other' => ['k3' => ['schedule' => '', 'args' => []]]],
            ];

            $inspector = new Inspector(
                CronTable::fromArray($cron),
                $this->fixedClock(),
                $this->hookRegistry(['sync', 'other']),
                $this->scheduleRegistry(),
            );

            self::assertSame(300, $inspector->next('sync'));
            self::assertNull($inspector->next('nonexistent'));
        }

        public function testNegativeMarginIsRejected(): void
        {
            $this->expectException(\InvalidArgumentException::class);

            new Inspector(CronTable::fromArray([]), $this->fixedClock(), $this->hookRegistry(), $this->scheduleRegistry(), -1);
        }

        public function testNoWrites(): void
        {
            \InspectorWriteSpy::reset();

            $event = ['schedule' => 'every_5_min', 'args' => [], 'interval' => 300];
            $cron = [
                self::NOW - 7200 => ['hook' => ['k' => $event]],
                self::NOW => ['hook' => ['k' => $event]],
                'damaged' => true,
            ];
            $inspector = new Inspector(
                CronTable::fromArray($cron),
                $this->fixedClock(),
                $this->hookRegistry(),
                $this->scheduleRegistry(),
            );

            $report = $inspector->inspect();
            self::assertNotSame('[]', $report->toJson());
            self::assertSame(
                '1 late, 1 duplicate, 2 orphan, 2 unknown-schedule, 1 invalid-entry',
                $report->toText(),
            );
            self::assertSame(self::NOW - 7200, $inspector->next('hook'));

            self::assertSame(0, \InspectorWriteSpy::$scheduleEvent, 'wp_schedule_event calls');
            self::assertSame(0, \InspectorWriteSpy::$unscheduleEvent, 'wp_unschedule_event calls');
            self::assertSame(0, \InspectorWriteSpy::$updateOption, 'update_option calls');
        }
    }
}

namespace {
    final class InspectorWriteSpy
    {
        public static int $scheduleEvent = 0;
        public static int $unscheduleEvent = 0;
        public static int $updateOption = 0;

        public static function reset(): void
        {
            self::$scheduleEvent = 0;
            self::$unscheduleEvent = 0;
            self::$updateOption = 0;
        }
    }

    if (!function_exists('wp_schedule_event')) {
        function wp_schedule_event(mixed ...$args): bool
        {
            \InspectorWriteSpy::$scheduleEvent++;

            return true;
        }
    }

    if (!function_exists('wp_unschedule_event')) {
        function wp_unschedule_event(mixed ...$args): bool
        {
            \InspectorWriteSpy::$unscheduleEvent++;

            return true;
        }
    }

    if (!function_exists('update_option')) {
        function update_option(mixed ...$args): bool
        {
            \InspectorWriteSpy::$updateOption++;

            return true;
        }
    }
}
