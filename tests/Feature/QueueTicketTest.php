<?php

namespace Tests\Feature;

use App\Models\QueueTicket;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * QueueTicket::issue() is a read-then-write inside a transaction with a retry
 * for the case where there is no last row to lock. The unique index on
 * (queue_date, ticket_no) is what actually stops two counters issuing the same
 * number, and that pairing is the only thing standing between a busy morning
 * at the barangay hall and a 500 the clerk cannot explain.
 */
class QueueTicketTest extends TestCase
{
    use RefreshDatabase;

    private function issue(array $overrides = []): QueueTicket
    {
        return QueueTicket::issue(array_merge([
            'name_on_ticket' => 'Walk-in',
            'service' => 'general',
            'status' => 'waiting',
        ], $overrides));
    }

    public function test_it_numbers_tickets_in_sequence_for_the_day(): void
    {
        $this->assertSame('A-001', $this->issue()->ticket_no);
        $this->assertSame('A-002', $this->issue()->ticket_no);
        $this->assertSame('A-003', $this->issue()->ticket_no);
    }

    public function test_the_sequence_restarts_each_day(): void
    {
        $this->issue();
        $this->issue();

        $tomorrow = $this->issue(['queue_date' => today()->addDay()->toDateString()]);

        $this->assertSame('A-001', $tomorrow->ticket_no);
    }

    public function test_the_database_rejects_a_duplicate_number_on_the_same_day(): void
    {
        $first = $this->issue();

        $this->expectException(QueryException::class);

        QueueTicket::create([
            'ticket_no' => $first->ticket_no,
            'name_on_ticket' => 'Second counter',
            'service' => 'general',
            'status' => 'waiting',
            'queue_date' => $first->queue_date,
        ]);
    }

    public function test_next_number_hints_at_the_following_ticket(): void
    {
        $this->assertSame('A-001', QueueTicket::nextNumber(today()->toDateString()));

        $this->issue();

        $this->assertSame('A-002', QueueTicket::nextNumber(today()->toDateString()));
    }

    public function test_line_metrics_agree_with_the_per_ticket_helpers(): void
    {
        $this->issue();
        $second = $this->issue();
        $third = $this->issue();

        $line = QueueTicket::forDate()->where('status', 'waiting')->orderBy('id')->get();
        $metrics = QueueTicket::lineMetrics($line);

        $this->assertSame([1, 2, 3], array_column($metrics, 'position'));
        $this->assertSame([0, 5, 10], array_column($metrics, 'wait'));

        /* The bulk helper and the single-ticket helper must not disagree, or
           the dashboard and the resident's own card show different answers. */
        $this->assertSame(3, $third->positionInLine());
        $this->assertSame(10, $third->waitMinutes());
        $this->assertSame(5, $second->waitMinutes());
    }
}
