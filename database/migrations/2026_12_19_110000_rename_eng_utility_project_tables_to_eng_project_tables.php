<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $renames = [
        'eng_utility_projects'               => 'eng_projects',
        'eng_utility_project_areas'          => 'eng_project_areas',
        'eng_utility_project_categories'     => 'eng_project_categories',
        'eng_utility_project_flows'          => 'eng_project_flows',
        'eng_utility_project_flow_documents' => 'eng_project_flow_documents',
        'eng_utility_project_schedules'      => 'eng_project_schedules',
        'eng_utility_project_logs'           => 'eng_project_logs',
    ];

    public function up(): void
    {
        foreach ($this->renames as $from => $to) {
            if (Schema::hasTable($from) && !Schema::hasTable($to)) {
                Schema::rename($from, $to);
            }
        }
    }

    public function down(): void
    {
        foreach (array_reverse($this->renames, true) as $from => $to) {
            if (Schema::hasTable($to) && !Schema::hasTable($from)) {
                Schema::rename($to, $from);
            }
        }
    }
};
