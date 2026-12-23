<?php

use App\Http\Controllers\Maintenance\MtcApprovalController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Utility\KpiController;
use App\Http\Controllers\Maintenance\MtcAgendaController;
use App\Http\Controllers\Maintenance\MtcSipilController;
use App\Http\Controllers\Maintenance\MtcSipilUserController;
use App\Http\Controllers\Maintenance\MtcBatteryController;
use App\Http\Controllers\Maintenance\MtcUtilityController;
use App\Http\Controllers\Maintenance\MtcDieselP2hController;
use App\Http\Controllers\Maintenance\MtcMotorPumpController;
use App\Http\Controllers\Maintenance\MtcElectricalController;
use App\Http\Controllers\Maintenance\MtcElectricP2hController;
use App\Http\Controllers\Maintenance\MtcRefrigerasiController;
use App\Http\Controllers\Maintenance\MtcDieselEngineController;
use App\Http\Controllers\Maintenance\MtcElectricEngineController;
use App\Http\Controllers\Maintenance\MtcMainController;
use App\Http\Controllers\Maintenance\MtcMasterMesinController;
use App\Http\Controllers\Maintenance\MtcMasterMaterialController;
use App\Http\Controllers\Maintenance\MtcMasterChecklistController;
use App\Http\Controllers\Maintenance\MtcAnalyticsDashboardController;
use App\Http\Controllers\Maintenance\MtcMaterialDashboardController;
use App\Http\Controllers\Maintenance\MtcDashboardController;
use App\Http\Controllers\Maintenance\MtcP2hController;

