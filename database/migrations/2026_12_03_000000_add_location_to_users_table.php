<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The point a resident's account was registered from.
 *
 * Registration used to ask for a purok from a fixed dropdown - a number many
 * people do not know offhand, and one the barangay has to verify anyway. The
 * form now takes a single position reading instead: the nearest barangay is
 * picked from it, and the raw point is kept so the officer at the counter can
 * confirm the purok during verification.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('address');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });
    }
};
