<?php

use App\Models\Maintenance\MtcMasterChecklist;
use App\Models\Maintenance\MtcMasterChecklistGroup;
use App\Models\Permission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mtc_main', function (Blueprint $table) {
            if (!Schema::hasColumn('mtc_main', 'catatan')) {
                $table->text('catatan')->nullable()->after('rekomendasi');
            }
            if (!Schema::hasColumn('mtc_main', 'source_app')) {
                $table->string('source_app', 50)->nullable()->after('catatan');
            }
            if (!Schema::hasColumn('mtc_main', 'submitted_by_name')) {
                $table->string('submitted_by_name', 100)->nullable()->after('source_app');
            }
            if (!Schema::hasColumn('mtc_main', 'external_approvers')) {
                $table->json('external_approvers')->nullable()->after('submitted_by_name');
            }
        });

        $groups = [
            [
                'nama_group' => 'Building',
                'urutan'     => 1,
                'items'      => [
                    ['field_key' => 'plafon',            'label' => 'Plafon',              'standar' => 'Tidak berlubang, berjamur dan retakan pada plafon'],
                    ['field_key' => 'lantai',            'label' => 'Lantai',              'standar' => 'Tidak berlubang, retakan, gompalan dan jamur pada lantai'],
                    ['field_key' => 'dinding',           'label' => 'Dinding',             'standar' => 'Tidak ada dinding retak, gompal dan cat (mengelupas, berjamur, kusam)'],
                    ['field_key' => 'jendela',           'label' => 'Jendela',             'standar' => 'Tidak ada retakan kaca dan tulangan tidak cacat'],
                    ['field_key' => 'pintu',             'label' => 'Pintu',               'standar' => 'Engsel dan handle berfungsi dengan baik, tidak ada retakan kaca, cat tidak kusam dan tulangan tidak cacat'],
                    ['field_key' => 'rooling_fast_door', 'label' => 'Rooling / Fast Door', 'standar' => 'Suara halus, naik dan turun normal'],
                ],
            ],
            [
                'nama_group' => 'Elektrikal',
                'urutan'     => 2,
                'items'      => [
                    ['field_key' => 'stop_kontak_saklar', 'label' => 'Stop Kontak , Saklar', 'standar' => 'Utuh, tidak retak atau menghitam pada bagian lubang saklar'],
                    ['field_key' => 'lampu',              'label' => 'Lampu',                'standar' => 'Tidak mati, menyala normal, pencahayaan memadai'],
                ],
            ],
            [
                'nama_group' => 'Plumbing',
                'urutan'     => 3,
                'items'      => [
                    ['field_key' => 'plumbing',              'label' => 'Plumbing',                    'standar' => 'Tidak ada kebocoran dan mampet saluran air pada pipa'],
                    ['field_key' => 'keran_shower_wastafel', 'label' => 'Keran, shower, dan wastafel', 'standar' => 'Tidak bocor, aliran dan drainase lancar'],
                    ['field_key' => 'toilet_flush_valve',    'label' => 'Toilet dan flush valve',      'standar' => 'Berfungsi normal, tidak bocor atau tersumbat'],
                ],
            ],
            [
                'nama_group' => 'Aksesoris',
                'urutan'     => 4,
                'items'      => [
                    ['field_key' => 'wall_fan_kipas_angin', 'label' => 'Wall Fan, Kipas Angin', 'standar' => 'Berfungsi normal, tidak kotor'],
                    ['field_key' => 'furniture',            'label' => 'Furniture',             'standar' => 'Kondisi baik, tidak retak, pecah, patah, berkarat parah, atau mengelupas.'],
                ],
            ],
        ];

        foreach ($groups as $grpData) {
            $group = MtcMasterChecklistGroup::updateOrCreate(
                [
                    'jenis_mtc'  => 'Sipil User',
                    'nama_group' => $grpData['nama_group'],
                ],
                [
                    'urutan'    => $grpData['urutan'],
                    'is_active' => true,
                ]
            );

            foreach ($grpData['items'] as $idx => $item) {
                MtcMasterChecklist::updateOrCreate(
                    [
                        'group_id'  => $group->id,
                        'jenis_mtc' => 'Sipil User',
                        'field_key' => $item['field_key'],
                    ],
                    [
                        'label'      => $item['label'],
                        'standar'    => $item['standar'],
                        'tipe_input' => 'boolean_ok_ng',
                        'urutan'     => $idx + 1,
                        'is_active'  => true,
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        MtcMasterChecklistGroup::where('jenis_mtc', 'Sipil User')->delete();

        Schema::table('mtc_main', function (Blueprint $table) {
            $cols = array_values(array_filter([
                Schema::hasColumn('mtc_main', 'catatan') ? 'catatan' : null,
                Schema::hasColumn('mtc_main', 'source_app') ? 'source_app' : null,
                Schema::hasColumn('mtc_main', 'submitted_by_name') ? 'submitted_by_name' : null,
                Schema::hasColumn('mtc_main', 'external_approvers') ? 'external_approvers' : null,
            ]));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
