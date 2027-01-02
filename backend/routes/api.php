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
use App\Http\Controllers\API\KaryawanController;
use App\Http\Controllers\API\KaryawanKontrakController;
use App\Http\Controllers\API\KaryawanPenempatanController;
use App\Http\Controllers\API\KaryawanAtasanController;
use App\Http\Controllers\API\KaryawanStatusKerjaController;
use App\Http\Controllers\API\KaryawanRincianController;
use App\Http\Controllers\API\DraftKaryawanController;
use App\Http\Controllers\API\ImportKaryawanController;
use App\Http\Controllers\API\DashboardHrdController;
use App\Http\Controllers\API\BerkasKaryawanController;
use App\Http\Controllers\API\KaryawanKoreksiController;
use App\Http\Controllers\API\UserPermintaanController;
use App\Http\Controllers\API\AksesPlatformController;
use App\Http\Controllers\API\ProfilSayaController;

// Route::get('/tes', function () {
//     return 'API works';
// });

Route::get('/berkas/draft/{kdBerkas}/{ukuran}', [BerkasKaryawanController::class, 'tampilDraft'])
    ->middleware(['signed', 'throttle:120,1'])
    ->where('ukuran', 'asli|kecil')
    ->name('berkas.draft');

Route::get('/berkas/dokumen/{kdDokumen}/{ukuran}', [BerkasKaryawanController::class, 'tampilDokumen'])
    ->middleware(['signed', 'throttle:120,1'])
    ->where('ukuran', 'asli|kecil')
    ->name('berkas.dokumen');

