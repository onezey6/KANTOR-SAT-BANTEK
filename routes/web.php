<?php

declare(strict_types=1);

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\LearningModuleController;
use App\Http\Controllers\ModuleAuthController;
use App\Http\Controllers\RoomActivityController;
use App\Http\Controllers\RoomDashboardController;
use App\Http\Controllers\RoomImportController;
use App\Http\Controllers\RoomPersonnelController;
use App\Http\Controllers\Rooms\Keuangan\KeuanganModuleController;
use App\Http\Controllers\Rooms\Logistik\BeritaAcaraController;
use App\Http\Controllers\Rooms\Logistik\CaptureController;
use App\Http\Controllers\Rooms\Logistik\CategoryController;
use App\Http\Controllers\Rooms\Logistik\FaceEnrollmentController;
use App\Http\Controllers\Rooms\Logistik\FirearmCleaningController;
use App\Http\Controllers\Rooms\Logistik\FirearmPermitController;
use App\Http\Controllers\Rooms\Logistik\FirearmPiketController;
use App\Http\Controllers\Rooms\Logistik\FirearmWarehouseController;
use App\Http\Controllers\Rooms\Logistik\ItemController;
use App\Http\Controllers\Rooms\Logistik\KiosController;
use App\Http\Controllers\Rooms\Logistik\KiosDeviceController;
use App\Http\Controllers\Rooms\Logistik\LabelController;
use App\Http\Controllers\Rooms\Logistik\LoanController;
use App\Http\Controllers\Rooms\Logistik\LocationController;
use App\Http\Controllers\Rooms\Logistik\LogistikUserController;
use App\Http\Controllers\Rooms\Logistik\PiketShiftController;
use App\Http\Controllers\Rooms\Logistik\ScanBarcodeController;
use App\Http\Controllers\Rooms\Logistik\ScanReportController;
use App\Http\Controllers\Rooms\Logistik\SettingController as LogistikSettingController;
use App\Http\Controllers\Rooms\Logistik\StockOpnameController;
use App\Http\Controllers\Rooms\Logistik\StrengthReportController;
use App\Http\Controllers\Rooms\Logistik\TrashController;
use App\Http\Controllers\Rooms\Ops\AdminLetterController;
use App\Http\Controllers\Rooms\Ops\FileUploadController;
use App\Http\Controllers\Rooms\Ops\MediaDocumentationController;
use App\Http\Controllers\Rooms\Ops\NominatifController;
use App\Http\Controllers\Rooms\Ops\OperationalReportController;
use App\Http\Controllers\Rooms\Perencanaan\AnevMeetingController;
use App\Http\Controllers\Rooms\Perencanaan\BudgetProposalController;
use App\Http\Controllers\Rooms\Perencanaan\BudgetRealizationController;
use App\Http\Controllers\Rooms\Perencanaan\MonthlyReportController;
use App\Http\Controllers\Rooms\Perencanaan\PlanningDocumentController;
use App\Http\Controllers\Rooms\Pid\PidController;
use App\Http\Controllers\Rooms\Pid\PidSocialController;
use App\Http\Controllers\Rooms\Provost\AbkArchiveController;
use App\Http\Controllers\Rooms\Provost\AttendanceController;
use App\Http\Controllers\Rooms\Provost\DisciplineNoteController;
use App\Http\Controllers\Rooms\Sdm\SdmModuleController;
use App\Http\Controllers\Rooms\Taud\TaudModuleController;
use App\Http\Controllers\Rooms\Tik\TikModuleController;
use App\Http\Controllers\Rooms\Yanma\FacilityController;
use App\Http\Controllers\Rooms\Yanma\GeneralServiceController;
use App\Http\Controllers\Rooms\Yanma\GuardLogController;
use App\Http\Controllers\Rooms\Yanma\ProtocolEventController;
use App\Http\Controllers\Rooms\Yanma\VehicleController;
use App\Http\Controllers\SuperAdminPortalController;
use App\Http\Controllers\SuperAdminUserController;
use App\Http\Controllers\UnitProfileController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

Route::get('/verifikasi/{code}', [VerificationController::class, 'show'])->name('verification.show');

Route::get('/', [UnitProfileController::class, 'index'])->name('home');

