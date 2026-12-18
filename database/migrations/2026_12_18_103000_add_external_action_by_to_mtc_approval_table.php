<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mtc_approval', function (Blueprint $table) {
            if (!Schema::hasColumn('mtc_approval', 'external_action_by_id')) {
                $table->unsignedBigInteger('external_action_by_id')->nullable()->after('action_by');
            }
            if (!Schema::hasColumn('mtc_approval', 'external_action_by_name')) {
                $table->string('external_action_by_name', 120)->nullable()->after('external_action_by_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('mtc_approval', function (Blueprint $table) {
            $cols = array_values(array_filter([
                Schema::hasColumn('mtc_approval', 'external_action_by_id') ? 'external_action_by_id' : null,
                Schema::hasColumn('mtc_approval', 'external_action_by_name') ? 'external_action_by_name' : null,
            ]));

            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
