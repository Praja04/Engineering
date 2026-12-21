<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('eng_utility_projects', 'bagian')) {
            Schema::table('eng_utility_projects', function (Blueprint $table) {
                $table->string('bagian', 50)->default('EUT')->after('nomor_project')->index();
            });
        }

        // Pastikan seluruh data project eksisting (sebelumnya Utility) masuk ke bagian EUT
        DB::table('eng_utility_projects')
            ->whereNull('bagian')
            ->orWhere('bagian', '')
            ->orWhere('bagian', 'Utility')
            ->update(['bagian' => 'EUT']);
    }

    public function down(): void
    {
        if (Schema::hasColumn('eng_utility_projects', 'bagian')) {
            Schema::table('eng_utility_projects', function (Blueprint $table) {
                $table->dropIndex(['bagian']);
                $table->dropColumn('bagian');
            });
        }
    }
};
