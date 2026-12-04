<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Issues a QR identity to residents who were created before the code was
 * generated automatically — the seeded accounts in particular, whose
 * "My QR Code" page was blank.
 *
 * Written against the query builder rather than the User model so this
 * migration keeps working if the model changes later.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('role', 'resident')
            ->whereNull('qr_code')
            ->orderBy('id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('users')
                        ->where('id', $row->id)
                        ->update(['qr_code' => $this->uniqueCode()]);
                }
            });
    }

    public function down(): void
    {
        // An issued code is an identity, not schema. Leave it in place.
    }

    /** 80 random bits as upper-case hex, retried until no row holds it. */
    private function uniqueCode(): string
    {
        do {
            $code = 'RES-'.strtoupper(bin2hex(random_bytes(10)));
        } while (DB::table('users')->where('qr_code', $code)->exists());

        return $code;
    }
};
