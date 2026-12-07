<?php

namespace App\Enums;

/**
 * The lifecycle of a resident complaint.
 *
 * The status used to exist as four separate copies of the same rule: a label
 * list in ComplaintController, a badge-colour list beside it, a fallback in
 * ComplaintTracker, and a match in each dashboard that decided how many
 * progress dots to light. Copies drift — adding a status to the labels but not
 * the dots renders "In Progress" with one dot lit, and nothing fails.
 *
 * This enum is now the only place that knows what a status is called, what
 * colour it gets, and how far along the four-step tracker it sits.
 */
enum ComplaintStatus: string
{
    case Received = 'received';
    case InProgress = 'in_progress';
    case OnHold = 'on_hold';
    case Resolved = 'resolved';
    case Closed = 'closed';

    /** Human label, as shown in badges, filters and the tracker. */
    public function label(): string
    {
        return match ($this) {
            self::Received => 'Received',
            self::InProgress => 'In Progress',
            self::OnHold => 'On Hold',
            self::Resolved => 'Resolved',
            self::Closed => 'Closed',
        };
    }

    /** Badge class — mirrors the site-wide colour convention. */
    public function badge(): string
    {
        return match ($this) {
            self::Received => 'badge-cyan',
            self::InProgress => 'badge-amber',
            self::OnHold => 'badge-violet',
            self::Resolved => 'badge-green',
            self::Closed => 'badge-rose',
        };
    }

    /** Step on the four-dot tracker: received, in progress, resolved, closed. */
    public function step(): int
    {
        return match ($this) {
            self::Received => 1,
            self::InProgress, self::OnHold => 2,
            self::Resolved => 3,
            self::Closed => 4,
        };
    }

    /** A case that needs no further work from the desk. */
    public function isTerminal(): bool
    {
        return $this === self::Resolved || $this === self::Closed;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Status => label, in lifecycle order. The shape the views and the bar
     * chart already read, so they need no knowledge of the enum itself.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return static::map(fn (self $status) => $status->label());
    }

    /** @return array<string, string> status => badge class */
    public static function badges(): array
    {
        return static::map(fn (self $status) => $status->badge());
    }

    /* -------- tolerant lookups for values that came out of the database or a
       request. A stored status is a bare string; an unknown one must render as
       something readable rather than blow up the page. -------- */

    public static function labelFor(?string $status): string
    {
        return static::tryFrom((string) $status)?->label()
            ?? ucfirst(str_replace('_', ' ', (string) $status));
    }

    public static function badgeFor(?string $status): string
    {
        return static::tryFrom((string) $status)?->badge() ?? 'badge-neutral';
    }

    public static function stepFor(?string $status): int
    {
        return static::tryFrom((string) $status)?->step() ?? 1;
    }

    public static function isTerminalStatus(?string $status): bool
    {
        return (bool) static::tryFrom((string) $status)?->isTerminal();
    }

    /** @return array<string, mixed> */
    private static function map(callable $fn): array
    {
        $mapped = [];

        foreach (self::cases() as $case) {
            $mapped[$case->value] = $fn($case);
        }

        return $mapped;
    }
}
