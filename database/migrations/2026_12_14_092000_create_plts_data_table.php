<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('plts_data')) {
            Schema::create('plts_data', function (Blueprint $table) {
                $table->id();
                $table->date('tanggal')->unique();
                $table->decimal('pv_kwh', 12, 2)->default(0);
                $table->decimal('energy_purchase_kwh', 12, 2)->default(0);
                $table->decimal('feed_in_kwh', 12, 2)->default(0);
                $table->decimal('load_kwh', 12, 2)->default(0);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('plts_data');
    }
};
