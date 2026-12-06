<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE personal_access_tokens ALTER COLUMN id DROP DEFAULT');
        DB::statement('ALTER TABLE personal_access_tokens ALTER COLUMN id TYPE VARCHAR(40) USING id::text');
        DB::statement('DROP SEQUENCE IF EXISTS personal_access_tokens_id_seq');
    }

    public function down(): void
    {
        DB::statement('DELETE FROM personal_access_tokens');
        DB::statement('ALTER TABLE personal_access_tokens ALTER COLUMN id TYPE BIGINT USING id::bigint');
        DB::statement('CREATE SEQUENCE IF NOT EXISTS personal_access_tokens_id_seq OWNED BY personal_access_tokens.id');
        DB::statement("ALTER TABLE personal_access_tokens ALTER COLUMN id SET DEFAULT nextval('personal_access_tokens_id_seq')");
    }
};