Route::middleware('guest')->prefix('modul')->name('modules.')->group(function (): void {
    Route::get('/login', [ModuleAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [ModuleAuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->prefix('modul')->name('modules.')->group(function (): void {
    Route::get('/', [LearningModuleController::class, 'index'])->name('index');
    Route::get('/cari', [LearningModuleController::class, 'quickSearch'])->name('search');
    Route::get('/kelola', [LearningModuleController::class, 'manage'])->name('manage');
    Route::post('/', [LearningModuleController::class, 'store'])->name('store');
    Route::get('/{learningModule:slug}', [LearningModuleController::class, 'show'])->name('show');
    Route::get('/{learningModule:slug}/preview', [LearningModuleController::class, 'preview'])->name('preview');
    Route::get('/{learningModule:slug}/unduh', [LearningModuleController::class, 'download'])->name('download');
    Route::put('/{learningModule:slug}', [LearningModuleController::class, 'update'])->name('update');
    Route::delete('/{learningModule:slug}', [LearningModuleController::class, 'destroy'])->name('destroy');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::prefix('super-admin')
    ->name('super-admin.')
    ->middleware(['auth', 'super.admin'])
    ->group(function (): void {
        Route::get('/portal', [SuperAdminPortalController::class, 'index'])->name('portal');
        Route::patch('/ruangan/{room:slug}/kuota', [SuperAdminPortalController::class, 'updateQuota'])->name('rooms.quota');
        Route::get('/users', [SuperAdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/pdf', [SuperAdminUserController::class, 'exportPdf'])->name('users.pdf');
        Route::get('/users/modul-pdf', [SuperAdminUserController::class, 'exportModulePdf'])->name('users.module-pdf');
        Route::post('/users/sync-sdm-modul', [SuperAdminUserController::class, 'syncSdmModuleAccounts'])->name('users.sync-sdm-modul');
        Route::post('/users', [SuperAdminUserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [SuperAdminUserController::class, 'edit'])->whereNumber('user')->name('users.edit');
        Route::put('/users/{user}', [SuperAdminUserController::class, 'update'])->whereNumber('user')->name('users.update');
        Route::post('/users/{user}/toggle', [SuperAdminUserController::class, 'toggle'])->whereNumber('user')->name('users.toggle');
        Route::delete('/users/{user}', [SuperAdminUserController::class, 'destroy'])->whereNumber('user')->name('users.destroy');
    });

/*
|--------------------------------------------------------------------------
| Modul Khusus 4 Ruangan Final + 5 Ruangan Siap Kembang (room.access:<slug>)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function (): void {
    // A. RUANGAN LOGISTIK (/ruang/logistik/*)
    Route::prefix('ruang/logistik')
        ->name('rooms.logistik.')
        ->middleware('room.access:logistik')
        ->group(function (): void {
            Route::middleware('logistik.role:admin,petugas_gudang,petugas_piket,pimpinan')->group(function (): void {
                Route::get('/senpi-piket', [FirearmPiketController::class, 'index'])->name('piket.index');
                Route::get('/izin-senpi', [FirearmPermitController::class, 'index'])->name('permits.index');
                Route::get('/izin-senpi/{permit}/unduh', [FirearmPermitController::class, 'download'])->name('permits.download');
                Route::get('/gudang-senpi', [FirearmWarehouseController::class, 'index'])->name('warehouse.index');
                Route::get('/perawatan-senpi', [FirearmCleaningController::class, 'index'])->name('cleanings.index');
                Route::get('/laporan-apel-pdf', [StrengthReportController::class, 'pdf'])->name('apel.pdf');
            });

            Route::middleware('logistik.role:admin,petugas_gudang,petugas_piket')->group(function (): void {
                Route::post('/senpi-piket', [FirearmPiketController::class, 'store'])->name('piket.store');
                Route::post('/senpi-piket/{piketLog}/kembalikan', [FirearmPiketController::class, 'returnFirearm'])->name('piket.return');

                Route::get('/stock-opname', [StockOpnameController::class, 'index'])->name('opname.index');
                Route::post('/stock-opname/simpan', [StockOpnameController::class, 'commit'])->name('opname.commit');
            });

            Route::middleware('logistik.role:admin,petugas_gudang')->group(function (): void {
                Route::delete('/senpi-piket/{piketLog}', [FirearmPiketController::class, 'destroy'])->name('piket.destroy');

                Route::post('/izin-senpi', [FirearmPermitController::class, 'store'])->name('permits.store');
                Route::delete('/izin-senpi/{permit}', [FirearmPermitController::class, 'destroy'])->name('permits.destroy');

                Route::post('/gudang-senpi/inventaris', [FirearmWarehouseController::class, 'storeFirearm'])->name('warehouse.firearms.store');
                Route::put('/gudang-senpi/inventaris/{firearm}', [FirearmWarehouseController::class, 'updateFirearm'])->name('warehouse.firearms.update');
                Route::delete('/gudang-senpi/inventaris/{firearm}', [FirearmWarehouseController::class, 'destroyFirearm'])->name('warehouse.firearms.destroy');
                Route::post('/gudang-senpi/cek-stok', [FirearmWarehouseController::class, 'storeStockCheck'])->name('warehouse.checks.store');
                Route::delete('/gudang-senpi/cek-stok/{stockCheck}', [FirearmWarehouseController::class, 'destroyStockCheck'])->name('warehouse.checks.destroy');

                Route::post('/perawatan-senpi', [FirearmCleaningController::class, 'store'])->name('cleanings.store');
                Route::delete('/perawatan-senpi/{cleaning}', [FirearmCleaningController::class, 'destroy'])->name('cleanings.destroy');
            });

            // Inventaris Barang, Peminjaman, BA PDF, Kios Piket & Verifikasi Wajah (Khusus Logistik)
            Route::get('/barang', [ItemController::class, 'index'])->name('items.index');
            Route::get('/barang/export-csv', [ItemController::class, 'exportCsv'])->name('items.export-csv');
            Route::get('/barang/cetak-rekap', [ItemController::class, 'printRecap'])->name('items.print');
            Route::get('/senpi-personel', [ItemController::class, 'personnelRecap'])->name('personnel-weapons.index');
            Route::get('/barang/{item}/foto', [ItemController::class, 'photo'])->whereNumber('item')->name('items.photo');

            Route::middleware('logistik.role:admin,petugas_gudang')->group(function (): void {
                Route::get('/barang/tambah', [ItemController::class, 'create'])->name('items.create');
                Route::post('/barang', [ItemController::class, 'store'])->name('items.store');
                Route::get('/barang/{item}/ubah', [ItemController::class, 'edit'])->whereNumber('item')->name('items.edit');
                Route::put('/barang/{item}', [ItemController::class, 'update'])->whereNumber('item')->name('items.update');
                Route::delete('/barang/{item}', [ItemController::class, 'destroy'])->whereNumber('item')->name('items.destroy');

                Route::get('/label-barcode', [LabelController::class, 'index'])->name('labels.index');
                Route::post('/label-barcode/cetak', [LabelController::class, 'print'])->name('labels.print');
            });

            Route::get('/barang/{item}', [ItemController::class, 'show'])->whereNumber('item')->name('items.show');
            Route::get('/barang/{item}/kartu-stok', [ItemController::class, 'stockCard'])->whereNumber('item')->name('items.stock-card');

            // Terminal Scan Barcode Masuk/Keluar, Laporan Mutasi & Recycle Bin (Khusus Logistik)
            Route::middleware('logistik.role:admin,petugas_gudang,petugas_piket')->group(function (): void {
                Route::get('/scan-barcode', [ScanBarcodeController::class, 'index'])->name('scan.index');
                Route::get('/scan-barcode/lookup', [ScanBarcodeController::class, 'lookup'])->name('scan.lookup');
                Route::post('/scan-barcode/process', [ScanBarcodeController::class, 'process'])->name('scan.process');
            });

            Route::middleware('logistik.role:admin,petugas_gudang,petugas_piket,pimpinan')->group(function (): void {
                Route::get('/scan-barcode/monitor', [ScanBarcodeController::class, 'monitor'])->name('scan.monitor');
                Route::get('/laporan-scan', [ScanReportController::class, 'index'])->name('reports.index');
                Route::get('/laporan-scan/cetak', [ScanReportController::class, 'print'])->name('reports.print');
                Route::get('/laporan-scan/export-csv', [ScanReportController::class, 'exportCsv'])->name('reports.export-csv');
            });

            Route::middleware('logistik.role:admin,petugas_gudang')->group(function (): void {
                Route::delete('/laporan-scan/{movement}', [ScanReportController::class, 'destroy'])->whereNumber('movement')->name('reports.destroy');

                Route::get('/sampah', [TrashController::class, 'index'])->name('trash.index');
                Route::post('/sampah/barang/{id}/pulihkan', [TrashController::class, 'restoreItem'])->whereNumber('id')->name('trash.items.restore');
                Route::delete('/sampah/barang/{id}/hapus-permanen', [TrashController::class, 'forceDeleteItem'])->whereNumber('id')->name('trash.items.force');
                Route::post('/sampah/peminjaman/{id}/pulihkan', [TrashController::class, 'restoreLoan'])->whereNumber('id')->name('trash.loans.restore');
                Route::delete('/sampah/peminjaman/{id}/hapus-permanen', [TrashController::class, 'forceDeleteLoan'])->whereNumber('id')->name('trash.loans.force');
                Route::post('/sampah/senpi/{id}/pulihkan', [TrashController::class, 'restoreFirearm'])->whereNumber('id')->name('trash.firearms.restore');
                Route::delete('/sampah/senpi/{id}/hapus-permanen', [TrashController::class, 'forceDeleteFirearm'])->whereNumber('id')->name('trash.firearms.force');
                Route::post('/sampah/pulihkan-semua', [TrashController::class, 'restoreAll'])->name('trash.restore-all');
                Route::delete('/sampah/kosongkan', [TrashController::class, 'emptyTrash'])->name('trash.empty');
            });

            Route::get('/peminjaman', [LoanController::class, 'index'])->name('loans.index');
            Route::get('/peminjaman/ajukan', [LoanController::class, 'create'])->name('loans.create');
            Route::post('/peminjaman', [LoanController::class, 'store'])->name('loans.store');
            Route::get('/peminjaman/{loan}', [LoanController::class, 'show'])->whereNumber('loan')->name('loans.show');
            Route::post('/peminjaman/{loan}/batal', [LoanController::class, 'cancel'])->whereNumber('loan')->name('loans.cancel');

            Route::middleware('logistik.role:admin,petugas_gudang')->group(function (): void {
                Route::post('/peminjaman/{loan}/setujui', [LoanController::class, 'approve'])->whereNumber('loan')->name('loans.approve');
                Route::post('/peminjaman/{loan}/tolak', [LoanController::class, 'reject'])->whereNumber('loan')->name('loans.reject');
                Route::post('/peminjaman/{loan}/serahkan', [LoanController::class, 'handover'])->whereNumber('loan')->name('loans.handover');
            });

            Route::get('/berita-acara/{baDocument}', [BeritaAcaraController::class, 'show'])->whereNumber('baDocument')->name('documents.show');
            Route::get('/bukti-kios/{gateScan}', [CaptureController::class, 'show'])->whereNumber('gateScan')->name('captures.show');

            Route::middleware('logistik.role:admin,petugas_gudang,petugas_piket')->group(function (): void {
                Route::get('/kios', [KiosController::class, 'index'])->name('kios.index');
                Route::get('/kios/{device:token}', [KiosController::class, 'show'])->name('kios.show');
                Route::post('/kios/{device:token}/scan', [KiosController::class, 'scan'])->name('kios.scan');
                Route::post('/kios/{device:token}/loan', [KiosController::class, 'selectLoan'])->name('kios.loan');
                Route::post('/kios/{device:token}/condition', [KiosController::class, 'condition'])->name('kios.condition');
                Route::post('/kios/{device:token}/face-override', [KiosController::class, 'overrideFace'])->name('kios.face.override');
                Route::post('/kios/{device:token}/finish', [KiosController::class, 'finish'])->name('kios.finish');
                Route::post('/kios/{device:token}/reset', [KiosController::class, 'reset'])->name('kios.reset');
                Route::post('/kios/{device:token}/shift/close', [KiosController::class, 'closeShift'])->name('kios.shift.close');
            });

            Route::middleware('logistik.role:admin,petugas_piket')->group(function (): void {
                Route::get('/perangkat-kios', [KiosDeviceController::class, 'index'])->name('kios-devices.index');
                Route::post('/perangkat-kios', [KiosDeviceController::class, 'store'])->name('kios-devices.store');
                Route::post('/perangkat-kios/{kiosDevice}/kamera', [KiosDeviceController::class, 'camera'])->whereNumber('kiosDevice')->name('kios-devices.camera');
                Route::post('/perangkat-kios/{kiosDevice}/token', [KiosDeviceController::class, 'token'])->whereNumber('kiosDevice')->name('kios-devices.token');
                Route::post('/perangkat-kios/{kiosDevice}/toggle', [KiosDeviceController::class, 'toggle'])->whereNumber('kiosDevice')->name('kios-devices.toggle');

                Route::get('/wajah', [FaceEnrollmentController::class, 'index'])->name('faces.index');
                Route::get('/wajah/{user}', [FaceEnrollmentController::class, 'edit'])->whereNumber('user')->name('faces.edit');
                Route::post('/wajah/{user}', [FaceEnrollmentController::class, 'store'])->whereNumber('user')->name('faces.store');
                Route::delete('/wajah/{user}', [FaceEnrollmentController::class, 'destroy'])->whereNumber('user')->name('faces.destroy');
                Route::get('/wajah/{user}/foto', [FaceEnrollmentController::class, 'photo'])->whereNumber('user')->name('faces.photo');
            });

            Route::get('/riwayat-shift', [PiketShiftController::class, 'index'])
                ->middleware('logistik.role:admin,petugas_gudang,petugas_piket,pimpinan')
                ->name('piket-shifts.index');

            Route::middleware('logistik.role:admin')->group(function (): void {
                Route::get('/kategori', [CategoryController::class, 'index'])->name('categories.index');
                Route::post('/kategori', [CategoryController::class, 'store'])->name('categories.store');
                Route::put('/kategori/{category}', [CategoryController::class, 'update'])->whereNumber('category')->name('categories.update');
                Route::delete('/kategori/{category}', [CategoryController::class, 'destroy'])->whereNumber('category')->name('categories.destroy');

                Route::get('/lokasi', [LocationController::class, 'index'])->name('locations.index');
                Route::post('/lokasi', [LocationController::class, 'store'])->name('locations.store');
                Route::put('/lokasi/{location}', [LocationController::class, 'update'])->whereNumber('location')->name('locations.update');
                Route::delete('/lokasi/{location}', [LocationController::class, 'destroy'])->whereNumber('location')->name('locations.destroy');

                Route::get('/personel', [LogistikUserController::class, 'index'])->name('users.index');
                Route::post('/personel', [LogistikUserController::class, 'store'])->name('users.store');
                Route::put('/personel/{user}', [LogistikUserController::class, 'update'])->whereNumber('user')->name('users.update');

                Route::get('/pengaturan', [LogistikSettingController::class, 'index'])->name('settings.index');
                Route::put('/pengaturan', [LogistikSettingController::class, 'update'])->name('settings.update');
            });
        });

    // B. RUANG PERENCANAAN (/ruang/perencanaan/*)
    Route::prefix('ruang/perencanaan')
        ->name('rooms.perencanaan.')
        ->middleware('room.access:perencanaan')
        ->group(function (): void {
            Route::get('/dokumen-renja', [PlanningDocumentController::class, 'index'])->name('documents.index');
            Route::post('/dokumen-renja', [PlanningDocumentController::class, 'store'])->name('documents.store');
            Route::get('/dokumen-renja/{planningDocument}/unduh', [PlanningDocumentController::class, 'download'])->name('documents.download');
            Route::delete('/dokumen-renja/{planningDocument}', [PlanningDocumentController::class, 'destroy'])->name('documents.destroy');

            Route::get('/realisasi-sakti', [BudgetRealizationController::class, 'index'])->name('realizations.index');
            Route::post('/realisasi-sakti', [BudgetRealizationController::class, 'store'])->name('realizations.store');
            Route::get('/realisasi-sakti/{realization}/unduh', [BudgetRealizationController::class, 'download'])->name('realizations.download');
            Route::delete('/realisasi-sakti/{realization}', [BudgetRealizationController::class, 'destroy'])->name('realizations.destroy');

            Route::get('/rapat-anev', [AnevMeetingController::class, 'index'])->name('meetings.index');
            Route::post('/rapat-anev', [AnevMeetingController::class, 'store'])->name('meetings.store');
            Route::get('/rapat-anev/{meeting}/unduh', [AnevMeetingController::class, 'download'])->name('meetings.download');
            Route::delete('/rapat-anev/{meeting}', [AnevMeetingController::class, 'destroy'])->name('meetings.destroy');

            Route::get('/usulan-anggaran', [BudgetProposalController::class, 'index'])->name('proposals.index');
            Route::post('/usulan-anggaran', [BudgetProposalController::class, 'store'])->name('proposals.store');
            Route::patch('/usulan-anggaran/{proposal}/status', [BudgetProposalController::class, 'updateStatus'])->name('proposals.status');
            Route::delete('/usulan-anggaran/{proposal}', [BudgetProposalController::class, 'destroy'])->name('proposals.destroy');

            Route::get('/laporan-pasgegana', [MonthlyReportController::class, 'index'])->name('monthly-reports.index');
            Route::post('/laporan-pasgegana', [MonthlyReportController::class, 'store'])->name('monthly-reports.store');
            Route::get('/laporan-pasgegana/{monthlyReport}/unduh', [MonthlyReportController::class, 'download'])->name('monthly-reports.download');
            Route::delete('/laporan-pasgegana/{monthlyReport}', [MonthlyReportController::class, 'destroy'])->name('monthly-reports.destroy');
        });

    // C. RUANGAN PROVOST (/ruang/provost/*)
    Route::prefix('ruang/provost')
        ->name('rooms.provost.')
        ->middleware('room.access:provost')
        ->group(function (): void {
            Route::get('/arsip-abk', [AbkArchiveController::class, 'index'])->name('abk.index');
            Route::post('/arsip-abk', [AbkArchiveController::class, 'store'])->name('abk.store');
            Route::get('/arsip-abk/{abkArchive}/unduh', [AbkArchiveController::class, 'download'])->name('abk.download');
            Route::delete('/arsip-abk/{abkArchive}', [AbkArchiveController::class, 'destroy'])->name('abk.destroy');

            Route::get('/absen-bulanan', [AttendanceController::class, 'index'])->name('attendance.index');
            Route::post('/absen-bulanan', [AttendanceController::class, 'store'])->name('attendance.store');
            Route::delete('/absen-bulanan/{attendanceRecord}', [AttendanceController::class, 'destroy'])->name('attendance.destroy');

            Route::get('/pembinaan-disiplin', [DisciplineNoteController::class, 'index'])->name('discipline.index');
            Route::post('/pembinaan-disiplin', [DisciplineNoteController::class, 'store'])->name('discipline.store');
            Route::delete('/pembinaan-disiplin/{disciplineNote}', [DisciplineNoteController::class, 'destroy'])->name('discipline.destroy');
        });

    // D. RUANG YANMA BANTEK (/ruang/yanma/*)
    Route::prefix('ruang/yanma')
        ->name('rooms.yanma.')
        ->middleware('room.access:yanma')
        ->group(function (): void {
            Route::get('/kendaraan-dinas', [VehicleController::class, 'index'])->name('vehicles.index');
            Route::post('/kendaraan-dinas', [VehicleController::class, 'store'])->name('vehicles.store');
            Route::patch('/kendaraan-dinas/{vehicle}/status', [VehicleController::class, 'updateStatus'])->name('vehicles.status');
            Route::delete('/kendaraan-dinas/{vehicle}', [VehicleController::class, 'destroy'])->name('vehicles.destroy');

            Route::get('/gedung-pemondokan', [FacilityController::class, 'index'])->name('facilities.index');
            Route::post('/gedung-pemondokan', [FacilityController::class, 'store'])->name('facilities.store');
            Route::delete('/gedung-pemondokan/{facility}', [FacilityController::class, 'destroy'])->name('facilities.destroy');

            Route::get('/protokoler-korsik', [ProtocolEventController::class, 'index'])->name('protocols.index');
            Route::post('/protokoler-korsik', [ProtocolEventController::class, 'store'])->name('protocols.store');
            Route::delete('/protokoler-korsik/{protocolEvent}', [ProtocolEventController::class, 'destroy'])->name('protocols.destroy');

            Route::get('/penjagaan-markas', [GuardLogController::class, 'index'])->name('guard-logs.index');
            Route::post('/penjagaan-markas', [GuardLogController::class, 'store'])->name('guard-logs.store');
            Route::delete('/penjagaan-markas/{guardLog}', [GuardLogController::class, 'destroy'])->name('guard-logs.destroy');

            Route::get('/pelayanan-umum', [GeneralServiceController::class, 'index'])->name('services.index');
            Route::post('/pelayanan-umum', [GeneralServiceController::class, 'store'])->name('services.store');
            Route::patch('/pelayanan-umum/{service}/status', [GeneralServiceController::class, 'updateStatus'])->name('services.status');
            Route::delete('/pelayanan-umum/{service}', [GeneralServiceController::class, 'destroy'])->name('services.destroy');
        });

    // 5 Ruangan Siap Kembang (TIK, Keuangan, TAUD, Ops, SDM)
    Route::prefix('ruang/tik')->name('rooms.tik.')->middleware('room.access:tik')->group(function (): void {
        Route::get('/modul/{module}', [TikModuleController::class, 'show'])->name('module');
    });
    Route::prefix('ruang/keuangan')->name('rooms.keuangan.')->middleware('room.access:keuangan')->group(function (): void {
        Route::get('/modul/{module}', [KeuanganModuleController::class, 'show'])->name('module');
    });
    Route::prefix('ruang/taud')->name('rooms.taud.')->middleware('room.access:taud')->group(function (): void {
        Route::get('/modul/{module}', [TaudModuleController::class, 'show'])->name('module');
    });
    // E. RUANG OPS (/ruang/ops/*)
    Route::prefix('ruang/ops')
        ->name('rooms.ops.')
        ->middleware('room.access:ops')
        ->group(function (): void {
            Route::get('/laporan-operasional', [OperationalReportController::class, 'index'])->name('reports.index');
            Route::post('/laporan-operasional', [OperationalReportController::class, 'store'])->name('reports.store');
            Route::patch('/laporan-operasional/{report}/kelengkapan', [OperationalReportController::class, 'updateCompleteness'])->name('reports.completeness');
            Route::get('/laporan-operasional/{report}/unduh', [OperationalReportController::class, 'download'])->name('reports.download');
            Route::delete('/laporan-operasional/{report}', [OperationalReportController::class, 'destroy'])->name('reports.destroy');

            Route::get('/upload-berkas', [FileUploadController::class, 'index'])->name('uploads.index');
            Route::post('/upload-berkas', [FileUploadController::class, 'store'])->name('uploads.store');
            Route::get('/upload-berkas/{fileUpload}/unduh', [FileUploadController::class, 'download'])->name('uploads.download');
            Route::delete('/upload-berkas/{fileUpload}', [FileUploadController::class, 'destroy'])->name('uploads.destroy');

            Route::get('/surat-administrasi', [AdminLetterController::class, 'index'])->name('letters.index');
            Route::post('/surat-administrasi', [AdminLetterController::class, 'store'])->name('letters.store');
            Route::patch('/surat-administrasi/{letter}/status', [AdminLetterController::class, 'updateStatus'])->name('letters.status');
            Route::get('/surat-administrasi/{letter}/unduh', [AdminLetterController::class, 'download'])->name('letters.download');
            Route::delete('/surat-administrasi/{letter}', [AdminLetterController::class, 'destroy'])->name('letters.destroy');

            Route::get('/dokumentasi-media', [MediaDocumentationController::class, 'index'])->name('media.index');
            Route::post('/dokumentasi-media', [MediaDocumentationController::class, 'store'])->name('media.store');
            Route::post('/dokumentasi-media/{media}/kirim-pimpinan', [MediaDocumentationController::class, 'sendToLeader'])->name('media.send');
            Route::get('/dokumentasi-media/{media}/preview', [MediaDocumentationController::class, 'preview'])->name('media.preview');
            Route::get('/dokumentasi-media/{media}/unduh', [MediaDocumentationController::class, 'download'])->name('media.download');
            Route::delete('/dokumentasi-media/{media}', [MediaDocumentationController::class, 'destroy'])->name('media.destroy');

            Route::get('/nominatif', [NominatifController::class, 'index'])->name('nominatif.index');
            Route::post('/nominatif', [NominatifController::class, 'store'])->name('nominatif.store');
            Route::get('/nominatif/export-csv', [NominatifController::class, 'exportCsv'])->name('nominatif.export');
            Route::delete('/nominatif/{nominatif}', [NominatifController::class, 'destroy'])->whereNumber('nominatif')->name('nominatif.destroy');
        });
    Route::prefix('ruang/sdm')->name('rooms.sdm.')->middleware('room.access:sdm')->group(function (): void {
        Route::get('/modul/{module}', [SdmModuleController::class, 'show'])->name('module');
        Route::post('/personel', [SdmModuleController::class, 'storePersonnel'])->name('personnel.store');
        Route::get('/personel/export-csv', [SdmModuleController::class, 'exportCsv'])->name('personnel.export');
        Route::delete('/personel/{personnel}', [SdmModuleController::class, 'destroyPersonnel'])->whereNumber('personnel')->name('personnel.destroy');
    });

    // RUANGAN PID (/ruang/pid/*)
    Route::prefix('ruang/pid')->name('rooms.pid.')->middleware('room.access:pid')->group(function (): void {
        Route::get('/dokumentasi', [PidController::class, 'index'])->name('index');
        Route::post('/dokumentasi', [PidController::class, 'store'])->name('store');
        Route::patch('/dokumentasi/{content}/status', [PidController::class, 'updateStatus'])->whereNumber('content')->name('status');
        Route::get('/dokumentasi/{content}/preview', [PidController::class, 'preview'])->whereNumber('content')->name('preview');
        Route::get('/dokumentasi/{content}/unduh', [PidController::class, 'download'])->whereNumber('content')->name('download');
        Route::delete('/dokumentasi/{content}', [PidController::class, 'destroy'])->whereNumber('content')->name('destroy');

        Route::get('/publikasi', [PidSocialController::class, 'index'])->name('social.index');
        Route::post('/publikasi/akun', [PidSocialController::class, 'storeAccount'])->name('social.accounts.store');
        Route::delete('/publikasi/akun/{account}', [PidSocialController::class, 'destroyAccount'])->whereNumber('account')->name('social.accounts.destroy');
        Route::post('/publikasi/posting', [PidSocialController::class, 'storePost'])->name('social.posts.store');
        Route::patch('/publikasi/posting/{post}/terbit', [PidSocialController::class, 'markPublished'])->whereNumber('post')->name('social.posts.publish');
        Route::delete('/publikasi/posting/{post}', [PidSocialController::class, 'destroyPost'])->whereNumber('post')->name('social.posts.destroy');
    });

    // Modul Standar Seluruh 9 Ruangan (/ruang/{room:slug}/*)
    Route::prefix('ruang/{room:slug}')
        ->name('rooms.')
        ->middleware('room.access')
        ->group(function (): void {
            Route::get('/', [RoomDashboardController::class, 'show'])->name('dashboard');

            Route::get('/arsip', [DocumentController::class, 'index'])->name('documents.index');
            Route::post('/arsip', [DocumentController::class, 'store'])->name('documents.store');
            Route::get('/arsip/{document}/unduh', [DocumentController::class, 'download'])->name('documents.download');
            Route::delete('/arsip/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');

            Route::get('/kegiatan', [RoomActivityController::class, 'index'])->name('activities.index');
            Route::post('/kegiatan', [RoomActivityController::class, 'store'])->name('activities.store');
            Route::put('/kegiatan/{activity}', [RoomActivityController::class, 'update'])->name('activities.update');
            Route::get('/kegiatan/{activity}/foto', [RoomActivityController::class, 'photo'])->name('activities.photo');
            Route::delete('/kegiatan/{activity}', [RoomActivityController::class, 'destroy'])->name('activities.destroy');

            // Import Data Excel (.xlsx/.csv) & Word (.docx) Terisolasi Per Ruangan
            Route::get('/import', [RoomImportController::class, 'index'])->name('import.index');
            Route::get('/import/template', [RoomImportController::class, 'template'])->name('import.template');
            Route::post('/import/preview', [RoomImportController::class, 'preview'])->name('import.preview');
            Route::post('/import/commit', [RoomImportController::class, 'commit'])->name('import.commit');
            Route::post('/import/batal', [RoomImportController::class, 'cancelPreview'])->name('import.cancel');
            Route::get('/import/{batch}', [RoomImportController::class, 'show'])->whereNumber('batch')->name('import.show');
            Route::get('/import/{batch}/export', [RoomImportController::class, 'export'])->whereNumber('batch')->name('import.export');
            Route::delete('/import/{batch}', [RoomImportController::class, 'destroy'])->whereNumber('batch')->name('import.destroy');

            // Daftar Anggota Ruangan (Tersinkron dari SDM & Ops)
            Route::get('/anggota', [RoomPersonnelController::class, 'index'])->name('personnel.index');
            Route::post('/anggota/sinkron', [RoomPersonnelController::class, 'sync'])->name('personnel.sync');
            Route::post('/anggota', [RoomPersonnelController::class, 'store'])->name('personnel.store');
            Route::delete('/anggota/{personnel}', [RoomPersonnelController::class, 'destroy'])->whereNumber('personnel')->name('personnel.destroy');
        });
});
