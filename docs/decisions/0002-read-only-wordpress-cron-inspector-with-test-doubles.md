# Read-only WordPress cron inspector with test doubles

Status: accepted (generated, pending human review)

## Context

We need to analyze the WordPress cron option without modifying it and without requiring a running WordPress instance for development and testing.

## Decision

Abstract WordPress callbacks behind HookRegistry and ScheduleRegistry interfaces, and implement safe fallbacks that return false when the functions are unavailable. The Inspector only reads from a pre-parsed CronTable and never calls mutating WordPress functions.

## Consequences

The library is fully testable outside WordPress; tests use fixed clocks and in-memory registries. It cannot accidentally modify the site. The fallback registries mark every hook as orphan and every schedule as unknown when WordPress is absent, which is acceptable for inspection in non-WordPress environments or when a custom registry is provided.
