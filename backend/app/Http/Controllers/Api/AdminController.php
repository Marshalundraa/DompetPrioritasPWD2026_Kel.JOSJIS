<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Anggaran;
use App\Models\Kategori;
use App\Models\LogAktivitas;
use App\Models\PengaturanAplikasi;
use App\Models\Pengguna;
use App\Models\TargetTabungan;
use App\Models\Transaksi;
use App\Models\UtangPiutang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    use ApiHelperTrait;

    /**
     * GET /api/settings/public (Public endpoint)
     */
    public function publicSettings(): JsonResponse
    {
        $defaults = [
            'app_name' => 'DompetPrioritas',
            'app_tagline' => 'Manajemen Keuangan Personal Berbasis Prioritas',
            'admin_panel_label' => 'DOMPETPRIORITAS – ADMIN PANEL',
            'app_version' => '1.0.0',
            'support_email' => 'support@dompetprioritas.local',
            'currency_code' => 'IDR',
            'allow_registration' => true,
            'maintenance_mode' => false,
            'maintenance_message' => 'Sistem sedang dalam pemeliharaan berkala. Silakan coba beberapa saat lagi.',
        ];

        if (! Schema::hasTable('pengaturan_aplikasi')) {
            return response()->json([
                'status' => 'success',
                'data' => $defaults,
            ], 200);
        }

        $rows = PengaturanAplikasi::all()->keyBy('kunci');

        $data = [
            'app_name' => $rows->get('app_name')?->nilai ?? $defaults['app_name'],
            'app_tagline' => $rows->get('app_tagline')?->nilai ?? $defaults['app_tagline'],
            'admin_panel_label' => $rows->get('admin_panel_label')?->nilai ?? $defaults['admin_panel_label'],
            'app_version' => $rows->get('app_version')?->nilai ?? $defaults['app_version'],
            'support_email' => $rows->get('support_email')?->nilai ?? $defaults['support_email'],
            'currency_code' => $rows->get('currency_code')?->nilai ?? $defaults['currency_code'],
            'allow_registration' => in_array(strtolower((string) ($rows->get('allow_registration')?->nilai ?? 'true')), ['1', 'true', 'yes', 'on'], true),
            'maintenance_mode' => in_array(strtolower((string) ($rows->get('maintenance_mode')?->nilai ?? 'false')), ['1', 'true', 'yes', 'on'], true),
            'maintenance_message' => $rows->get('maintenance_message')?->nilai ?? $defaults['maintenance_message'],
        ];

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ], 200);
    }

    /**
     * GET /api/admin/dashboard
     * Strictly aggregate application & system metrics (no personal financial data).
     */
    public function dashboard(): JsonResponse
    {
        $now = Carbon::now();
        $startOfMonth = $now->copy()->startOfMonth();

        $totalPengguna = Pengguna::count();
        $penggunaAktif = Pengguna::where('status', 'aktif')->count();
        $penggunaNonaktif = Pengguna::where('status', '!=', 'aktif')->count();
        $jumlahAdmin = Pengguna::where('peran', 'Admin')->count();
        $jumlahUser = Pengguna::where('peran', 'User')->count();
        $penggunaBaruBulanIni = Pengguna::where('dibuat_pada', '>=', $startOfMonth)->count();

        $kategoriBawaan = Kategori::where('apakah_bawaan', true)->count();
        $kategoriKustom = Kategori::where('apakah_bawaan', false)->count();
        $totalLog = LogAktivitas::count();
        $logHariIni = LogAktivitas::whereDate('dibuat_pada', $now->toDateString())->count();

        $pertumbuhanPengguna = [];
        for ($i = 5; $i >= 0; $i--) {
            $cursor = $startOfMonth->copy()->subMonths($i);
            $count = Pengguna::whereBetween('dibuat_pada', [
                $cursor->copy()->startOfMonth(),
                $cursor->copy()->endOfMonth(),
            ])->count();

            $pertumbuhanPengguna[] = [
                'label' => $cursor->translatedFormat('M Y'),
                'jumlah' => $count,
            ];
        }

        $aktivitasTerbaru = LogAktivitas::with('pengguna:id,nama,email,peran')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'ringkasan_pengguna' => [
                    'total' => $totalPengguna,
                    'aktif' => $penggunaAktif,
                    'nonaktif' => $penggunaNonaktif,
                    'admin' => $jumlahAdmin,
                    'user' => $jumlahUser,
                    'baru_bulan_ini' => $penggunaBaruBulanIni,
                ],
                'ringkasan_sistem' => [
                    'kategori_bawaan' => $kategoriBawaan,
                    'kategori_kustom' => $kategoriKustom,
                    'total_log' => $totalLog,
                    'log_hari_ini' => $logHariIni,
                    'pengaturan_count' => Schema::hasTable('pengaturan_aplikasi') ? PengaturanAplikasi::count() : 0,
                ],
                'penggunaan_modul' => [
                    'transaksi' => Transaksi::count(),
                    'anggaran' => Anggaran::count(),
                    'target_tabungan' => TargetTabungan::count(),
                    'utang_piutang' => Schema::hasTable('utang_piutang') ? UtangPiutang::count() : 0,
                ],
                'pertumbuhan_pengguna' => $pertumbuhanPengguna,
                'aktivitas_terbaru' => $aktivitasTerbaru,
            ],
        ], 200);
    }

    /**
     * GET /api/admin/users
     */
    public function listUsers(Request $request): JsonResponse
    {
        $query = Pengguna::withCount('logAktivitas')->orderBy('id');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%');
            });
        }

        if ($peran = $request->query('peran')) {
            $query->where('peran', $peran);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return response()->json([
            'status' => 'success',
            'data' => $query->get(),
        ], 200);
    }

    /**
     * POST /api/admin/users
     */
    public function createUser(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:pengguna,email'],
            'kata_sandi' => ['required', 'string', 'min:6', 'max:255'],
            'peran' => ['required', 'in:Admin,User'],
            'status' => ['sometimes', 'in:aktif,nonaktif'],
        ]);

        $user = Pengguna::create([
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'kata_sandi' => Hash::make($validated['kata_sandi']),
            'peran' => $validated['peran'],
            'status' => $validated['status'] ?? 'aktif',
        ]);

        $admin = $this->authPengguna($request);
        $this->recordActivity($admin->id, 'ADMIN_CREATE_USER', 'Admin menambahkan akun ' . $user->email . ' (' . $user->peran . ').');

        return response()->json([
            'status' => 'success',
            'message' => 'Pengguna berhasil ditambahkan.',
            'data' => $user->loadCount('logAktivitas'),
        ], 201);
    }

    /**
     * PUT /api/admin/users/{id}
     */
    public function updateUser(Request $request, int $id): JsonResponse
    {
        $user = Pengguna::find($id);
        if (! $user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Pengguna tidak ditemukan.',
            ], 404);
        }

        $admin = $this->authPengguna($request);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('pengguna', 'email')->ignore($user->id)],
            'peran' => ['required', 'in:Admin,User'],
            'status' => ['required', 'in:aktif,nonaktif'],
            'kata_sandi' => ['nullable', 'string', 'min:6', 'max:255'],
        ]);

        if ($user->id === $admin->id && $validated['status'] !== 'aktif') {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
            ], 422);
        }

        if ($user->id === $admin->id && $validated['peran'] !== 'Admin') {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak dapat menurunkan peran akun Anda sendiri.',
            ], 422);
        }

        $payload = [
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'peran' => $validated['peran'],
            'status' => $validated['status'],
        ];

        if (! empty($validated['kata_sandi'])) {
            $payload['kata_sandi'] = Hash::make($validated['kata_sandi']);
        }

        $user->update($payload);
        $this->recordActivity($admin->id, 'ADMIN_UPDATE_USER', 'Admin memperbarui akun #' . $user->id . ' (' . $user->email . ').');

        return response()->json([
            'status' => 'success',
            'message' => 'Data pengguna berhasil diperbarui.',
            'data' => $user->fresh()->loadCount('logAktivitas'),
        ], 200);
    }

    /**
     * PATCH /api/admin/users/{id}/status
     */
    public function updateUserStatus(Request $request, int $id): JsonResponse
    {
        $user = Pengguna::find($id);
        if (! $user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Pengguna tidak ditemukan.',
            ], 404);
        }

        $admin = $this->authPengguna($request);
        if ($user->id === $admin->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak dapat mengubah status akun Anda sendiri.',
            ], 422);
        }

        $validated = $request->validate([
            'status' => ['sometimes', 'in:aktif,nonaktif'],
        ]);

        $newStatus = $validated['status'] ?? ($user->status === 'aktif' ? 'nonaktif' : 'aktif');
        $user->update(['status' => $newStatus]);

        $this->recordActivity(
            $admin->id,
            'ADMIN_UPDATE_USER_STATUS',
            'Mengubah status akun ' . $user->email . ' menjadi ' . $newStatus . '.'
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Status pengguna berhasil diubah menjadi ' . $newStatus . '.',
            'data' => $user->fresh()->loadCount('logAktivitas'),
        ], 200);
    }

    /**
     * DELETE /api/admin/users/{id}
     */
    public function deleteUser(Request $request, int $id): JsonResponse
    {
        $user = Pengguna::find($id);
        if (! $user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Pengguna tidak ditemukan.',
            ], 404);
        }

        $admin = $this->authPengguna($request);
        if ($user->id === $admin->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak dapat menghapus akun Anda sendiri.',
            ], 422);
        }

        $email = $user->email;
        $user->delete();

        $this->recordActivity($admin->id, 'ADMIN_DELETE_USER', 'Admin menghapus akun ' . $email . '.');

        return response()->json([
            'status' => 'success',
            'message' => 'Pengguna berhasil dihapus.',
        ], 200);
    }

    /**
     * GET /api/admin/kategori
     */
    public function listDefaultCategories(Request $request): JsonResponse
    {
        $query = Kategori::where('apakah_bawaan', true)
            ->withCount(['transaksi', 'anggaran'])
            ->orderBy('jenis')
            ->orderBy('nama');

        if ($jenis = $request->query('jenis')) {
            $query->where('jenis', $jenis);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where('nama', 'like', '%' . $search . '%');
        }

        return response()->json([
            'status' => 'success',
            'data' => $query->get(),
        ], 200);
    }

    /**
     * POST /api/admin/kategori
     */
    public function storeDefaultCategory(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'jenis' => ['required', 'in:Pemasukan,Pengeluaran'],
        ]);

        $duplicate = Kategori::where('apakah_bawaan', true)
            ->where('nama', $validated['nama'])
            ->where('jenis', $validated['jenis'])
            ->exists();

        if ($duplicate) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kategori bawaan dengan nama dan jenis tersebut sudah ada.',
            ], 409);
        }

        $kategori = Kategori::create([
            'id_pengguna' => null,
            'nama' => $validated['nama'],
            'jenis' => $validated['jenis'],
            'apakah_bawaan' => true,
        ]);

        $this->recordActivity(
            $this->authPengguna($request)->id,
            'ADMIN_CREATE_KATEGORI',
            'Menambah kategori bawaan: ' . $kategori->nama . ' (' . $kategori->jenis . ')'
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Kategori bawaan berhasil ditambahkan.',
            'data' => $kategori->loadCount(['transaksi', 'anggaran']),
        ], 201);
    }

    /**
     * PUT /api/admin/kategori/{id}
     */
    public function updateDefaultCategory(Request $request, int $id): JsonResponse
    {
        $kategori = Kategori::where('apakah_bawaan', true)->find($id);
        if (! $kategori) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kategori bawaan tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'jenis' => ['required', 'in:Pemasukan,Pengeluaran'],
        ]);

        $kategori->update($validated);

        $this->recordActivity(
            $this->authPengguna($request)->id,
            'ADMIN_UPDATE_KATEGORI',
            'Memperbarui kategori bawaan #' . $kategori->id . ' (' . $kategori->nama . ')'
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Kategori bawaan berhasil diperbarui.',
            'data' => $kategori->fresh()->loadCount(['transaksi', 'anggaran']),
        ], 200);
    }

    /**
     * DELETE /api/admin/kategori/{id}
     */
    public function deleteDefaultCategory(Request $request, int $id): JsonResponse
    {
        $kategori = Kategori::where('apakah_bawaan', true)->find($id);
        if (! $kategori) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kategori bawaan tidak ditemukan.',
            ], 404);
        }

        if ($kategori->transaksi()->exists() || $kategori->anggaran()->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kategori tidak dapat dihapus karena masih digunakan pada transaksi atau anggaran pengguna.',
            ], 409);
        }

        $nama = $kategori->nama;
        $kategori->delete();

        $this->recordActivity(
            $this->authPengguna($request)->id,
            'ADMIN_DELETE_KATEGORI',
            'Menghapus kategori bawaan: ' . $nama
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Kategori bawaan berhasil dihapus.',
        ], 200);
    }

    /**
     * GET /api/admin/logs
     */
    public function listLogs(Request $request): JsonResponse
    {
        $query = LogAktivitas::with('pengguna:id,nama,email,peran')->orderByDesc('id');

        if ($aksi = $request->query('aksi')) {
            $query->where('aksi', $aksi);
        }

        if ($penggunaId = $request->query('id_pengguna')) {
            $query->where('id_pengguna', (int) $penggunaId);
        }

        if ($dari = $request->query('tanggal_dari')) {
            $query->whereDate('dibuat_pada', '>=', $dari);
        }

        if ($sampai = $request->query('tanggal_sampai')) {
            $query->whereDate('dibuat_pada', '<=', $sampai);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('aksi', 'like', '%' . $search . '%')
                    ->orWhere('deskripsi', 'like', '%' . $search . '%')
                    ->orWhereHas('pengguna', function ($pq) use ($search) {
                        $pq->where('nama', 'like', '%' . $search . '%')
                            ->orWhere('email', 'like', '%' . $search . '%');
                    });
            });
        }

        $limit = min(200, max(10, (int) $request->query('limit', 100)));
        $logs = $query->limit($limit)->get();

        $availableActions = LogAktivitas::select('aksi')
            ->distinct()
            ->orderBy('aksi')
            ->pluck('aksi');

        return response()->json([
            'status' => 'success',
            'data' => $logs,
            'meta' => [
                'available_actions' => $availableActions,
                'total_all' => LogAktivitas::count(),
            ],
        ], 200);
    }

    /**
     * GET /api/admin/statistik
     * Aggregate application growth & usage statistics (no personal finance details).
     */
    public function statistics(): JsonResponse
    {
        $now = Carbon::now();
        $startOfMonth = $now->copy()->startOfMonth();

        $pertumbuhanPengguna = [];
        for ($i = 5; $i >= 0; $i--) {
            $cursor = $startOfMonth->copy()->subMonths($i);
            $pertumbuhanPengguna[] = [
                'label' => $cursor->translatedFormat('M Y'),
                'pengguna_baru' => Pengguna::whereBetween('dibuat_pada', [
                    $cursor->copy()->startOfMonth(),
                    $cursor->copy()->endOfMonth(),
                ])->count(),
                'aktivitas_sistem' => LogAktivitas::whereBetween('dibuat_pada', [
                    $cursor->copy()->startOfMonth(),
                    $cursor->copy()->endOfMonth(),
                ])->count(),
            ];
        }

        $aktivitasHarian = [];
        for ($d = 13; $d >= 0; $d--) {
            $day = $now->copy()->subDays($d);
            $aktivitasHarian[] = [
                'tanggal' => $day->format('d M'),
                'jumlah' => LogAktivitas::whereDate('dibuat_pada', $day->toDateString())->count(),
            ];
        }

        $distribusiAksi = LogAktivitas::selectRaw('aksi, COUNT(*) as total')
            ->groupBy('aksi')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $popularitasKategori = Kategori::where('apakah_bawaan', true)
            ->withCount('transaksi')
            ->orderByDesc('transaksi_count')
            ->limit(8)
            ->get(['id', 'nama', 'jenis']);

        return response()->json([
            'status' => 'success',
            'data' => [
                'ringkasan' => [
                    'total_pengguna' => Pengguna::count(),
                    'pengguna_aktif' => Pengguna::where('status', 'aktif')->count(),
                    'pengguna_nonaktif' => Pengguna::where('status', '!=', 'aktif')->count(),
                    'total_aktivitas' => LogAktivitas::count(),
                    'adopsi_transaksi' => Transaksi::distinct('id_pengguna')->count('id_pengguna'),
                    'adopsi_anggaran' => Anggaran::distinct('id_pengguna')->count('id_pengguna'),
                    'adopsi_tabungan' => TargetTabungan::distinct('id_pengguna')->count('id_pengguna'),
                    'adopsi_utang_piutang' => Schema::hasTable('utang_piutang')
                        ? UtangPiutang::distinct('id_pengguna')->count('id_pengguna')
                        : 0,
                ],
                'pertumbuhan_bulanan' => $pertumbuhanPengguna,
                'aktivitas_harian' => $aktivitasHarian,
                'distribusi_aksi' => $distribusiAksi,
                'popularitas_kategori_bawaan' => $popularitasKategori,
            ],
        ], 200);
    }

    /**
     * GET /api/admin/settings
     */
    public function getSettings(): JsonResponse
    {
        $settings = PengaturanAplikasi::orderBy('grup')->orderBy('id')->get();

        return response()->json([
            'status' => 'success',
            'data' => $settings,
        ], 200);
    }

    /**
     * PUT /api/admin/settings
     */
    public function updateSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*.kunci' => ['required', 'string', 'max:100'],
            'settings.*.nilai' => ['nullable', 'string', 'max:2000'],
        ]);

        foreach ($validated['settings'] as $item) {
            PengaturanAplikasi::where('kunci', $item['kunci'])->update([
                'nilai' => $item['nilai'] ?? '',
            ]);
        }

        $this->recordActivity(
            $this->authPengguna($request)->id,
            'ADMIN_UPDATE_SETTINGS',
            'Admin memperbarui konfigurasi pengaturan aplikasi.'
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Pengaturan aplikasi berhasil disimpan.',
            'data' => PengaturanAplikasi::orderBy('grup')->orderBy('id')->get(),
        ], 200);
    }
}
