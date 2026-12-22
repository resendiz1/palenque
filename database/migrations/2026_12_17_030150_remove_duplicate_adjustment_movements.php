<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            DELETE m1 FROM movements m1
            JOIN movements m2
              ON m1.id <> m2.id
             AND m1.user_id = m2.user_id
             AND m1.type = 'ajuste'
             AND m1.amount = m2.amount
             AND m1.status = m2.status
             AND COALESCE(m1.reference, '') = COALESCE(m2.reference, '')
             AND m1.created_at = m2.created_at
             AND m1.reviewed_by IS NULL
             AND m2.reviewed_by IS NOT NULL
        SQL);
    }

    public function down(): void
    {
        //
    }
};
