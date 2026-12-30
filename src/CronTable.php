<?php

declare(strict_types=1);

namespace Trysac\WpCronInspector;

/**
 * Parses the raw WordPress cron option array into a list of events and
 * records damaged entries without ever emitting PHP warnings.
 */
final class CronTable
{
    /** @var list<ScheduledEvent> */
    private array $events = [];

    /** @var list<array{key: string}> */
    private array $invalidEntries = [];

    private function __construct() {}

    /**
     * Parses the raw cron option array.
     *
     * @param array<string|int, mixed> $raw the raw cron option value
     */
    public static function fromArray(array $raw): self
    {
        $table = new self();
        $table->parse($raw);

        return $table;
    }

    /**
     * Returns all valid scheduled events in deterministic order.
     *
     * @return list<ScheduledEvent>
     */
    public function events(): array
    {
        return $this->events;
    }

    /**
     * Returns the keys of damaged entries found while parsing.
     *
     * @return list<array{key: string}>
     */
    public function invalidEntries(): array
    {
        return $this->invalidEntries;
    }

    /**
     * Returns the earliest scheduled time for the given hook, or null if
     * the hook has no events in the table.
     */
    public function next(string $hook): ?int
    {
        $min = null;
        foreach ($this->events as $event) {
            if ($event->hook !== $hook) {
                continue;
            }
            if ($min === null || $event->timestamp < $min) {
                $min = $event->timestamp;
            }
        }

        return $min;
    }

    /**
     * @param array<string|int, mixed> $raw
     */
    private function parse(array $raw): void
    {
        foreach ($raw as $key => $value) {
            if ($key === 'version') {
                continue;
            }

            // The key must be a positive integer timestamp.
            $numericKey = is_int($key) || ctype_digit($key);
            if (!$numericKey || (int) $key <= 0) {
                $this->invalidEntries[] = ['key' => (string) $key];
                continue;
            }
            $timestamp = (int) $key;

            if (!is_array($value)) {
                $this->invalidEntries[] = ['key' => (string) $key];
                continue;
            }

            foreach ($value as $hook => $events) {
                if (!is_string($hook) || $hook === '') {
                    $this->invalidEntries[] = ['key' => $timestamp . '/' . (string) $hook];
                    continue;
                }

                if (!is_array($events)) {
                    $this->invalidEntries[] = ['key' => $timestamp . '/' . $hook];
                    continue;
                }

                foreach ($events as $eventKey => $event) {
                    if (!is_array($event)) {
                        $this->invalidEntries[] = ['key' => $timestamp . '/' . $hook . '/' . (string) $eventKey];
                        continue;
                    }

                    $schedule = $event['schedule'] ?? null;
                    if ($schedule === false) {
                        $schedule = '';
                    }
                    $args = $event['args'] ?? null;
                    $interval = $event['interval'] ?? 0;

                    if (!is_string($schedule) || !is_array($args) || !is_int($interval)) {
                        $this->invalidEntries[] = ['key' => $timestamp . '/' . $hook . '/' . (string) $eventKey];
                        continue;
                    }

                    $this->events[] = new ScheduledEvent(
                        $timestamp,
                        $hook,
                        $schedule,
                        $args,
                        $interval,
                        (string) $eventKey,
                    );
                }
            }
        }

        // Deterministic order for later processing.
        usort(
            $this->events,
            static function (ScheduledEvent $a, ScheduledEvent $b): int {
                $byTimestamp = $a->timestamp <=> $b->timestamp;
                if ($byTimestamp !== 0) {
                    return $byTimestamp;
                }
                $byHook = strcmp($a->hook, $b->hook);
                if ($byHook !== 0) {
                    return $byHook;
                }

                return strcmp($a->key, $b->key);
            },
        );
    }
}
