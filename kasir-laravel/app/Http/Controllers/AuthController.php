<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        // Validasi pakai email
        $validator = Validator::make($request->all(), [
            'email'    => 'required|string|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors()
            ], 422);
        }

        // Cari admin berdasarkan email
        $admin = Admin::where('email', $request->email)->first();

        // Cek apakah user ada
        if (!$admin) {
            return response()->json([
                'message' => 'Email atau password salah'
            ], 401);
        }

        // Cek apakah akun terblokir (khusus kasir)
        if ($admin->level === 'kasir' && $admin->locked_until && Carbon::now()->lt($admin->locked_until)) {
            $remainingMinutes = Carbon::now()->diffInMinutes($admin->locked_until);
            return response()->json([
                'message'           => 'Akun Anda terblokir karena terlalu banyak percobaan login yang gagal. Hubungi Super Admin untuk membuka blokir.',
                'blocked'           => true,
                'locked_until'      => $admin->locked_until->format('Y-m-d H:i:s'),
                'remaining_minutes' => $remainingMinutes
            ], 423); // 423 Locked
        }

        // Reset lock jika sudah lewat waktu (otomatis unlock setelah 30 menit)
        if ($admin->locked_until && Carbon::now()->gte($admin->locked_until)) {
            $admin->update([
                'login_attempts'    => 0,
                'locked_until'      => null,
                'last_failed_login' => null,
                'status'            => 'active'
            ]);
        }

        // Cek password
        if (!Hash::check($request->password, $admin->password)) {

            if ($admin->level === 'kasir') {
                $admin->increment('login_attempts');
                $admin->update(['last_failed_login' => Carbon::now()]);

                $attempts  = $admin->login_attempts;
                $remaining = 5 - $attempts;

                if ($attempts >= 5) {
                    $admin->update([
                        'locked_until' => Carbon::now()->addMinutes(30),
                        'status'       => 'blocked'
                    ]);

                    return response()->json([
                        'message'      => 'Akun Anda telah diblokir karena 5 kali percobaan login gagal. Hubungi Super Admin untuk membuka blokir.',
                        'blocked'      => true,
                        'attempts'     => $attempts,
                        'locked_until' => $admin->locked_until->format('Y-m-d H:i:s')
                    ], 423);
                }

                if ($attempts >= 3) {
                    return response()->json([
                        'message'   => "Email atau password salah. Anda sudah salah {$attempts} kali. Akun akan terblokir jika salah {$remaining} kali lagi.",
                        'attempts'  => $attempts,
                        'remaining' => $remaining,
                        'warning'   => true
                    ], 401);
                }

                return response()->json([
                    'message'   => 'Email atau password salah.',
                    'attempts'  => $attempts,
                    'remaining' => $remaining
                ], 401);
            }

            return response()->json([
                'message' => 'Email atau password salah'
            ], 401);
        }

        if ($admin->status === 'pending') {
            return response()->json([
                'message' => 'Akun Anda belum disetujui oleh Super Admin'
            ], 403);
        }

        if ($admin->status === 'blocked') {
            return response()->json([
                'message' => 'Akun Anda diblokir. Hubungi Super Admin'
            ], 403);
        }

        if ($admin->level === 'kasir') {
            $admin->update([
                'login_attempts'    => 0,
                'locked_until'      => null,
                'last_failed_login' => null
            ]);
        }

        return response()->json([
            'message' => 'Login berhasil',
            'admin'   => [
                'id'        => $admin->id,
                'username'  => $admin->username,
                'email'     => $admin->email,
                'level'     => $admin->level,
                'status'    => $admin->status,
                'image_url' => $admin->gambar ? asset('storage/' . $admin->gambar) : null,
            ]
        ], 200);
    }

    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required|string|unique:admin,username',
            'email'    => 'required|email|unique:admin,email',
            'password' => 'required|string|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors()
            ], 422);
        }

        $admin = Admin::create([
            'username'       => $request->username,
            'email'          => $request->email,
            'password'       => Hash::make($request->password),
            'level'          => 'kasir',
            'status'         => 'pending',
            'login_attempts' => 0,
        ]);

        return response()->json([
            'message' => 'Registrasi berhasil. Menunggu persetujuan admin.',
            'admin'   => [
                'id'       => $admin->id,
                'username' => $admin->username,
                'email'    => $admin->email,
                'level'    => $admin->level,
                'status'   => $admin->status,
            ]
        ], 201);
    }

    public function logout()
    {
        return response()->json([
            'message' => 'Logout berhasil'
        ]);
    }

    public function unblockUser($id)
    {
        $admin = Admin::findOrFail($id);

        if ($admin->level !== 'kasir') {
            return response()->json([
                'message' => 'Hanya akun kasir yang bisa di-unblock.'
            ], 400);
        }

        $admin->update([
            'login_attempts'    => 0,
            'locked_until'      => null,
            'last_failed_login' => null,
            'status'            => 'active'
        ]);

        return response()->json([
            'message' => 'Akun berhasil dibuka blokirnya.',
            'admin'   => [
                'id'       => $admin->id,
                'username' => $admin->username,
                'email'    => $admin->email,
                'level'    => $admin->level,
                'status'   => $admin->status,
            ]
        ], 200);
    }

    public function getBlockedUsers()
    {
        $blockedUsers = Admin::where('level', 'kasir')
            ->where(function ($query) {
                $query->where('status', 'blocked')
                    ->orWhere(function ($q) {
                        $q->whereNotNull('locked_until')
                            ->where('locked_until', '>', Carbon::now());
                    });
            })
            ->get();

        return response()->json([
            'blocked_users' => $blockedUsers
        ], 200);
    }
}
