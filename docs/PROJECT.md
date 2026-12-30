# Project record

## Objective

Reads the WordPress cron table and reports late, duplicated, orphaned, unknown-schedule, and invalid-entry events, with the reason and the time since each was due.

## Scope

In scope: parsing the raw cron option array with `CronTable`; inspecting events with `Inspector`; reporting `late`, `duplicate`, `orphan`, `unknown-schedule`, and `invalid-entry` problems; deterministic `Report` JSON and text output; duration formatting with `Duration`; the `Clock`, `HookRegistry`, and `ScheduleRegistry` interfaces; and the `SystemClock`, `WordPressHookRegistry`, and `WordPressScheduleRegistry` implementations.

Out of scope: running, deleting, or scheduling events; writing to the WordPress database; a screen in the admin area; the system cron; executing callbacks; and network I/O.

## Timeline

| Date | Event                                                 |
| ---- | ----------------------------------------------------- |
| 2026 | Repository created from the factory utility template. |

## Effort metrics

Measured values only; a value that has not been measured stays "pending measurement".

| Metric                  | Value               |
| ----------------------- | ------------------- |
| Tokens (input / output) | 2164524 / 117911    |
| Hours (human)           | pending measurement |
| Cost (USD)              | 0.1950              |
