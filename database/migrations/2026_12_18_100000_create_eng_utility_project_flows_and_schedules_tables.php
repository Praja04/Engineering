<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Flow / Checklist Items per Project (5 Fase, 21 Item standar)
        Schema::create('eng_utility_project_flows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('eng_utility_projects')->onDelete('cascade');
            $table->string('fase', 20)->index(); // Fase 1 .. Fase 5
            $table->string('item_key', 60);
            $table->string('item_label', 120);
            $table->unsignedTinyInteger('urutan')->default(1);
            $table->enum('status', ['pending', 'done', 'na'])->default('pending')->index();
            $table->string('nilai_dokumen', 150)->nullable(); // Nomor MOC, Nomor IO, PR, PO, GR, dll.
            $table->text('catatan')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['project_id', 'item_key'], 'eup_flows_project_item_unique');
        });

        // 2. Dokumen Lampiran per Flow Item
        Schema::create('eng_utility_project_flow_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flow_id')->constrained('eng_utility_project_flows')->onDelete('cascade');
            $table->foreignId('project_id')->constrained('eng_utility_projects')->onDelete('cascade');
            $table->string('nama_file', 255);
            $table->string('path_file', 500);
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('ukuran_file')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 3. Schedule Timeline Mingguan Fase 3 (W1 - W5 per Bulan)
        Schema::create('eng_utility_project_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('eng_utility_projects')->onDelete('cascade');
            $table->string('nama_pekerjaan', 255);
            $table->text('deskripsi')->nullable();
            $table->string('pic', 100)->nullable();
            $table->string('bulan', 7)->index(); // Format YYYY-MM
            $table->unsignedTinyInteger('start_week')->default(1); // 1 - 5
            $table->unsignedTinyInteger('end_week')->default(1);   // 1 - 5
            $table->enum('status', ['Not Started', 'On Progress', 'Done', 'Delayed'])->default('Not Started')->index();
            $table->unsignedTinyInteger('progress')->default(0); // 0 - 100
            $table->text('target_output')->nullable();
            $table->string('warna', 30)->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('eng_utility_project_schedules');
        Schema::dropIfExists('eng_utility_project_flow_documents');
        Schema::dropIfExists('eng_utility_project_flows');
    }
};
