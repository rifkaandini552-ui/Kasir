<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Admin extends Model
{
    use HasFactory;

    protected $table = 'admin';

    protected $fillable = [
        'username',
        'email',
        'password',
        'level',
        'status',
        'gambar',
        'last_edit_request',
        'edit_request_status',
        'pending_username',
        'pending_email',
        'login_attempts',
        'locked_until',
        'last_failed_login',
        // tambahkan ini
        'pending_password',
        'password_request_status',
        
        // Tambahan untuk fitur OTP Fonnte:
        'no_wa',
        'otp_code',
        'otp_expired_at',
    ];

    protected $hidden = [
        'password',
    ];

    protected $appends = ['image_url'];

    protected $casts = [
        'last_edit_request' => 'datetime',
        'locked_until'      => 'datetime',
        'last_failed_login' => 'datetime',
    ];

    public function getImageUrlAttribute()
    {
        if (!empty($this->gambar)) {
            return url('storage/' . $this->gambar);
        }
        return null;
    }
}
