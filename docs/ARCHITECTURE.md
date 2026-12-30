# Architecture

`wp-cron-inspector` is a read-only analysis library for the WordPress cron option. It parses the option array, creates an immutable event list, applies rules, and produces a deterministically ordered `Report`.

## Components

- **`CronTable`** parses the raw array with `CronTable::fromArray()`. It ignores the `version` key and validates every entry without emitting PHP warnings. The timestamp key must be a positive integer or digit string, its value must be an array, each hook must be a non-empty string, each hook value must be an array, and each event must be an array. Within an event, `schedule` must be a string or `false` (converted to `''`), `args` must be an array, and `interval` must be an integer when present (default `0`). Invalid entries are recorded as `invalid-entry` candidates with keys such as `bad`, `123/hook`, and `123/hook/eventkey`. `events()` returns `ScheduledEvent` objects sorted by timestamp, hook, and key. `invalidEntries()` returns damaged keys. `next(string $hook)` returns the earliest timestamp for the hook or `null`.
- **`Inspector`** applies the checks:
  - *Late*: an event is late when `clock->now() - event->timestamp > margin` (default `60` seconds). Every problem with a time carries `details['delay']`, never negative.
  - *Duplicate*: events are grouped by `hook . '|' . md5(serialize(args))`. A group with two or more events produces one `duplicate` problem; `details['times']` contains the sorted timestamps and the problem time is the earliest timestamp.
  - *Orphan*: the event hook has no registered callback according to `HookRegistry::hasAction()`.
  - *Unknown schedule*: the event has a non-empty schedule slug that `ScheduleRegistry::hasSchedule()` does not know.
  - *Invalid entry*: every entry recorded by `CronTable::invalidEntries()` becomes an `invalid-entry` problem with `details['key']`.
  `Inspector::next(string $hook)` delegates to `CronTable::next()`.
- **`ScheduledEvent`** is an immutable value object with `timestamp`, `hook`, `schedule`, `args`, `interval`, and `key`.
- **`Problem`** is an immutable value object with `code`, `hook`, `time`, `details()`, `severity()`, `label()`, and `reason()`. Severity ranks are `late` = 1, `duplicate` = 2, `orphan` = 3, `unknown-schedule` = 4, `invalid-entry` = 5, and unknown codes = 999.
- **`Report`** sorts problems by severity, hook (with `null` treated as `''`), and time (with `null` treated as `PHP_INT_MAX`). `toJson()` emits sorted objects with `code`, `reason`, optional `hook`, optional `time`, and optional `details` when non-empty. `toText()` returns counts in the fixed order `late`, `duplicate`, `orphan`, `unknown-schedule`, `invalid-entry`, for example `2 late, 1 duplicate, 1 orphan`.
- **`Duration`** formats seconds as `1h 0m 0s`, `59s`, and similar, and rejects negative values with `InvalidArgumentException`.
- **Interfaces and implementations** — `Clock` (`SystemClock` uses `time()`), `HookRegistry` (`WordPressHookRegistry` uses `has_action()` when available), and `ScheduleRegistry` (`WordPressScheduleRegistry` uses `wp_get_schedules()` when available). The WordPress implementations return `false` when their WordPress function is not defined.

## Design decisions

- **No WordPress side effects.** The library never calls `wp_schedule_event`, `wp_unschedule_event`, or `update_option`. It reads the pre-parsed cron array supplied by the caller.
- **WordPress access behind interfaces.** Tests use fixed clocks and in-memory registries; the WordPress implementations delegate only to read-only WordPress functions and are safe outside WordPress.
- **Determinism.** Event order, problem order, JSON output, and text output are stable for identical input.
- **Input limits.** The cron table is expected to be small. The library applies no explicit size limit and does not recurse; malformed entries are handled gracefully.
