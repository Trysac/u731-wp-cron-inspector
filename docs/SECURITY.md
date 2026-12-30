# Threat model

`wp-cron-inspector` is a read-only analysis library.

## Defended

- The library does not write to the WordPress database, schedule or unschedule events, delete events, call mutating WordPress functions, execute callbacks, or perform network I/O.
- WordPress access is limited to the read-only functions `has_action()` and `wp_get_schedules()`, guarded by `function_exists()`. The WordPress registries return `false` when those functions are unavailable.
- `CronTable::fromArray()` validates the raw array structure without emitting PHP warnings. Damaged entries are recorded as `invalid-entry` problems with their keys.
- The library performs no recursion, and all data is held in memory only for the duration of the inspection.

## Not defended

- The caller supplies the raw cron option array. The library does not verify that the array came from a WordPress database or that the source is untrusted.
- Hook names, arguments, schedule slugs, and keys are not sanitized. They are used for comparison and reporting only and are never executed.
- There is no authentication or authorization layer; the library is not an HTTP endpoint or admin screen.
- There is no explicit input size limit. Memory use is proportional to the supplied array and the events it contains.
- `Duration::format()` throws `InvalidArgumentException` for a negative duration. `Report::toJson()` replaces bytes that are not valid UTF-8 with U+FFFD.

## Input assumptions

The only input is the raw cron option array provided by the caller. The library validates structure but does not sanitize hook names, arguments, or schedule slugs; these values are only compared and reported, never executed.

## Resource limits

The cron table is expected to be small. The library performs no recursion and applies no explicit size limit. Duplicate detection serializes event arguments and hashes them with `md5()`.

## Error handling

Malformed entries are recorded as `invalid-entry` problems and do not cause PHP warnings from `CronTable`. `Duration::format()` rejects negative values with `InvalidArgumentException`. `Report::toJson()` replaces bytes that are not valid UTF-8, so one damaged key cannot stop the report.
