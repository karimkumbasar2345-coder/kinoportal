<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER reviews_rating_on_insert
            BEFORE INSERT ON reviews
            WHEN typeof(NEW.rating) <> 'integer' OR NEW.rating NOT BETWEEN 1 AND 10
            BEGIN
                SELECT RAISE(ABORT, 'Review rating must be an integer between 1 and 10.');
            END
            SQL);

        DB::unprepared(<<<'SQL'
            CREATE TRIGGER reviews_rating_on_update
            BEFORE UPDATE OF rating ON reviews
            WHEN typeof(NEW.rating) <> 'integer' OR NEW.rating NOT BETWEEN 1 AND 10
            BEGIN
                SELECT RAISE(ABORT, 'Review rating must be an integer between 1 and 10.');
            END
            SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS reviews_rating_on_update');
        DB::unprepared('DROP TRIGGER IF EXISTS reviews_rating_on_insert');
    }
};
