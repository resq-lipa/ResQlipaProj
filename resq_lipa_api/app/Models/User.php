<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

     protected $fillable = [
        'full_name', 'username', 'email', 'phone_number',
        'barangay', 'valid_id_type', 'role', 'account_status', 'password',
        'selfie_path', 'valid_id_front_path', 'valid_id_back_path',
        'profile_photo_path',
        'original_username', 'original_email',
        'otp', 'otp_expires_at',
    ];

    protected $hidden = ['password', 'remember_token', 'otp'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'otp_expires_at'    => 'datetime',
            'password'          => 'hashed',
        ];
    }
}
