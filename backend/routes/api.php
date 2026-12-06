<?php

use App\Http\Controllers\API\AksesController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\API\WilayahController;
use App\Http\Controllers\API\ModuleController;
use App\Http\Controllers\API\MenuController;
use App\Http\Controllers\API\UserManagementController;
use App\Http\Controllers\API\PerusahaanController;
use App\Http\Controllers\API\TipePerusahaanController;
use App\Http\Controllers\API\DivisiController;
use App\Http\Controllers\API\DepartemenController;
use App\Http\Controllers\API\ImportDivisiController;
use App\Http\Controllers\API\ExportDivisiController;
use App\Http\Controllers\API\ImportDepartemenController;
use App\Http\Controllers\API\ExportDepartemenController;
use App\Http\Controllers\API\UserBaruController;
use App\Http\Controllers\API\PasswordUserController;
use App\Http\Controllers\API\KelolaPengaturanKeamananController;
use App\Http\Controllers\API\KebijakanPasswordController;
use App\Http\Controllers\API\LevelJabatanController;
use App\Http\Controllers\API\ImportLevelJabatanController;
use App\Http\Controllers\API\JabatanController;
use App\Http\Controllers\API\ImportJabatanController;
use App\Http\Controllers\API\ExportJabatanController;

// Route::get('/tes', function () {
//     return 'API works';
// });