Route::middleware(['auth'])->group(function () {
    Route::prefix('mtc')->group(function () {
        Route::middleware('permission:mtc_menu')->group(function () {
            Route::prefix('form')->group(function () {
                Route::prefix('motor-pump')->middleware('permission:mtc_form_motor_pompa')->group(function () {
                    Route::get('/index', [MtcMotorPumpController::class, 'index'])->name('mtc.motor-pump.index');
                    Route::post('/store', [MtcMotorPumpController::class, 'store'])->name('mtc.motor-pump.store');
                });
                Route::prefix('utility')->middleware('permission:mtc_form_utility')->group(function () {
                    Route::get('/index', [MtcUtilityController::class, 'index'])->name('mtc.utility.index');
                    Route::post('/store', [MtcUtilityController::class, 'store'])->name('mtc.utility.store');
                });
                Route::prefix('electrical')->middleware('permission:mtc_form_electrical')->group(function () {
                    Route::get('/index', [MtcElectricalController::class, 'index'])->name('mtc.electrical.index');
                    Route::post('/store', [MtcElectricalController::class, 'store'])->name('mtc.electrical.store');
                });
                Route::prefix('refrigerasi')->middleware('permission:mtc_form_refrigerasi')->group(function () {
                    Route::get('/index', [MtcRefrigerasiController::class, 'index'])->name('mtc.refrigerasi.index');
                    Route::post('/store', [MtcRefrigerasiController::class, 'store'])->name('mtc.refrigerasi.store');
                });
                Route::prefix('electric-engine')->middleware('permission:mtc_form_electric_engine')->group(function () {
                    Route::get('/index', [MtcElectricEngineController::class, 'index'])->name('mtc.electric-engine.index');
                    Route::post('/store', [MtcElectricEngineController::class, 'store'])->name('mtc.electric-engine.store');
                });
                Route::prefix('diesel-engine')->middleware('permission:mtc_form_diesel_engine')->group(function () {
                    Route::get('/index', [MtcDieselEngineController::class, 'index'])->name('mtc.diesel-engine.index');
                    Route::post('/store', [MtcDieselEngineController::class, 'store'])->name('mtc.diesel-engine.store');
                });
                Route::prefix('sipil')->middleware('permission:mtc_form_sipil')->group(function () {
                    Route::get('/index', [MtcSipilController::class, 'index'])->name('mtc.sipil.index');
                    Route::post('/store', [MtcSipilController::class, 'store'])->name('mtc.sipil.store');
                });
                Route::prefix('sipil-user')->middleware('permission:mtc_form_sipil_user')->group(function () {
                    Route::get('/index', [MtcSipilUserController::class, 'index'])->name('mtc.sipil-user.index');
                });
                Route::prefix('battery')->middleware('permission:mtc_form_battery')->group(function () {
                    Route::get('/index', [MtcBatteryController::class, 'index'])->name('mtc.battery.index');
                    Route::post('/store', [MtcBatteryController::class, 'store'])->name('mtc.battery.store');
                });
                Route::prefix('electric-p2h')->middleware('permission:mtc_form_electric_p2h')->group(function () {
                    Route::get('/index', [MtcElectricP2hController::class, 'index'])->name('mtc.electric-p2h.index');
                    Route::post('/store', [MtcElectricP2hController::class, 'store'])->name('mtc.electric-p2h.store');
                });
                Route::prefix('diesel-p2h')->middleware('permission:mtc_form_diesel_p2h')->group(function () {
                    Route::get('/index', [MtcDieselP2hController::class, 'index'])->name('mtc.diesel-p2h.index');
                    Route::post('/store', [MtcDieselP2hController::class, 'store'])->name('mtc.diesel-p2h.store');
                });
            });

            Route::prefix('main')->group(function () {
                Route::get('/tracking/{id}', [MtcMainController::class, 'tracking'])->name('mtc.tracking.data.tracking');
                Route::delete('/delete/{id}', [MtcMainController::class, 'destroy'])->name('mtc.main.data.delete')->middleware('permission:mtc-data-plus');
            });

            Route::prefix('data')->group(function () {
                Route::prefix('motor-pump')->middleware('permission:mtc_data_motor_pompa')->group(function () {
                    Route::get('/index', [MtcMotorPumpController::class, 'viewData'])->name('mtc.motor-pump.data.index');
                    Route::post('/update/{id}', [MtcMotorPumpController::class, 'update'])->name('mtc.motor-pump.data.update')->middleware('permission:mtc-data-plus');
                });
                Route::prefix('utility')->middleware('permission:mtc_data_utility')->group(function () {
                    Route::get('/index', [MtcUtilityController::class, 'viewData'])->name('mtc.utility.data.index');
                    Route::post('/update/{id}', [MtcUtilityController::class, 'update'])->name('mtc.utility.data.update')->middleware('permission:mtc-data-plus');
                });
                Route::prefix('electrical')->middleware('permission:mtc_data_electrical')->group(function () {
                    Route::get('/index', [MtcElectricalController::class, 'viewData'])->name('mtc.electrical.data.index');
                    Route::post('/update/{id}', [MtcElectricalController::class, 'update'])->name('mtc.electrical.data.update')->middleware('permission:mtc-data-plus');
                });
                Route::prefix('refrigerasi')->middleware('permission:mtc_data_refrigerasi')->group(function () {
                    Route::get('/index', [MtcRefrigerasiController::class, 'viewData'])->name('mtc.refrigerasi.data.index');
                    Route::post('/update/{id}', [MtcRefrigerasiController::class, 'update'])->name('mtc.refrigerasi.data.update')->middleware('permission:mtc-data-plus');
                });
                Route::prefix('electric-engine')->middleware('permission:mtc_data_electric_engine')->group(function () {
                    Route::get('/index', [MtcElectricEngineController::class, 'viewData'])->name('mtc.electric-engine.data.index');
                    Route::post('/update/{id}', [MtcElectricEngineController::class, 'update'])->name('mtc.electric-engine.data.update')->middleware('permission:mtc-data-plus');
                });
                Route::prefix('diesel-engine')->middleware('permission:mtc_data_diesel_engine')->group(function () {
                    Route::get('/index', [MtcDieselEngineController::class, 'viewData'])->name('mtc.diesel-engine.data.index');
                    Route::post('/update/{id}', [MtcDieselEngineController::class, 'update'])->name('mtc.diesel-engine.data.update')->middleware('permission:mtc-data-plus');
                });
                Route::prefix('sipil')->middleware('permission:mtc_data_sipil')->group(function () {
                    Route::get('/index', [MtcSipilController::class, 'viewData'])->name('mtc.sipil.data.index');
                    Route::post('/update/{id}', [MtcSipilController::class, 'update'])->name('mtc.sipil.data.update')->middleware('permission:mtc-data-plus');
                });
                Route::prefix('battery')->middleware('permission:mtc_data_battery')->group(function () {
                    Route::get('/index', [MtcBatteryController::class, 'viewData'])->name('mtc.battery.data.index');
                    Route::post('/update/{id}', [MtcBatteryController::class, 'update'])->name('mtc.battery.data.update')->middleware('permission:mtc-data-plus');
                });
                Route::prefix('electric-p2h')->middleware('permission:mtc_data_electric_p2h')->group(function () {
                    Route::get('/index', [MtcElectricP2hController::class, 'viewData'])->name('mtc.electric-p2h.data.index');
                    Route::post('/update/{id}', [MtcElectricP2hController::class, 'update'])->name('mtc.electric-p2h.data.update')->middleware('permission:mtc-data-plus');
                });
                Route::prefix('diesel-p2h')->middleware('permission:mtc_data_diesel_p2h')->group(function () {
                    Route::get('/index', [MtcDieselP2hController::class, 'viewData'])->name('mtc.diesel-p2h.data.index');
                    Route::post('/update/{id}', [MtcDieselP2hController::class, 'update'])->name('mtc.diesel-p2h.data.update')->middleware('permission:mtc-data-plus');
                });
            });

            Route::prefix('approval')->middleware('permission:mtc_approval')->group(function () {
                Route::get('/index', [MtcApprovalController::class, 'index'])->name('mtc.approval.index');
                Route::get('/show', [MtcApprovalController::class, 'show'])->name('mtc.approval.show');
                Route::get('/detail/{main}', [MtcApprovalController::class, 'detail']);
                Route::post('/approve/{id}', [MtcApprovalController::class, 'approve'])->name('mtc.approval.approve');
                Route::post('/reject/{id}', [MtcApprovalController::class, 'reject'])->name('mtc.approval.reject');
                Route::post('/mass-approve', [MtcApprovalController::class, 'massApprove'])->name('mtc.approval.mass-approve');
                Route::post('/mass-reject', [MtcApprovalController::class, 'massReject'])->name('mtc.approval.mass-reject');
            });

            Route::prefix('master')->middleware('permission:mtc_master')->group(function () {
                Route::prefix('mesin')->middleware('permission:mtc_master_mesin')->group(function () {
                    Route::get('/index', [MtcMasterMesinController::class, 'index'])->name('master.mtc.mesin.index');
                    Route::post('/store', [MtcMasterMesinController::class, 'store'])->name('master.mtc.mesin.store');
                    Route::delete('/delete/{id}', [MtcMasterMesinController::class, 'destroy'])->name('master.mtc.mesin.delete');
                    Route::post('/update/{id}', [MtcMasterMesinController::class, 'update'])->name('master.mtc.mesin.update');
                    Route::get('/download-template', [MtcMasterMesinController::class, 'downloadTemplate'])->name('downloadTemplate');
                    Route::post('/upload-excel',     [MtcMasterMesinController::class, 'uploadExcel'])->name('uploadExcel');
                });

                Route::prefix('material')->middleware('permission:mtc_master_material')->group(function () {
                    Route::get('/index', [MtcMasterMaterialController::class, 'index'])->name('master.mtc.material.index');
                    Route::get('/data', [MtcMasterMaterialController::class, 'getData'])->name('master.mtc.material.data');
                    Route::post('/store', [MtcMasterMaterialController::class, 'store'])->name('master.mtc.material.store');
                    Route::post('/update/{id}', [MtcMasterMaterialController::class, 'update'])->name('master.mtc.material.update');
                    Route::delete('/delete/{id}', [MtcMasterMaterialController::class, 'destroy'])->name('master.mtc.material.delete');
                    Route::get('/download-template', [MtcMasterMaterialController::class, 'downloadTemplate'])->name('master.mtc.material.downloadTemplate');
                    Route::post('/upload-excel', [MtcMasterMaterialController::class, 'uploadExcel'])->name('master.mtc.material.uploadExcel');
                    Route::post('/sync-warehouse', [MtcMasterMaterialController::class, 'syncWarehouse'])->name('master.mtc.material.syncWarehouse');
                });

                Route::prefix('checklist')->middleware('permission:mtc_master_checklist')->group(function () {
                    Route::get('/index', [MtcMasterChecklistController::class, 'index'])->name('master.mtc.checklist.index');
                    Route::get('/data', [MtcMasterChecklistController::class, 'getData'])->name('master.mtc.checklist.data');
                    Route::get('/groups', [MtcMasterChecklistController::class, 'getGroups'])->name('master.mtc.checklist.groups');
                    Route::post('/store', [MtcMasterChecklistController::class, 'store'])->name('master.mtc.checklist.store');
                    Route::post('/update/{id}', [MtcMasterChecklistController::class, 'update'])->name('master.mtc.checklist.update');
                    Route::delete('/delete/{id}', [MtcMasterChecklistController::class, 'destroy'])->name('master.mtc.checklist.delete');
                    Route::post('/toggle-status/{id}', [MtcMasterChecklistController::class, 'toggleStatus'])->name('master.mtc.checklist.toggle');
                    Route::post('/group/store', [MtcMasterChecklistController::class, 'storeGroup'])->name('master.mtc.checklist.group.store');
                });

                Route::prefix('agenda')->middleware('permission:mtc_master_agenda')->group(function () {
                    Route::get('/master', [MtcAgendaController::class, 'master'])->name('master.mtc.agenda.master');
                    Route::get('/master/data', [MtcAgendaController::class, 'getMasterData'])->name('agenda.master.data');
                    Route::get('/download-template', [MtcAgendaController::class, 'downloadTemplate'])->name('agenda.download-template');
                    Route::post('/upload', [MtcAgendaController::class, 'upload'])->name('agenda.upload');
                    Route::post('/master/save-single', [MtcAgendaController::class, 'saveSingle'])->name('agenda.master.save-single');
                    Route::post('/master/clear-machine', [MtcAgendaController::class, 'clearMachine'])->name('agenda.master.clear-machine');
                });
            });

            Route::prefix('p2h')->middleware('permission:mtc_p2h_menu')->group(function () {
                Route::get('/form/index', [MtcP2hController::class, 'form'])->name('p2h.form.index');
                Route::post('/form/store', [MtcP2hController::class, 'store'])->name('p2h.form.store');
                Route::get('/data/index', [MtcP2hController::class, 'data'])->name('p2h.data.index');
                Route::post('/data/update/{id}', [MtcP2hController::class, 'update'])->name('p2h.data.update')->middleware('permission:mtc-data-plus');
                Route::delete('/data/delete/{id}', [MtcP2hController::class, 'destroy'])->name('p2h.data.delete')->middleware('permission:mtc-data-plus');
                Route::post('/sync-warehouse', [MtcP2hController::class, 'syncWarehouse'])->name('p2h.sync.warehouse');
                Route::post('/sync-production', [MtcP2hController::class, 'syncProduction'])->name('p2h.sync.production');
                Route::post('/sync-all', [MtcP2hController::class, 'syncAll'])->name('p2h.sync.all');
            });
        });

        // Route for downloading maintenance data
        Route::get('/download-data/{jenis_mtc}/{id}', [MtcMainController::class, 'downloadMaintenanceData'])->name('mtc.download.data');

        // Material Requirements Dashboard
        Route::middleware('permission:mtc_dashboard')->group(function () {
            Route::prefix('dashboard')->group(function () {
                // MTC Maintenance Analytics Dashboard
                Route::middleware('permission:mtc_performance_dashboard')->group(function () {
                    Route::get('/maintenance', [MtcDashboardController::class, 'index'])->name('mtc.dashboard.index');
                    Route::get('/maintenance/data', [MtcDashboardController::class, 'getData'])->name('mtc.dashboard.data');
                });

                Route::middleware('permission:mtc_machine_ledger_dashboard')->group(function () {
                    // 2 Redesigned Dashboards (Breakdown Performance & Maintenance Result)
                    Route::get('/breakdown-performance', [MtcAnalyticsDashboardController::class, 'breakdownPerformanceIndex'])->name('mtc.dashboard.breakdown-performance');
                    Route::get('/breakdown-performance/data', [MtcAnalyticsDashboardController::class, 'getBreakdownPerformanceData'])->name('mtc.dashboard.breakdown-performance.data');

                    Route::get('/maintenance-result', [MtcAnalyticsDashboardController::class, 'maintenanceResultIndex'])->name('mtc.dashboard.maintenance-result');
                    Route::get('/maintenance-result/data', [MtcAnalyticsDashboardController::class, 'getMaintenanceResultData'])->name('mtc.dashboard.maintenance-result.data');

                    // Legacy Machine Ledger routes kept for compatibility
                    Route::get('/material', [MtcAnalyticsDashboardController::class, 'breakdownPerformanceIndex'])->name('mtc.dashboard.material');
                    Route::get('/material/charts', [MtcMaterialDashboardController::class, 'getDashboardCharts'])->name('mtc.dashboard.material.charts');
                    Route::get('/material/ledger', [MtcMaterialDashboardController::class, 'getMachineLedger'])->name('mtc.dashboard.material.ledger');
                    Route::get('/material/machine-details', [MtcMaterialDashboardController::class, 'getMachineDetails'])->name('mtc.dashboard.material.machine-details');
                    Route::get('/material/list', [MtcMaterialDashboardController::class, 'getMachineLedger'])->name('mtc.dashboard.material.list');
                });

                Route::middleware('permission:mtc_agenda_dashboard')->group(function () {
                    Route::get('/agenda', [MtcAgendaController::class, 'index'])->name('agenda.index');
                    Route::get('/agenda/dashboard/data', [MtcAgendaController::class, 'getDashboardData'])->name('agenda.dashboard.data');
                    Route::get('/agenda/dashboard/calendar', [MtcAgendaController::class, 'getDashboardCalendar'])->name('agenda.dashboard.calendar');
                });
            });
        });
    });
});
