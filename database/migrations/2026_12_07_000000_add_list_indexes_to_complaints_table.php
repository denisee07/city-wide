<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every admin complaint list is the same query: narrow to a barangay, filter
 * by status, sort by newest, paginate. The table only ever had the two foreign
 * keys and the unique reference, so that combination fell back to a filesort
 * over the whole table — the queue got its (queue_date, status) index in an
 * earlier pass and complaints never got the equivalent.
 *
 * Both indexes lead with barangay_id because the scoped case (one officer's
 * barangay) is the common one; the city-wide view still benefits from the
 * created_at ordering through the second index.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            $table->index(['barangay_id', 'status'], 'complaints_barangay_status_index');
            $table->index(['barangay_id', 'created_at'], 'complaints_barangay_created_index');
        });
    }

    public function down(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            $table->dropIndex('complaints_barangay_status_index');
            $table->dropIndex('complaints_barangay_created_index');
        });
    }
};