Route::middleware(['auth:sanctum', 'session.active'])->group(function () {

    Route::get('/check-session', [AuthController::class, 'checkSession']);

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::post('/ganti-password', [PasswordUserController::class, 'updatePasswordSendiri'])->middleware('throttle:5,1');
    Route::get('/kebijakan-password', [KebijakanPasswordController::class, 'getKebijakanPassword']);

    Route::prefix('users')->middleware('auth:sanctum')->group(function () {
        Route::get('/all-user', [UserController::class, 'getAllUser']);
    });

    Route::get('/me/modules', [AksesController::class, 'myModules']);
    Route::get('/module-menu/{slug}', [ModuleController::class, 'getModuleMenus'])
        ->where('slug', '[A-Za-z0-9_-]+');

    Route::middleware('level:1')->group(function () {
        Route::post('/provinsi/sync', [WilayahController::class, 'syncProvinsi']);
        Route::post('/kabupaten-kota/sync', [WilayahController::class, 'syncKotaKabupaten']);
        Route::post('/kecamatan/sync', [WilayahController::class, 'syncKecamatan']);
        Route::post('/desa-kelurahan/sync', [WilayahController::class, 'syncVillage']);
    });

    Route::prefix('module')->middleware('level:1')->group(function () {
        Route::get('/', [ModuleController::class, 'getAllModule']);
        Route::post('/create', [ModuleController::class, 'createModule']);
        Route::put('/{kdModule}', [ModuleController::class, 'updateModule']);
        Route::patch('/{kdModule}/toggle-status', [ModuleController::class, 'toggleStatusModule']);
    });


    Route::prefix('menu')->middleware('level:1')->group(function () {
        Route::get('/', [MenuController::class, 'getAllMenu']);
        Route::get('/module/{kdModule}', [MenuController::class, 'getMenuByModule']);
        Route::post('/create', [MenuController::class, 'createMenu']);
        Route::patch('/{kdMenu}/toggle-status', [MenuController::class, 'toggleStatusMenu']);
        Route::put('/{kdMenu}', [MenuController::class, 'updateMenu']);
    });

    Route::prefix('akses')->middleware('level:1')->group(function () {
        Route::get('/users', [AksesController::class, 'listUsers']);
        Route::get('/user', [AksesController::class, 'getUserAkses']);
        Route::put('/user', [AksesController::class, 'saveUserAkses']);
    });

    Route::prefix('user-management')->middleware('level:1')->group(function () {
        Route::get('/users', [UserManagementController::class, 'listUsers']);
        Route::get('/riwayat', [UserManagementController::class, 'riwayat']);
        Route::post('/nonaktifkan', [UserManagementController::class, 'nonaktifkan']);
        Route::post('/aktifkan', [UserManagementController::class, 'aktifkan']);
        Route::post('/blokir', [UserManagementController::class, 'blokir']);
        Route::post('/cabut-blokir', [UserManagementController::class, 'cabutBlokir']);
        Route::get('/levels', [UserManagementController::class, 'levels']);
        Route::post('/update', [UserManagementController::class, 'ubah']);
        Route::post('/buat', [UserBaruController::class, 'createUserBaru']);
        Route::post('/reset-password', [PasswordUserController::class, 'updatePasswordReset']);
    });

    Route::prefix('pengaturan-keamanan')->middleware('level:1')->group(function () {
        Route::get('/', [KelolaPengaturanKeamananController::class, 'getDaftarPengaturanKeamanan']);
        Route::put('/', [KelolaPengaturanKeamananController::class, 'updatePengaturanKeamanan'])->middleware('throttle:20,1');
        Route::get('/riwayat', [KelolaPengaturanKeamananController::class, 'getRiwayatPengaturanKeamanan']);
        Route::get('/hitung-ulang-kadaluarsa', [KelolaPengaturanKeamananController::class, 'getPratinjauHitungUlangKadaluarsa']);
        Route::post('/hitung-ulang-kadaluarsa', [KelolaPengaturanKeamananController::class, 'updateHitungUlangKadaluarsa'])->middleware('throttle:10,1');
    });

    Route::prefix('import/divisi')->middleware('level:1')->group(function () {
        Route::get('/template', [ImportDivisiController::class, 'getTemplateImportDivisi']);
        Route::post('/preview', [ImportDivisiController::class, 'getPreviewImportDivisi']);
        Route::post('/commit',  [ImportDivisiController::class, 'createImportDivisi']);
    });

    Route::prefix('import/departemen')->middleware('level:1')->group(function () {
        Route::get('/template', [ImportDepartemenController::class, 'getTemplateImportDepartemen']);
        Route::post('/preview', [ImportDepartemenController::class, 'getPreviewImportDepartemen']);
        Route::post('/commit', [ImportDepartemenController::class, 'createImportDepartemen']);
    });

    Route::prefix('import/level-jabatan')->middleware('level:1')->group(function () {
        Route::get('/template', [ImportLevelJabatanController::class, 'getTemplateImportLevelJabatan']);
        Route::post('/preview', [ImportLevelJabatanController::class, 'getPreviewImportLevelJabatan']);
        Route::post('/commit', [ImportLevelJabatanController::class, 'createImportLevelJabatan']);
    });

    Route::prefix('import/jabatan')->middleware('level:1')->group(function () {
        Route::get('/template', [ImportJabatanController::class, 'getTemplateImportJabatan']);
        Route::post('/preview', [ImportJabatanController::class, 'getPreviewImportJabatan']);
        Route::post('/commit', [ImportJabatanController::class, 'createImportJabatan']);
    });

    Route::prefix('export/divisi')->group(function () {
        Route::get('/excel', [ExportDivisiController::class, 'getExportExcelDivisi'])->middleware('izin:divisi,export,hrd');
        Route::get('/pdf',   [ExportDivisiController::class, 'getExportPdfDivisi'])->middleware('izin:divisi,export,hrd');
    });

    Route::prefix('export/departemen')->middleware('izin:departemen,export,hrd')->group(function () {
        Route::get('/excel', [ExportDepartemenController::class, 'getExportExcelDepartemen']);
        Route::get('/pdf', [ExportDepartemenController::class, 'getExportPdfDepartemen']);
    });

    Route::prefix('export/jabatan')->group(function () {
        Route::post('/excel', [ExportJabatanController::class, 'getExportExcelJabatan'])->middleware('izin:jabatan,export,hrd');
        Route::post('/pdf',   [ExportJabatanController::class, 'getExportPdfJabatan'])->middleware('izin:jabatan,export,hrd');
    });

    Route::prefix('tipe-perusahaan')->group(function () {
        Route::get('/', [TipePerusahaanController::class, 'index'])->middleware('izin:tipe-perusahaan,lihat,hrd');
        Route::post('/', [TipePerusahaanController::class, 'store'])->middleware('izin:tipe-perusahaan,insert,hrd');
        Route::put('/{kd}', [TipePerusahaanController::class, 'update'])->middleware('izin:tipe-perusahaan,edit,hrd')
            ->where('kd', '[A-Za-z0-9-]+');
        Route::patch('/{kd}/toggle-status', [TipePerusahaanController::class, 'toggleStatus'])->middleware('izin:tipe-perusahaan,hapus,hrd')
            ->where('kd', '[A-Za-z0-9-]+');
    });

    Route::prefix('perusahaan')->group(function () {
        Route::get('/', [PerusahaanController::class, 'index'])->middleware('izin:perusahaan,lihat,hrd');
        Route::get('/opsi/tipe', [PerusahaanController::class, 'opsiTipe'])->middleware('izin:perusahaan,lihat,hrd');
        Route::get('/opsi/wilayah', [PerusahaanController::class, 'opsiWilayah'])->middleware('izin:perusahaan,lihat,hrd');
        Route::get('/{kd}/riwayat', [PerusahaanController::class, 'riwayat'])->middleware('izin:perusahaan,lihat,hrd')
            ->where('kd', '[A-Za-z0-9-]+');

        Route::post('/', [PerusahaanController::class, 'store'])->middleware('izin:perusahaan,insert,hrd');
        Route::put('/{kd}', [PerusahaanController::class, 'update'])->middleware('izin:perusahaan,edit,hrd')
            ->where('kd', '[A-Za-z0-9-]+');
        Route::post('/{kd}/pindah', [PerusahaanController::class, 'pindah'])->middleware('izin:perusahaan,edit,hrd')
            ->where('kd', '[A-Za-z0-9-]+');
        Route::post('/{kd}/nonaktifkan', [PerusahaanController::class, 'nonaktifkan'])->middleware('izin:perusahaan,hapus,hrd')
            ->where('kd', '[A-Za-z0-9-]+');
        Route::post('/{kd}/aktifkan', [PerusahaanController::class, 'aktifkan'])->middleware('izin:perusahaan,hapus,hrd')
            ->where('kd', '[A-Za-z0-9-]+');
        Route::post('/{kd}/hapus', [PerusahaanController::class, 'hapus'])->middleware('level:1')
            ->where('kd', '[A-Za-z0-9-]+');
    });

    Route::prefix('divisi')->group(function () {
        Route::get('/', [DivisiController::class, 'getAllDivisi'])->middleware('izin:divisi,lihat,hrd');
        Route::get('/opsi/perusahaan', [DivisiController::class, 'getOpsiPerusahaan'])->middleware('izin:divisi,lihat,hrd');
        Route::get('/{kdDivisi}/riwayat', [DivisiController::class, 'getRiwayatDivisi'])->middleware('izin:divisi,lihat,hrd')
            ->where('kdDivisi', '[A-Za-z0-9-]+');

        Route::post('/create', [DivisiController::class, 'createDivisi'])->middleware('izin:divisi,insert,hrd');
        Route::put('/{kdDivisi}', [DivisiController::class, 'updateDivisi'])->middleware('izin:divisi,edit,hrd')
            ->where('kdDivisi', '[A-Za-z0-9-]+');
        Route::patch('/{kdDivisi}/induk', [DivisiController::class, 'updateIndukDivisi'])->middleware('izin:divisi,edit,hrd')
            ->where('kdDivisi', '[A-Za-z0-9-]+');
        Route::patch('/{kdDivisi}/toggle-status', [DivisiController::class, 'toggleStatusDivisi'])->middleware('izin:divisi,hapus,hrd')
            ->where('kdDivisi', '[A-Za-z0-9-]+');
    });

    Route::prefix('departemen')->group(function () {
        Route::get('/', [DepartemenController::class, 'getAllDepartemen'])->middleware('izin:departemen,lihat,hrd');
        Route::get('/opsi/perusahaan', [DepartemenController::class, 'getOpsiPerusahaan'])->middleware('izin:departemen,lihat,hrd');
        Route::get('/opsi/divisi', [DepartemenController::class, 'getOpsiDivisi'])->middleware('izin:departemen,lihat,hrd');
        Route::get('/{kdDepartemen}/riwayat', [DepartemenController::class, 'getRiwayatDepartemen'])->middleware('izin:departemen,lihat,hrd')
            ->where('kdDepartemen', '[A-Za-z0-9-]+');

        Route::post('/create', [DepartemenController::class, 'createDepartemen'])->middleware('izin:departemen,insert,hrd');
        Route::put('/{kdDepartemen}', [DepartemenController::class, 'updateDepartemen'])->middleware('izin:departemen,edit,hrd')
            ->where('kdDepartemen', '[A-Za-z0-9-]+');
        Route::patch('/{kdDepartemen}/induk', [DepartemenController::class, 'updateIndukDepartemen'])->middleware('izin:departemen,edit,hrd')
            ->where('kdDepartemen', '[A-Za-z0-9-]+');
        Route::patch('/{kdDepartemen}/divisi', [DepartemenController::class, 'updateDivisiDepartemen'])->middleware('izin:departemen,edit,hrd')
            ->where('kdDepartemen', '[A-Za-z0-9-]+');
        Route::patch('/{kdDepartemen}/toggle-status', [DepartemenController::class, 'toggleStatusDepartemen'])->middleware('izin:departemen,hapus,hrd')
            ->where('kdDepartemen', '[A-Za-z0-9-]+');
    });

    Route::prefix('level-jabatan')->group(function () {
        Route::get('/', [LevelJabatanController::class, 'getAllLevelJabatan'])->middleware('izin:level-jabatan,lihat,hrd');

        Route::post('/create', [LevelJabatanController::class, 'createLevelJabatan'])->middleware('izin:level-jabatan,insert,hrd');
        Route::put('/{kdLevelJabatan}', [LevelJabatanController::class, 'updateLevelJabatan'])->middleware('izin:level-jabatan,edit,hrd')
            ->where('kdLevelJabatan', '[A-Za-z0-9-]+');
        Route::patch('/{kdLevelJabatan}/toggle-status', [LevelJabatanController::class, 'toggleStatusLevelJabatan'])->middleware('izin:level-jabatan,hapus,hrd')
            ->where('kdLevelJabatan', '[A-Za-z0-9-]+');
    });

    Route::prefix('jabatan')->group(function () {
        Route::get('/', [JabatanController::class, 'getAllJabatan'])->middleware('izin:jabatan,lihat,hrd');
        Route::get('/opsi/perusahaan', [JabatanController::class, 'getOpsiPerusahaan'])->middleware('izin:jabatan,lihat,hrd');
        Route::get('/opsi/level', [JabatanController::class, 'getOpsiLevel'])->middleware('izin:jabatan,lihat,hrd');
        Route::get('/{kdJabatan}/riwayat', [JabatanController::class, 'getRiwayatJabatan'])->middleware('izin:jabatan,lihat,hrd')
            ->where('kdJabatan', '[A-Za-z0-9-]+');

        Route::post('/create', [JabatanController::class, 'createJabatan'])->middleware('izin:jabatan,insert,hrd');
        Route::put('/{kdJabatan}', [JabatanController::class, 'updateJabatan'])->middleware('izin:jabatan,edit,hrd')
            ->where('kdJabatan', '[A-Za-z0-9-]+');
        Route::patch('/{kdJabatan}/induk', [JabatanController::class, 'updateIndukJabatan'])->middleware('izin:jabatan,edit,hrd')
            ->where('kdJabatan', '[A-Za-z0-9-]+');
        Route::patch('/{kdJabatan}/toggle-status', [JabatanController::class, 'toggleStatusJabatan'])->middleware('izin:jabatan,hapus,hrd')
            ->where('kdJabatan', '[A-Za-z0-9-]+');
    });
});


// Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
// Route::get('/level-user', [AuthController::class, 'getLevelUser']);