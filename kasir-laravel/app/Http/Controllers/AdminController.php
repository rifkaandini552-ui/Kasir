<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http; // TAMBAHKAN INI UNTUK API FONNTE

class AdminController extends Controller
{
    // Get all admins
    public function index()
    {
        try {
            $admins = Admin::all()->map(function ($admin) {
                return [
                    'id'                     => $admin->id,
                    'username'               => $admin->username,
                    'email'                  => $admin->email,
                    'level'                  => $admin->level,
                    'status'                 => $admin->status,
                    'gambar'                 => $admin->gambar ? asset('storage/' . $admin->gambar) : null,
                    'last_edit_request'      => $admin->last_edit_request,
                    'edit_request_status'    => $admin->edit_request_status,
                    'pending_username'       => $admin->pending_username,
                    'pending_email'          => $admin->pending_email,
                    'login_attempts'         => $admin->login_attempts,
                    'locked_until'           => $admin->locked_until,
                    'created_at'             => $admin->created_at,
                    'updated_at'             => $admin->updated_at,
                    'pending_password'       => $admin->pending_password,
                    'password_request_status' => $admin->password_request_status,
                ];
            });

            return response()->json($admins);
        } catch (\Exception $e) {
            Log::error('Error fetching admins: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    // Get admin statistics
    public function stats()
    {
        try {
            $total       = Admin::count();
            $active      = Admin::where('status', 'active')->count();
            $blocked     = Admin::where('status', 'blocked')->count();
            $super_admin = Admin::where('level', 'super_admin')->count();
            $kasir       = Admin::where('level', 'kasir')->count();

            $pendingAkuns = Admin::where('status', 'pending')->count();

            $pendingEdits = Admin::where('status', 'active')
                ->where('edit_request_status', 'pending')
                ->count();

            return response()->json([
                'total'         => $total,
                'active'        => $active,
                'pending'       => $pendingAkuns + $pendingEdits,
                'blocked'       => $blocked,
                'super_admin'   => $super_admin,
                'kasir'         => $kasir,
                'pending_akuns' => $pendingAkuns,
                'pending_edits' => $pendingEdits,
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching stats: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    // Get pending admins
    public function pending()
    {
        try {
            $pendingAdmins = Admin::where(function ($q) {
                $q->where('status', 'pending')
                    ->orWhere(function ($q2) {
                        $q2->where('status', 'active')
                            ->where('edit_request_status', 'pending');
                    });
            })
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function ($admin) {
                    return [
                        'id'                  => $admin->id,
                        'username'            => $admin->username,
                        'email'               => $admin->email,
                        'level'               => $admin->level,
                        'status'              => $admin->status,
                        'edit_request_status' => $admin->edit_request_status,
                        'created_at'          => $admin->created_at,
                    ];
                });

            return response()->json($pendingAdmins);
        } catch (\Exception $e) {
            Log::error('Error fetching pending admins: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    // Create new admin
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required|string|unique:admin,username',
            'email'    => 'required|email|unique:admin,email',
            'password' => 'required|string|min:6',
            'level'    => 'required|in:super_admin,kasir',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors()
            ], 422);
        }

        try {
            if ($request->level === 'super_admin') {
                $countSuper = Admin::where('level', 'super_admin')->count();
                if ($countSuper >= 4) {
                    return response()->json([
                        'message' => 'Maksimal super admin adalah 4 akun.',
                    ], 422);
                }
            }

            $createdFromPanel = $request->boolean('created_from_panel');
            $status = $createdFromPanel ? 'active' : 'pending';

            $admin = Admin::create([
                'username'            => $request->username,
                'email'               => $request->email,
                'password'            => Hash::make($request->password),
                'level'               => $request->level,
                'status'              => $status,
                'edit_request_status' => null,
                'pending_username'    => null,
                'pending_email'       => null,
                'last_edit_request'   => null,
                'login_attempts'      => 0,
            ]);

            return response()->json([
                'message' => 'Admin berhasil ditambahkan',
                'admin'   => $admin
            ], 201);
        } catch (\Exception $e) {
            Log::error('Error creating admin: ' . $e->getMessage());
            return response()->json([
                'message' => 'Gagal menambahkan admin',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    // Update admin
    public function update(Request $request, $id)
    {
        try {
            $admin = Admin::findOrFail($id);

            $validator = Validator::make($request->all(), [
                'username' => 'required|string|unique:admin,username,' . $id,
                'email'    => 'required|email|unique:admin,email,' . $id,
                'password' => 'nullable|string|min:6',
                'level'    => 'required|in:super_admin,kasir',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validasi gagal',
                    'errors'  => $validator->errors()
                ], 422);
            }

            if ($request->level === 'super_admin' && $admin->level !== 'super_admin') {
                $countSuper = Admin::where('level', 'super_admin')->count();
                if ($countSuper >= 4) {
                    return response()->json([
                        'message' => 'Maksimal super admin adalah 4 akun.',
                    ], 422);
                }
            }

            $data = [
                'username' => $request->username,
                'email'    => $request->email,
                'level'    => $request->level,
            ];

            if ($request->filled('password')) {
                $data['password'] = Hash::make($request->password);
            }

            $admin->update($data);

            return response()->json([
                'message' => 'Admin berhasil diupdate',
                'admin'   => $admin
            ]);
        } catch (\Exception $e) {
            Log::error('Error updating admin: ' . $e->getMessage());
            return response()->json([
                'message' => 'Gagal update admin',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    // Delete admin
    public function destroy($id)
    {
        try {
            $admin = Admin::findOrFail($id);
            $admin->delete();

            return response()->json([
                'message' => 'Admin berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            Log::error('Error deleting admin: ' . $e->getMessage());
            return response()->json([
                'message' => 'Gagal hapus admin',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    // Approve admin
    public function approve($id)
    {
        try {
            $admin = Admin::findOrFail($id);
            $admin->update(['status' => 'active']);
            return response()->json(['message' => 'Admin berhasil disetujui']);
        } catch (\Exception $e) {
            Log::error('Error approving admin: ' . $e->getMessage());
            return response()->json([
                'message' => 'Gagal approve admin',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    // Block admin
    public function block($id)
    {
        try {
            $admin = Admin::findOrFail($id);
            $admin->update(['status' => 'blocked']);
            return response()->json(['message' => 'Admin berhasil diblokir']);
        } catch (\Exception $e) {
            Log::error('Error blocking admin: ' . $e->getMessage());
            return response()->json([
                'message' => 'Gagal block admin',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    // Unblock admin
    public function unblock($id)
    {
        try {
            $admin = Admin::findOrFail($id);
            $admin->update([
                'status'            => 'active',
                'login_attempts'    => 0,
                'locked_until'      => null,
                'last_failed_login' => null
            ]);
            return response()->json(['message' => 'Admin berhasil dibuka blokirnya']);
        } catch (\Exception $e) {
            Log::error('Error unblocking admin: ' . $e->getMessage());
            return response()->json([
                'message' => 'Gagal unblock admin',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    // ✅ GET: Ambil profil kasir yang login
    public function getProfile($id)
    {
        try {
            $admin = Admin::find($id);

            if (!$admin) {
                return response()->json([
                    'message' => 'Admin tidak ditemukan'
                ], 404);
            }

            return response()->json([
                'id_admin'            => $admin->id,
                'username'            => $admin->username,
                'email'               => $admin->email,
                'level'               => $admin->level,
                'status'              => $admin->status,
                'pending_username'    => $admin->pending_username,
                'pending_email'       => $admin->pending_email,
                'edit_request_status' => $admin->edit_request_status,
                'last_edit_request'   => $admin->last_edit_request,
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error fetching profile: ' . $e->getMessage());
            return response()->json([
                'message' => 'Terjadi kesalahan server',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    // ✅ POST: Kasir mengajukan perubahan profil
    public function requestProfileEdit(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required|string|max:255',
            'email'    => 'required|email|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors()
            ], 422);
        }

        try {
            $admin = Admin::find($id);

            if (!$admin) {
                return response()->json(['message' => 'Admin tidak ditemukan'], 404);
            }

            // Cek jika masih ada request pending
            if ($admin->edit_request_status === 'pending') {
                return response()->json([
                    'message' => 'Masih ada perubahan yang menunggu persetujuan'
                ], 400);
            }

            // Cek lock 2 hari setelah approved
            if ($admin->edit_request_status === 'approved' && $admin->last_edit_request) {
                $twoDays = 60 * 60 * 24 * 2;
                $diff = time() - strtotime($admin->last_edit_request);

                if ($diff < $twoDays) {
                    return response()->json([
                        'message' => 'Anda baru dapat mengajukan perubahan setelah 2 hari'
                    ], 400);
                }
            }

            // Simpan data pending
            $admin->pending_username = $request->username;
            $admin->pending_email = $request->email;
            $admin->edit_request_status = 'pending';
            $admin->last_edit_request = now();
            $admin->save();

            return response()->json([
                'message' => 'Perubahan profil berhasil diajukan, menunggu persetujuan Super Admin'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error requesting profile edit: ' . $e->getMessage());
            return response()->json([
                'message' => 'Gagal mengajukan perubahan',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    // ✅ POST: Super Admin approve perubahan profil
    public function approveProfileEdit($id)
    {
        try {
            $admin = Admin::find($id);

            if (!$admin) {
                return response()->json(['message' => 'Admin tidak ditemukan'], 404);
            }

            if ($admin->edit_request_status !== 'pending') {
                return response()->json(['message' => 'Tidak ada perubahan yang pending'], 400);
            }

            // Terapkan perubahan
            $admin->username = $admin->pending_username;
            $admin->email = $admin->pending_email;
            $admin->pending_username = null;
            $admin->pending_email = null;
            $admin->edit_request_status = 'approved';
            $admin->last_edit_request = now();
            $admin->save();

            return response()->json([
                'message' => 'Perubahan profil berhasil disetujui'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error approving profile edit: ' . $e->getMessage());
            return response()->json([
                'message' => 'Gagal menyetujui perubahan',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    // ✅ POST: Super Admin reject perubahan profil
    public function rejectProfileEdit($id)
    {
        try {
            $admin = Admin::find($id);

            if (!$admin) {
                return response()->json(['message' => 'Admin tidak ditemukan'], 404);
            }

            if ($admin->edit_request_status !== 'pending') {
                return response()->json(['message' => 'Tidak ada perubahan yang pending'], 400);
            }

            // Hapus perubahan pending
            $admin->pending_username = null;
            $admin->pending_email = null;
            $admin->edit_request_status = 'rejected';
            $admin->last_edit_request = now();
            $admin->save();

            return response()->json([
                'message' => 'Perubahan profil ditolak'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error rejecting profile edit: ' . $e->getMessage());
            return response()->json([
                'message' => 'Gagal menolak perubahan',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    // ✅ GET: List semua pending profile edits
    public function listPendingProfileEdits()
    {
        try {
            $pendingEdits = Admin::where('edit_request_status', 'pending')
                ->select('id', 'username', 'email', 'pending_username', 'pending_email', 'last_edit_request')
                ->get();

            return response()->json($pendingEdits, 200);
        } catch (\Exception $e) {
            Log::error('Error listing pending edits: ' . $e->getMessage());
            return response()->json([
                'message' => 'Gagal mengambil data',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

// STEP 1: Kasir input email di lupa password (DIUBAH UNTUK KIRIM OTP FONNTE)
   // STEP 1: Kasir input email & Sistem kirim OTP via Fonnte
    public function forgotPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:admin,email',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Email tidak ditemukan di sistem.',
                'errors'  => $validator->errors()
            ], 422);
        }

        $admin = Admin::where('email', $request->email)
            ->where('level', 'kasir')
            ->first();

        if (!$admin) {
            return response()->json([
                'message' => 'Reset password hanya untuk akun kasir.',
            ], 403);
        }

        // 1. Cek nomor WA DULU sebelum membuat OTP
        $nomor_wa = $admin->no_wa; 
        if (!$nomor_wa) {
            return response()->json([
                'message' => 'Akun ini tidak memiliki nomor WhatsApp yang terdaftar.',
            ], 400);
        }

        // 2. Generate 6 Digit OTP & Waktu Kedaluwarsa (10 menit)
        $otp = rand(100000, 999999);
        $admin->otp_code = $otp;
        $admin->otp_expired_at = Carbon::now()->addMinutes(10);
        $admin->save();

        // 3. Kirim via Fonnte menggunakan cURL
        $token_fonnte = 'RUB8A8XBpKuEJpfkUkMY'; // Token Fonnte kamu
        $pesan = "Halo {$admin->username}!\n\nKode OTP Lupa Password Anda adalah: *$otp*.\n\nKode ini berlaku selama 10 menit. Jangan berikan kepada siapapun.";

        $curl = curl_init();
        curl_setopt_array($curl, array(
          CURLOPT_URL => 'https://api.fonnte.com/send',
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_ENCODING => '',
          CURLOPT_MAXREDIRS => 10,
          CURLOPT_TIMEOUT => 0,
          CURLOPT_FOLLOWLOCATION => true,
          CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
          CURLOPT_CUSTOMREQUEST => 'POST',
          CURLOPT_POSTFIELDS => array(
            'target' => $nomor_wa,
            'message' => $pesan,
            'countryCode' => '62',
          ),
          CURLOPT_HTTPHEADER => array(
            "Authorization: $token_fonnte"
          ),
        ));

        // Mencegah error SSL di Localhost
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);

        // --- DEBUGGING FONNTE ---
        if ($err) {
            return response()->json([
                'message' => 'Gagal nyambung ke Fonnte: ' . $err
            ], 500);
        }

        $hasil_fonnte = json_decode($response, true);
        
        if (isset($hasil_fonnte['status']) && $hasil_fonnte['status'] == false) {
            return response()->json([
                'message' => 'Error dari Fonnte: ' . (isset($hasil_fonnte['reason']) ? $hasil_fonnte['reason'] : json_encode($hasil_fonnte))
            ], 500);
        }
        // --- AKHIR DEBUGGING ---

        return response()->json([
            'message'  => 'Kode OTP telah dikirim ke WhatsApp Anda.',
        ]);
    }

    // STEP 1.5: Verifikasi kode OTP dari form
    public function verifyOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:admin,email',
            'otp'   => 'required|string|min:6|max:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors()
            ], 422);
        }

        $admin = Admin::where('email', $request->email)->where('level', 'kasir')->first();

        if (!$admin) {
            return response()->json(['message' => 'Akun tidak ditemukan.'], 404);
        }

        // Cek apakah OTP cocok
        if ((string)$admin->otp_code !== (string)$request->otp) {
            return response()->json(['message' => 'Kode OTP salah.'], 400);
        }

        // Cek apakah OTP kedaluwarsa
        if (Carbon::now()->greaterThan($admin->otp_expired_at)) {
            return response()->json(['message' => 'Kode OTP sudah kedaluwarsa. Silakan request ulang.'], 400);
        }

        // Jika Sukses, kosongkan OTP agar tidak bisa dipakai 2x
        $admin->otp_code = null;
        $admin->otp_expired_at = null;
        $admin->save();

        return response()->json([
            'message'  => 'OTP Valid. Silakan isi password baru.',
            'admin_id' => $admin->id,
            'email'    => $admin->email,
        ]);
    }

    // STEP 2: Kasir isi password baru -> disimpan sebagai pending
    public function resetPasswordRequest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'admin_id'     => 'required|integer|exists:admin,id',
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors()
            ], 422);
        }

        $admin = Admin::findOrFail($request->admin_id);

        if ($admin->level !== 'kasir') {
            return response()->json([
                'message' => 'Reset password hanya untuk akun kasir.',
            ], 403);
        }

        $admin->update([
            'pending_password'        => Hash::make($request->new_password),
            'password_request_status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Permintaan ganti password tersimpan. Menunggu persetujuan super admin.',
            'status'  => 'pending',
        ]);
    }

    // STEP 3A: Super admin APPROVE permintaan ganti password
    public function approvePasswordReset($id)
    {
        $admin = Admin::findOrFail($id);

        if ($admin->level !== 'kasir') {
            return response()->json([
                'message' => 'Hanya password akun kasir yang bisa di-approve.',
            ], 403);
        }

        if (!$admin->pending_password || $admin->password_request_status !== 'pending') {
            return response()->json([
                'message' => 'Tidak ada permintaan ganti password yang pending.',
            ], 400);
        }

        $admin->update([
            'password'               => $admin->pending_password,
            'pending_password'       => null,
            'password_request_status' => 'approved',
        ]);

        return response()->json([
            'message' => 'Permintaan ganti password disetujui. Kasir bisa login dengan password baru.',
            'status'  => 'approved',
        ]);
    }

    // STEP 3B: Super admin REJECT permintaan ganti password
    public function rejectPasswordReset($id)
    {
        $admin = Admin::findOrFail($id);

        if ($admin->level !== 'kasir') {
            return response()->json([
                'message' => 'Hanya password akun kasir yang bisa ditolak.',
            ], 403);
        }

        if (!$admin->pending_password || $admin->password_request_status !== 'pending') {
            return response()->json([
                'message' => 'Tidak ada permintaan ganti password yang pending.',
            ], 400);
        }

        $admin->update([
            'pending_password'        => null,
            'password_request_status' => 'rejected',
        ]);

        return response()->json([
            'message' => 'Permintaan ganti password ditolak.',
            'status'  => 'rejected',
        ]);
    }

        // ✅ RESET LANGSUNG (KHUSUS SUPER ADMIN)
    public function resetPasswordDirect(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'admin_id'     => 'required|integer|exists:admin,id',
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors()
            ], 422);
        }

        try {
            $admin = Admin::findOrFail($request->admin_id);

            // Cek apakah ada request pending
            if ($admin->password_request_status === 'pending') {
                return response()->json([
                    'message' => 'Masih ada permintaan reset password yang pending.'
                ], 400);
            }

            // Reset password langsung
            $admin->update([
                'password'                => Hash::make($request->new_password),
                'pending_password'        => null,
                'password_request_status' => null,
            ]);

            return response()->json([
                'message' => 'Password berhasil diganti langsung oleh Super Admin.',
                'status'  => 'success',
            ], 200);

        } catch (\Exception $e) {
            Log::error('Error direct reset password: ' . $e->getMessage());
            return response()->json([
                'message' => 'Gagal reset password',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    // Get blocked users
    public function getBlockedUsers()
    {
        try {
            $blockedUsers = Admin::where('status', 'blocked')
                ->orWhereNotNull('locked_until')
                ->get()
                ->map(function ($admin) {
                    return [
                        'id'                => $admin->id,
                        'username'          => $admin->username,
                        'email'             => $admin->email,
                        'login_attempts'    => $admin->login_attempts,
                        'locked_until'      => $admin->locked_until,
                        'last_failed_login' => $admin->last_failed_login,
                    ];
                });

            return response()->json($blockedUsers);
        } catch (\Exception $e) {
            Log::error('Error fetching blocked users: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    // Unblock user
    public function unblockUser($id)
    {
        try {
            $admin = Admin::findOrFail($id);
            $admin->update([
                'login_attempts'    => 0,
                'locked_until'      => null,
                'last_failed_login' => null,
                'status'            => 'active'
            ]);

            return response()->json(['message' => 'User berhasil dibuka blokirnya']);
        } catch (\Exception $e) {
            Log::error('Error unblocking user: ' . $e->getMessage());
            return response()->json([
                'message' => 'Gagal unblock user',
                'error'   => $e->getMessage()
            ], 500);
        }
    }
}
