<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Surat;
use Illuminate\Support\Facades\Hash;

/**
 * Admin UserController
 *
 * PERBAIKAN KEAMANAN:
 * 1. Validasi password minimum 8 karakter (bukan 6)
 * 2. Password pada store wajib dikonfirmasi (password_confirmation)
 * 3. Kolom `role` pada update divalidasi ketat dengan enum
 * 4. Integer casting pada bulk delete IDs (mencegah type confusion)
 * 5. Admin tidak dapat mengubah role dirinya sendiri
 */
class UserController extends Controller
{
    // Dashboard Admin
    public function dashboard()
    {
        $users              = User::all();
        $totalUsers         = $users->count();
        $countAdmin         = $users->where('role', 'admin')->count();
        $countPegawai       = $users->where('role', 'pegawai')->count();
        $countPimpinan      = $users->where('role', 'pimpinan')->count();

        $totalSuratMasuk    = Surat::where('jenis', 'masuk')->count();
        $totalSuratKeluar   = Surat::whereIn('jenis', ['keluar', 'keluar_full'])->count();
        $suratBelumDisposisi = Surat::where('jenis', 'masuk')
            ->where(function ($q) {
                $q->whereNull('disposisi_user_id')
                  ->orWhere('status', 'draft');
            })
            ->count();

        $suratMasukTerbaru = Surat::where('jenis', 'masuk')
            ->latest()
            ->take(6)
            ->get();

        return view('admin.dashboard', compact(
            'users',
            'totalUsers',
            'countAdmin',
            'countPegawai',
            'countPimpinan',
            'totalSuratMasuk',
            'totalSuratKeluar',
            'suratBelumDisposisi',
            'suratMasukTerbaru'
        ));
    }

    // Daftar Pengguna
    public function index()
    {
        $users = User::all();
        return view('admin.users.index', compact('users'));
    }

    // Form Tambah
    public function create()
    {
        return view('admin.users.create');
    }

    // Proses Simpan Pengguna Baru
    public function store(Request $request)
    {
        $request->validate([
            'name'                  => ['required', 'string', 'max:255'],
            'email'                 => ['required', 'email', 'max:255', 'unique:users,email'],
            'role'                  => ['required', 'in:admin,pegawai,pimpinan'],
            'bagian'                => ['nullable', 'string', 'max:255'],
            'position'              => ['nullable', 'string', 'max:255'],
            'nip'                   => ['nullable', 'string', 'max:50', 'regex:/^[0-9\-\/\s]+$/'],
            // Password minimal 8 karakter dan wajib dikonfirmasi
            'password'              => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required'],
        ], [
            'name.required'                  => 'Nama lengkap wajib diisi.',
            'email.required'                 => 'Alamat email wajib diisi.',
            'email.email'                    => 'Format email tidak valid.',
            'email.unique'                   => 'Email sudah terdaftar di sistem.',
            'role.required'                  => 'Peran (role) pengguna wajib dipilih.',
            'role.in'                        => 'Peran pengguna tidak valid.',
            'nip.regex'                      => 'NIP hanya boleh berisi angka, spasi, tanda hubung (-), atau garis miring (/).',
            'password.required'              => 'Password wajib diisi.',
            'password.min'                   => 'Password minimal harus 8 karakter.',
            'password.confirmed'             => 'Konfirmasi password tidak cocok dengan password.',
            'password_confirmation.required' => 'Konfirmasi password wajib diisi.',
        ]);

        User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'role'     => $request->role,
            'bagian'   => $request->bagian,
            'position' => $request->position,
            'nip'      => $request->nip,
            'password' => Hash::make($request->password),
        ]);

        return redirect()->route('admin.users.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    // Form Edit
    public function edit(User $user)
    {
        return view('admin.users.edit', compact('user'));
    }

    // Proses Update Pengguna
    public function update(Request $request, User $user)
    {
        $rules = [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'role'     => ['required', 'in:admin,pegawai,pimpinan'],
            'bagian'   => ['nullable', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'nip'      => ['nullable', 'string', 'max:50', 'regex:/^[0-9\-\/\s]+$/'],
        ];

        // Admin tidak boleh mengubah password via update (ada mekanisme tersendiri)
        if ($request->filled('password')) {
            $rules['password']              = ['required', 'string', 'min:8', 'confirmed'];
            $rules['password_confirmation'] = ['required'];
        }

        $request->validate($rules, [
            'name.required'                  => 'Nama lengkap wajib diisi.',
            'email.required'                 => 'Alamat email wajib diisi.',
            'email.email'                    => 'Format email tidak valid.',
            'email.unique'                   => 'Email sudah digunakan oleh pengguna lain.',
            'role.required'                  => 'Peran (role) pengguna wajib dipilih.',
            'nip.regex'                      => 'NIP hanya boleh berisi angka, spasi, tanda hubung (-), atau garis miring (/).',
            'password.min'                   => 'Password minimal harus 8 karakter.',
            'password.confirmed'             => 'Konfirmasi password tidak cocok dengan password.',
            'password_confirmation.required' => 'Konfirmasi password wajib diisi.',
        ]);

        $updateData = [
            'name'     => $request->name,
            'email'    => $request->email,
            'bagian'   => $request->bagian,
            'position' => $request->position,
            'nip'      => $request->nip,
        ];

        // Admin tidak bisa mengubah role dirinya sendiri (mencegah eskalasi hak akses)
        if ($user->id !== auth()->id()) {
            $updateData['role'] = $request->role;
        }

        if ($request->filled('password')) {
            $updateData['password'] = Hash::make($request->password);
        }

        $user->update($updateData);

        return redirect()->route('admin.users.index')->with('success', 'Pengguna berhasil diperbarui.');
    }

    // Hapus Pengguna
    public function destroy(User $user)
    {
        // Tidak bisa hapus diri sendiri
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Tidak dapat menghapus akun Anda sendiri.');
        }

        $user->delete();
        return back()->with('success', 'Pengguna berhasil dihapus.');
    }

    // Hapus Banyak Pengguna Sekaligus (Bulk Delete)
    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            // Cast ke integer dan pastikan ID ada di database
            'ids.*' => ['integer', 'exists:users,id'],
        ]);

        // Cast semua ID ke integer dan filter akun sendiri
        $ids = array_filter(
            array_map('intval', $request->ids),
            fn ($id) => $id !== (int) auth()->id()
        );

        if (empty($ids)) {
            return back()->with('error', 'Tidak ada pengguna yang dapat dihapus (Anda tidak dapat menghapus akun sendiri).');
        }

        $count = User::whereIn('id', $ids)->count();
        User::whereIn('id', $ids)->delete();

        return back()->with('success', "{$count} pengguna berhasil dihapus.");
    }

    public function laporan()
    {
        $surats = Surat::where('status', 'disetujui')
            ->whereIn('jenis', ['keluar', 'keluar_full', 'balasan'])
            ->with(['user', 'penandatangans', 'pengirim'])
            ->latest()
            ->get();

        $nextNomorUrut   = \App\Http\Controllers\Admin\SuratController::getNextNomorUrut(date('Y'));
        $klasifikasiList = \App\Http\Controllers\Admin\SuratController::getKlasifikasiArsip();

        return view('admin.laporan.index', compact('surats', 'nextNomorUrut', 'klasifikasiList'));
    }
}
