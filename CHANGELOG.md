# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project
adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- Added the WordPress cron inspector library that reports late, duplicate, orphan, unknown-schedule, and invalid-entry problems.
- Added `Problem::label()` and `Problem::reason()`, and the time since the event was due in every dated problem.
- Initial project structure from the factory utility template.