Route::middleware(['auth:sanctum', 'session.active'])->group(function () {

    Route::get('/check-session', [AuthController::class, 'checkSession']);

    Route::post('/logout', [AuthController::class, 'logout']);

    Route::post('/ganti-password', [PasswordUserController::class, 'updatePasswordSendiri'])->middleware('throttle:5,1');
    Route::get('/kebijakan-password', [KebijakanPasswordController::class, 'getKebijakanPassword']);

    Route::prefix('users')->middleware('auth:sanctum')->group(function () {
        Route::get('/all-user', [UserController::class, 'getAllUser']);
    });

    Route::get('/me/modules', [AksesController::class, 'myModules']);
    Route::get('/me/profil', [ProfilSayaController::class, 'profil']);
    Route::get('/me/foto', [ProfilSayaController::class, 'foto']);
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
        Route::get('/karyawan-tersedia', [UserBaruController::class, 'karyawanTersedia']);
        Route::get('/bukti', [UserBaruController::class, 'bukti']);
        Route::get('/permintaan/opsi', [UserPermintaanController::class, 'opsi']);
        Route::get('/permintaan', [UserPermintaanController::class, 'daftar']);
        Route::post('/permintaan', [UserPermintaanController::class, 'buat']);
        Route::post('/permintaan/setujui', [UserPermintaanController::class, 'setujui']);
        Route::post('/permintaan/tolak', [UserPermintaanController::class, 'tolak']);
        Route::post('/perpanjang', [UserPermintaanController::class, 'perpanjang']);
        Route::post('/platform', [AksesPlatformController::class, 'ubah']);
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
        Route::get('/opsi/departemen', [JabatanController::class, 'getOpsiDepartemen'])->middleware('izin:jabatan,lihat,hrd'); // BARU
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

    Route::prefix('karyawan')->group(function () {
        $kd = '[A-Za-z0-9-]+';

        // --- baca ---
        Route::get('/', [KaryawanController::class, 'index'])->middleware('izin:karyawan,lihat,hrd');
        Route::get('/opsi', [KaryawanController::class, 'opsi'])->middleware('izin:karyawan,lihat,hrd');
        Route::get('/opsi/struktur', [KaryawanController::class, 'opsiStruktur'])->middleware('izin:karyawan,lihat,hrd');
        Route::get('/{kd}', [KaryawanController::class, 'show'])->middleware('izin:karyawan,lihat,hrd')->where('kd', $kd);
        Route::get('/{kd}/riwayat-perubahan', [KaryawanController::class, 'riwayatPerubahan'])->middleware('izin:karyawan,lihat,hrd')->where('kd', $kd);
        Route::get('/{kd}/kontrak', [KaryawanKontrakController::class, 'index'])->middleware('izin:karyawan,lihat,hrd')->where('kd', $kd);
        Route::get('/{kd}/penempatan', [KaryawanPenempatanController::class, 'index'])->middleware('izin:karyawan,lihat,hrd')->where('kd', $kd);
        Route::get('/{kd}/atasan', [KaryawanAtasanController::class, 'index'])->middleware('izin:karyawan,lihat,hrd')->where('kd', $kd);
        Route::get('/{kd}/atasan/usulan', [KaryawanAtasanController::class, 'usulan'])->middleware('izin:karyawan,lihat,hrd')->where('kd', $kd);
        Route::get('/{kd}/atasan/cari', [KaryawanAtasanController::class, 'cari'])->middleware('izin:karyawan,lihat,hrd')->where('kd', $kd);
        Route::get('/{kd}/status-kerja', [KaryawanStatusKerjaController::class, 'index'])->middleware('izin:karyawan,lihat,hrd')->where('kd', $kd);

        Route::post('/', [KaryawanController::class, 'store'])->middleware('izin:karyawan,insert,hrd');
        Route::post('/{kd}/kontrak', [KaryawanKontrakController::class, 'store'])->middleware('izin:karyawan,insert,hrd')->where('kd', $kd);
        Route::post('/{kd}/penempatan', [KaryawanPenempatanController::class, 'store'])->middleware('izin:karyawan,insert,hrd')->where('kd', $kd);
        Route::post('/{kd}/atasan', [KaryawanAtasanController::class, 'store'])->middleware('izin:karyawan,insert,hrd')->where('kd', $kd);

        Route::put('/{kd}', [KaryawanController::class, 'update'])->middleware('izin:karyawan,edit,hrd')->where('kd', $kd);
        Route::post('/{kd}/kontrak/angkat-tetap', [KaryawanKontrakController::class, 'angkatTetap'])->middleware('izin:karyawan,edit,hrd')->where('kd', $kd);
        Route::post('/kontrak/{kdKontrak}/perpanjang', [KaryawanKontrakController::class, 'perpanjang'])->middleware('izin:karyawan,edit,hrd')->where('kdKontrak', $kd);
        Route::post('/kontrak/{kdKontrak}/akhiri', [KaryawanKontrakController::class, 'akhiri'])->middleware('izin:karyawan,edit,hrd')->where('kdKontrak', $kd);
        Route::post('/{kd}/penempatan/mutasi', [KaryawanPenempatanController::class, 'mutasi'])->middleware('izin:karyawan,edit,hrd')->where('kd', $kd);
        Route::post('/{kd}/penempatan/pindah-perusahaan', [KaryawanPenempatanController::class, 'pindahPerusahaan'])->middleware('izin:karyawan,edit,hrd')->where('kd', $kd);
        Route::post('/penempatan/{kdPenempatan}/tutup', [KaryawanPenempatanController::class, 'tutup'])->middleware('izin:karyawan,edit,hrd')->where('kdPenempatan', $kd);
        Route::post('/atasan/{kdAtasan}/tutup', [KaryawanAtasanController::class, 'tutup'])->middleware('izin:karyawan,edit,hrd')->where('kdAtasan', $kd);
        Route::post('/{kd}/status-kerja', [KaryawanStatusKerjaController::class, 'ubah'])->middleware('izin:karyawan,edit,hrd')->where('kd', $kd);

        Route::post('/{kd}/keluar', [KaryawanStatusKerjaController::class, 'keluar'])->middleware('izin:karyawan,hapus,hrd')->where('kd', $kd);
        Route::post('/kontrak/{kdKontrak}/batalkan', [KaryawanKontrakController::class, 'batalkan'])->middleware('izin:karyawan,hapus,hrd')->where('kdKontrak', $kd);
        Route::post('/penempatan/{kdPenempatan}/batalkan', [KaryawanPenempatanController::class, 'batalkan'])->middleware('izin:karyawan,hapus,hrd')->where('kdPenempatan', $kd);
        Route::post('/atasan/{kdAtasan}/batalkan', [KaryawanAtasanController::class, 'batalkan'])->middleware('izin:karyawan,hapus,hrd')->where('kdAtasan', $kd);
        Route::post('/status-kerja/{kdStatus}/batalkan', [KaryawanStatusKerjaController::class, 'batalkan'])->middleware('izin:karyawan,hapus,hrd')->where('kdStatus', $kd);

        Route::get('/opsi/data-pribadi', [KaryawanRincianController::class, 'opsi'])->middleware('izin:karyawan,lihat,hrd');
        Route::get('/opsi/wilayah', [KaryawanRincianController::class, 'opsiWilayah'])->middleware('izin:karyawan,lihat,hrd');

        Route::get('/{kd}/profil', [KaryawanRincianController::class, 'profil'])->middleware('izin:karyawan,lihat,hrd')->where('kd', $kd);
        Route::put('/{kd}/profil', [KaryawanRincianController::class, 'ubahProfil'])->middleware('izin:karyawan,edit,hrd')->where('kd', $kd);
        Route::get('/{kd}/identitas', [KaryawanRincianController::class, 'identitas'])->middleware('izin:karyawan,lihat,hrd')->where('kd', $kd);
        Route::put('/{kd}/identitas', [KaryawanRincianController::class, 'ubahIdentitas'])->middleware('izin:karyawan,edit,hrd')->where('kd', $kd);

        Route::get('/{kd}/foto', [BerkasKaryawanController::class, 'fotoKaryawan'])->middleware('izin:karyawan,lihat,hrd')->where('kd', $kd);
        Route::post('/{kd}/foto', [BerkasKaryawanController::class, 'unggahFoto'])
            ->middleware('izin:karyawan,edit,hrd')->where('kd', $kd);

        Route::get('/{kd}/berkas', [BerkasKaryawanController::class, 'daftarBerkas'])
            ->middleware('izin:karyawan,lihat,hrd')->where('kd', $kd);

        Route::post('/{kd}/berkas', [BerkasKaryawanController::class, 'unggahBerkas'])
            ->middleware('izin:karyawan,edit,hrd')->where('kd', $kd);

        Route::delete('/{kd}/berkas/{kdDokumen}', [BerkasKaryawanController::class, 'hapusBerkas'])
            ->middleware('izin:karyawan,hapus,hrd')->where('kd', $kd);

        foreach (['alamat', 'keluarga', 'rekening', 'pendidikan', 'pengalaman'] as $bagian) {
            Route::get("/{kd}/$bagian", [KaryawanRincianController::class, 'index'])->defaults('bagian', $bagian)->middleware('izin:karyawan,lihat,hrd')->where('kd', $kd);
            Route::post("/{kd}/$bagian", [KaryawanRincianController::class, 'store'])->defaults('bagian', $bagian)->middleware('izin:karyawan,insert,hrd')->where('kd', $kd);
            Route::put("/$bagian/{kdBaris}", [KaryawanRincianController::class, 'update'])->defaults('bagian', $bagian)->middleware('izin:karyawan,edit,hrd')->where('kdBaris', $kd);
            Route::post("/$bagian/{kdBaris}/nonaktifkan", [KaryawanRincianController::class, 'nonaktifkan'])->defaults('bagian', $bagian)->middleware('izin:karyawan,hapus,hrd')->where('kdBaris', $kd);
        }

        Route::post('/kontrak/{kdKontrak}/koreksi', [KaryawanKoreksiController::class, 'kontrak'])->middleware('izin:karyawan,edit,hrd')->where('kdKontrak', $kd);
        Route::post('/penempatan/{kdPenempatan}/koreksi', [KaryawanKoreksiController::class, 'penempatan'])->middleware('izin:karyawan,edit,hrd')->where('kdPenempatan', $kd);
        Route::post('/atasan/{kdAtasan}/koreksi', [KaryawanKoreksiController::class, 'atasan'])->middleware('izin:karyawan,edit,hrd')->where('kdAtasan', $kd);
        Route::post('/status-kerja/{kdStatus}/koreksi', [KaryawanKoreksiController::class, 'statusKerja'])->middleware('izin:karyawan,edit,hrd')->where('kdStatus', $kd);
    });

    Route::prefix('karyawan-draft')->group(function () {
        Route::get('/', [DraftKaryawanController::class, 'index'])->middleware('izin:karyawan,insert,hrd');
        Route::post('/', [DraftKaryawanController::class, 'store'])->middleware('izin:karyawan,insert,hrd');
        Route::get('/{kd}', [DraftKaryawanController::class, 'show'])->middleware('izin:karyawan,insert,hrd');
        Route::put('/{kd}', [DraftKaryawanController::class, 'update'])->middleware('izin:karyawan,insert,hrd');
        Route::post('/{kd}/periksa', [DraftKaryawanController::class, 'periksa'])->middleware('izin:karyawan,insert,hrd');
        Route::post('/{kd}/simpan', [DraftKaryawanController::class, 'simpan'])->middleware('izin:karyawan,insert,hrd');
        Route::post('/{kd}/buang', [DraftKaryawanController::class, 'buang'])->middleware('izin:karyawan,insert,hrd');
        Route::get('/{kd}/foto', [BerkasKaryawanController::class, 'fotoDraft'])->middleware('izin:karyawan,insert,hrd');
        Route::post('/{kd}/foto', [BerkasKaryawanController::class, 'unggahFotoDraft'])->middleware('izin:karyawan,insert,hrd');
        Route::delete('/{kd}/foto', [BerkasKaryawanController::class, 'hapusFotoDraft'])->middleware('izin:karyawan,insert,hrd');
    });

    Route::prefix('import/karyawan')->middleware('level:1')->group(function () {
        Route::post('/periksa', [ImportKaryawanController::class, 'periksa']);
        Route::post('/simpan', [ImportKaryawanController::class, 'simpan']);
    });

    Route::prefix('dashboard/hrd')->group(function () {
        Route::get('/ringkasan', [DashboardHrdController::class, 'ringkasan'])->middleware('izin:karyawan,lihat,hrd');
        Route::get('/masuk', [DashboardHrdController::class, 'masuk'])->middleware('izin:karyawan,lihat,hrd');
    });

    Route::prefix('akun')->group(function () {
        Route::get('/permintaan', [UserPermintaanController::class, 'daftar'])->middleware('izin:akun,lihat,hrd');
        Route::post('/permintaan', [UserPermintaanController::class, 'buat'])->middleware('izin:akun,insert,hrd');
        Route::post('/buat', [UserBaruController::class, 'createUserBaru'])->middleware('izin:akun,insert,hrd');
        Route::get('/karyawan-tersedia', [UserBaruController::class, 'karyawanTersedia'])->middleware('izin:akun,lihat,hrd');
        Route::get('/permintaan/opsi', [UserPermintaanController::class, 'opsi'])->middleware('izin:akun,lihat,hrd');
        Route::get('/levels', [UserManagementController::class, 'levels'])->middleware('izin:akun,lihat,hrd');
    });
});


// Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
// Route::get('/level-user', [AuthController::class, 'getLevelUser']);