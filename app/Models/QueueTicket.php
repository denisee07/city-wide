<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class QueueTicket extends Model
{
    protected $fillable = [
        'ticket_no',
        'user_id',
        'barangay_id',
        'name_on_ticket',
        'service',
        'window',
        'status',
        'queue_date',
        'called_at',
        'served_at',
    ];

    protected function casts(): array
    {
        return [
            /* Deliberately not cast to a date. A date cast serialises the
               column as "Y-m-d 00:00:00" when writing, which MySQL's DATE
               silently truncates and SQLite does not - so the same code
               matched rows on one engine and not the other. Everything that
               writes this column already passes a Y-m-d string, and the
               comparisons in scopeForDate()/issue() are plain where() calls
               that need the stored value to be exactly that. */
            'called_at' => 'datetime',
            'served_at' => 'datetime',
        ];
    }

    public const SERVICES = [
        'document_request' => 'Document Request',
        'complaint' => 'Complaint / Concern',
        'payment' => 'Payment & Fees',
        'consultation' => 'Legal Consultation',
        'general' => 'General Inquiry',
    ];

    public const STATUSES = [
        'waiting' => 'Waiting',
        'called' => 'Now Serving',
        'serving' => 'In Progress',
        'done' => 'Done',
        'skipped' => 'Skipped',
        'no_show' => 'No Show',
    ];

    /**
     * The account behind the ticket. The foreign key must be stated: Laravel
     * would otherwise infer `resident_id` from the method name, and the column
     * is `user_id` (a walk-in slip simply leaves it null).
     */
    public function resident(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function serviceName(): string
    {
        return self::SERVICES[$this->service] ?? ucfirst($this->service);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    /** How long one transaction is assumed to take, for the wait estimate. */
    public const MINUTES_PER_TICKET = 5;

    /** How many times a colliding ticket number is retried before giving up. */
    private const ISSUE_ATTEMPTS = 3;

    /**
     * Issue a ticket, safely.
     *
     * The number is "the last one today, plus one" - a read followed by a
     * write. Two counters issuing at the same instant read the same last row,
     * and the unique index on (queue_date, ticket_no) turns the loser into a
     * 500 the official cannot do anything about. So: lock the last row inside
     * a transaction, and retry for the case where there is no row to lock yet
     * (two tickets issued onto an empty board).
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function issue(array $attributes): self
    {
        $date = $attributes['queue_date'] ?? today()->toDateString();

        for ($attempt = 1; $attempt <= self::ISSUE_ATTEMPTS; $attempt++) {
            try {
                return DB::transaction(function () use ($attributes, $date) {
                    $last = static::query()
                        ->where('queue_date', $date)
                        ->where('ticket_no', 'like', 'A-%')
                        ->orderByDesc('id')
                        ->lockForUpdate()
                        ->value('ticket_no');

                    $seq = $last ? ((int) substr($last, 2)) + 1 : 1;

                    return static::create([
                        ...$attributes,
                        'queue_date' => $date,
                        'ticket_no' => 'A-'.str_pad((string) $seq, 3, '0', STR_PAD_LEFT),
                    ]);
                });
            } catch (QueryException $e) {
                if (! self::isDuplicateKey($e)) {
                    throw $e;
                }
            }
        }

        throw new \RuntimeException('Could not issue a queue ticket: the ticket number kept colliding.');
    }

    /** Did the database reject the insert because the number was taken? */
    private static function isDuplicateKey(QueryException $e): bool
    {
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        return in_array($driverCode, [1062, 19], true)   // MySQL, SQLite
            || str_contains(strtoupper($e->getMessage()), 'UNIQUE');
    }

    /**
     * The number that would be issued next - a hint for the desk, not a promise.
     */
    public static function nextNumber(string $date): string
    {
        $last = static::query()
            ->where('queue_date', $date)
            ->where('ticket_no', 'like', 'A-%')
            ->orderByDesc('id')
            ->value('ticket_no');

        $seq = $last ? ((int) substr($last, 2)) + 1 : 1;

        return 'A-'.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Position and estimated wait for every ticket in an ordered list.
     *
     * The views called positionInLine() and waitMinutes() once per row, which
     * is two COUNT queries per resident in line - and it gets worse the
     * longer the line gets. One pass over the ordered collection answers the
     * same question with no queries at all.
     *
     * @param  iterable<self>  $tickets  ordered the way they will be served
     * @return array<int, array{position: int, wait: int}> ticket id => metrics
     */
    public static function lineMetrics(iterable $tickets): array
    {
        $metrics = [];
        $position = 0;

        foreach ($tickets as $ticket) {
            $position++;

            $metrics[$ticket->id] = [
                'position' => $position,
                'wait' => ($position - 1) * self::MINUTES_PER_TICKET,
            ];
        }

        return $metrics;
    }

    /**
     * Position in the line, for a single ticket.
     *
     * For a list, use lineMetrics() instead - this is one query per call.
     */
    public function positionInLine(): int
    {
        return static::query()
            ->where('queue_date', $this->dateKey())
            ->where('status', 'waiting')
            ->where('id', '<=', $this->id)
            ->count();
    }

    public function waitMinutes(): int
    {
        return max(0, ($this->positionInLine() - 1) * self::MINUTES_PER_TICKET);
    }

    public function scopeForDate($query, ?Carbon $date = null)
    {
        /* Plain where(), not whereDate(): whereDate compiles to
           date(queue_date) = ?, which cannot use the index on queue_date and
           made every queue screen a full table scan. */
        return $query->where('queue_date', ($date ?? Carbon::today())->toDateString());
    }

    /** The queue date as the string the column stores. */
    private function dateKey(): string
    {
        $value = $this->queue_date;

        return match (true) {
            $value instanceof \DateTimeInterface => $value->format('Y-m-d'),
            is_string($value) && $value !== '' => substr($value, 0, 10),
            default => today()->toDateString(),
        };
    }
}
