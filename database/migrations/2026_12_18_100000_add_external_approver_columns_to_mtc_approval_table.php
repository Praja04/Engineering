<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mtc_approval', function (Blueprint $table) {
            $table->dropForeign(['approver_id']);
        });

        Schema::table('mtc_approval', function (Blueprint $table) {
            $table->unsignedBigInteger('approver_id')->nullable()->change();
            $table->foreign('approver_id')->references('id')->on('users')->nullOnDelete();

            if (!Schema::hasColumn('mtc_approval', 'source_app')) {
                $table->string('source_app', 50)->nullable()->after('role');
            }
            if (!Schema::hasColumn('mtc_approval', 'external_approver_id')) {
                $table->unsignedBigInteger('external_approver_id')->nullable()->after('approver_id');
            }
            if (!Schema::hasColumn('mtc_approval', 'external_approver_name')) {
                $table->string('external_approver_name', 120)->nullable()->after('external_approver_id');
            }

            $table->index(['source_app', 'external_approver_id', 'status'], 'mtc_approval_ext_idx');
        });
    }

    public function down(): void
    {
        Schema::table('mtc_approval', function (Blueprint $table) {
            $table->dropIndex('mtc_approval_ext_idx');

            $cols = array_values(array_filter([
                Schema::hasColumn('mtc_approval', 'source_app') ? 'source_app' : null,
                Schema::hasColumn('mtc_approval', 'external_approver_id') ? 'external_approver_id' : null,
                Schema::hasColumn('mtc_approval', 'external_approver_name') ? 'external_approver_name' : null,
            ]));

            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
