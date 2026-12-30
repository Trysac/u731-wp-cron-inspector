# Testing

## Running

```sh
php vendor/bin/phpunit
php scripts/check.php
```

## Policy

- Tests exercise the public API and assert returned values and expected exceptions.
- Tests are deterministic: they use fixed clocks and in-memory registries, and they perform no network access. `RegistryTest::testSystemClockReturnsCurrentTime()` checks `SystemClock::now()` against the `time()` bounds around the call.
- WordPress functions are replaced with local function stubs in the test files.
- The no-writes test calls every check and asserts that `wp_schedule_event`, `wp_unschedule_event`, and `update_option` receive `0` calls through `InspectorWriteSpy`.

## Tiers

There is one tier: PHPUnit tests in `tests/`, run locally. There are no conformance or external-service tests.

## Layout

Tests live in `tests/` in the namespace `Trysac\WpCronInspector\Tests`.

- `CronTableTest.php` — parses valid tables and ignores `version`; records damaged timestamp, hook, event, missing schedule, and non-array args entries; confirms no PHP warnings for damaged input; accepts `false` as a one-off schedule; checks `next()` returns the nearest timestamp or `null`.
- `InspectorTest.php` — reports a late event with delay `3600`; checks the default `60` second margin; detects duplicates and reports both times; reports orphan and unknown-schedule events; ignores `version` and reports invalid entries; checks `next()`; confirms no writes with the write spy.
- `RegistryTest.php` — checks `SystemClock`, `WordPressHookRegistry::hasAction()` delegation to `has_action()`, and `WordPressScheduleRegistry::hasSchedule()` delegation to `wp_get_schedules()` using local stubs.
- `ReportTest.php` — checks deterministic JSON ordering by severity, hook, and time; checks `toText()` counts and the empty report; checks `Duration::format()` for `0`, `59`, `3600`, and `90061`; checks that negative durations throw `InvalidArgumentException`.
- `ReadmeTest.php` — runs the README example as written and compares its output with the block below it.
- `TextTest.php` — checks `toText()` counts every code in severity order and formats a single-problem report.
- `TextPropertiesTest.php` — checks that input order does not change JSON or text output and that repeated `toJson()` calls return identical bytes.
