# wp-cron-inspector

Reads the WordPress cron option array and reports **late**, **duplicated**, **orphaned**, **unknown-schedule** and **invalid-entry** problems, with the reason and the time since each event was due.

> [!NOTE]
> This library is **read-only**. It never schedules, unschedules, or deletes events, and it never writes to the `cron` option.

## Installation

The package is not published yet. Install it directly from the repository:

```bash
composer config repositories.wp-cron-inspector vcs https://github.com/Trysac/u731-wp-cron-inspector
composer require trysac/u731-wp-cron-inspector:dev-main
```

## Usage

```php
use Trysac\WpCronInspector\{CronTable, Inspector, SystemClock, WordPressHookRegistry, WordPressScheduleRegistry};

$raw = get_option('cron');
$table = CronTable::fromArray(is_array($raw) ? $raw : []);
$inspector = new Inspector($table, new SystemClock(), new WordPressHookRegistry(), new WordPressScheduleRegistry());
$report = $inspector->inspect();
echo $report->toText(), PHP_EOL;
foreach ($report->problems() as $problem) {
    echo $problem->label(), ': ', $problem->reason(), PHP_EOL;
}
```

For a table with two late events, one event scheduled twice and one event left by a removed plugin, it prints:

```text
2 late, 1 duplicate, 1 orphan
late mail_queue: the event has not run; due 1h 0m 0s ago
late send_digest: the event has not run; due 1h 0m 0s ago
duplicate sync: 2 events have the same arguments
orphan old_plugin_task: no callback is registered for the hook
```

`$report->toJson()` returns the same problems as JSON, with the code, reason, hook, time and details of each one.
Run it where the plugins and the theme are loaded: a hook added only on some requests looks orphaned in the others.

The WordPress functions (`has_action`, `wp_get_schedules`) are replaced with test doubles in the test suite. This library has not been executed inside a real WordPress site; it is verified with unit tests using fixed clocks and in-memory registries.

## How to verify

Run every quality gate locally:

```bash
composer install
php scripts/check.php
```

Run only the test suite:

```bash
php vendor/bin/phpunit
```

## Public API

- `Inspector` — constructor `(CronTable $table, Clock $clock, HookRegistry $hookRegistry, ScheduleRegistry $scheduleRegistry, int $margin = 60)`. `inspect(): Report` runs every check. `next(string $hook): ?int` returns the nearest scheduled time for the hook or `null`. The `margin` option is the number of seconds an event may be late before it is reported; an event is late when `now - timestamp > margin`. A negative margin throws `InvalidArgumentException`.
- `CronTable` — `fromArray(array $raw): self` parses the raw cron option array. It ignores the `version` key, validates each entry without emitting PHP warnings, and records damaged entries. `events(): list<ScheduledEvent>`, `invalidEntries(): list<array{key: string}>`, `next(string $hook): ?int`.
- `Problem` — immutable value object with `code`, `hook`, `time`, `details(): array` `severity(): int`, `label(): string` (`orphan old_plugin_task`) and `reason(): string`. Every problem with a time has `details()['delay']`, the seconds since the event was due (`0` when it is not due yet). Codes are `late`, `duplicate`, `orphan`, `unknown-schedule`, and `invalid-entry`.
- `Report` — `problems(): list<Problem>`, `toJson(): string`, `toText(): string`. Problems are ordered by severity, hook, and time. `toJson()` replaces bytes that are not valid UTF-8 with U+FFFD.
- `ScheduledEvent` — immutable event with `timestamp`, `hook`, `schedule`, `args`, `interval`, and `key`.
- `HookRegistry` — `hasAction(string $hook): bool`. `WordPressHookRegistry` delegates to `has_action()` and returns `false` when the function is not defined.
- `ScheduleRegistry` — `hasSchedule(string $schedule): bool`. `WordPressScheduleRegistry` delegates to `wp_get_schedules()` and returns `false` when the function is not defined.
- `Clock` — `now(): int`. `SystemClock` returns `time()`.
- `Duration::format(int $seconds): string` formats a duration as `1h 0m 0s`, `59s`, and similar. It throws `InvalidArgumentException` for a negative duration.

The parser validates structure but does not sanitize hook names, arguments, or schedule slugs; those values are used for comparison and reporting only. There is no explicit input size limit.

## Security

See [docs/SECURITY.md](docs/SECURITY.md) for the threat model.
