<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('permissions')) {
            DB::table('permissions')->updateOrInsert(
                ['name' => 'ppt_weekly_view'],
                [
                    'display_name' => 'PPT Weekly',
                    'group' => 'PPT Weekly',
                    'description' => 'Akses Menu & Studio Presentasi PPT Weekly Engineering',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('permissions')) {
            DB::table('permissions')->where('name', 'ppt_weekly_view')->delete();
        }
    }
};
