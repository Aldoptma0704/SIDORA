<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\User;

/**
 * ProfileController
 *
 * PERBAIKAN KEAMANAN:
 * 1. Validasi MIME type berdasarkan konten file (bukan hanya ekstensi)
 * 2. Pembatasan ukuran file yang lebih ketat
 * 3. Penamaan file menggunakan random UUID, bukan ID user (mencegah enumeration)
 * 4. Validasi base64 yang lebih aman untuk foto profil yang di-crop
 * 5. Penghapusan file lama setelah penggantian (tidak menumpuk file di storage)
 * 6. Pembatasan perubahan profil — admin hanya bisa edit nama/email sendiri
 */
class ProfileController extends Controller
{
    // Ekstensi dan MIME type gambar yang diperbolehkan
    private const ALLOWED_IMAGE_MIMES = ['jpg', 'jpeg', 'png'];
    private const ALLOWED_MIME_TYPES  = ['image/jpeg', 'image/png'];

    // Batas ukuran file (dalam KB)
    private const MAX_SIGNATURE_SIZE    = 2048;  // 2 MB
    private const MAX_PROFILE_PHOTO_SIZE = 5120; // 5 MB

    public function show()
    {
        $user = Auth::user();
        return view('profile.index', compact('user'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        // Admin hanya dapat mengubah nama dan email
        if ($user->role === 'admin') {
            $request->validate([
                'name'  => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
            ]);

            $user->update([
                'name'  => $request->name,
                'email' => $request->email,
            ]);
        }

        // ================================================================
        // PEMBARUAN TANDA TANGAN DIGITAL
        // ================================================================
        if ($request->hasFile('signature')) {
            $this->validateImageFile($request, 'signature', self::MAX_SIGNATURE_SIZE);

            // Validasi konten MIME type file secara mendalam (bukan hanya ekstensi)
            $this->validateMimeType($request->file('signature'));

            // Hapus file tanda tangan lama jika ada
            if ($user->signature) {
                Storage::disk('public')->delete('signatures/' . $user->signature);
            }

            // Gunakan nama file acak (UUID) agar tidak bisa diterka orang lain
            $ext      = $request->signature->extension();
            $filename = \Illuminate\Support\Str::uuid() . '_signature.' . $ext;
            $request->signature->storeAs('signatures', $filename, 'public');

            $user->signature = $filename;
            $user->save();
        }

        // ================================================================
        // PEMBARUAN FOTO PROFIL — Jalur Cropper (Base64)
        // ================================================================
        if ($request->filled('cropped_profile_photo')) {
            $this->handleBase64PhotoUpload($request, $user);
        }
        // PEMBARUAN FOTO PROFIL — Jalur Upload Langsung
        elseif ($request->hasFile('profile_photo')) {
            $this->handleDirectPhotoUpload($request, $user);
        }

        return redirect()->back()->with('success', 'Profil berhasil diperbarui.');
    }

    // ====================================================================
    // PRIVATE HELPERS
    // ====================================================================

    /**
     * Tangani upload foto profil yang sudah di-crop (base64 string).
     */
    private function handleBase64PhotoUpload(Request $request, User $user): void
    {
        $data = $request->input('cropped_profile_photo');

        // Validasi format: harus data URI dengan tipe yang diizinkan
        if (!preg_match('/^data:image\/(jpeg|png|jpg);base64,/', $data, $typeMatch)) {
            return;
        }

        // Ambil dan decode bagian base64 (setelah koma)
        $base64Data = substr($data, strpos($data, ',') + 1);
        $decoded    = base64_decode($base64Data, true); // strict mode

        // Tolak jika decoding gagal atau ukuran melebihi 5 MB
        if ($decoded === false || strlen($decoded) > (self::MAX_PROFILE_PHOTO_SIZE * 1024)) {
            return;
        }

        // Validasi konten binary — harus benar-benar gambar JPEG/PNG
        $finfo    = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->buffer($decoded);

        if (!in_array($mimeType, self::ALLOWED_MIME_TYPES, true)) {
            return; // Tolak diam-diam jika bukan gambar valid
        }

        // Tentukan ekstensi berdasarkan MIME type aktual
        $ext = ($mimeType === 'image/png') ? 'png' : 'jpg';

        // Hapus foto lama
        if ($user->profile_photo) {
            Storage::disk('public')->delete('profile_photos/' . $user->profile_photo);
        }

        // Simpan dengan nama acak
        $filename = \Illuminate\Support\Str::uuid() . '_photo.' . $ext;
        Storage::disk('public')->put('profile_photos/' . $filename, $decoded);

        $user->profile_photo = $filename;
        $user->save();
    }

    /**
     * Tangani upload foto profil langsung tanpa crop.
     */
    private function handleDirectPhotoUpload(Request $request, User $user): void
    {
        $this->validateImageFile($request, 'profile_photo', self::MAX_PROFILE_PHOTO_SIZE);
        $this->validateMimeType($request->file('profile_photo'));

        if ($user->profile_photo) {
            Storage::disk('public')->delete('profile_photos/' . $user->profile_photo);
        }

        $ext      = $request->profile_photo->extension();
        $filename = \Illuminate\Support\Str::uuid() . '_photo.' . $ext;
        $request->profile_photo->storeAs('profile_photos', $filename, 'public');

        $user->profile_photo = $filename;
        $user->save();
    }

    /**
     * Validasi file gambar — ekstensi, ukuran, dan tipe MIME.
     */
    private function validateImageFile(Request $request, string $field, int $maxKb): void
    {
        $request->validate([
            $field => [
                'required',
                'file',
                'image',
                'mimes:' . implode(',', self::ALLOWED_IMAGE_MIMES),
                'max:' . $maxKb,
            ],
        ]);
    }

    /**
     * Validasi MIME type berdasarkan konten file yang sebenarnya
     * (bukan hanya berdasarkan ekstensi nama file — ini yang sering dieksploitasi).
     */
    private function validateMimeType(\Illuminate\Http\UploadedFile $file): void
    {
        $finfo    = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file->getRealPath());

        if (!in_array($mimeType, self::ALLOWED_MIME_TYPES, true)) {
            abort(422, 'Format file tidak valid. Hanya gambar JPEG dan PNG yang diperbolehkan.');
        }
    }
}
