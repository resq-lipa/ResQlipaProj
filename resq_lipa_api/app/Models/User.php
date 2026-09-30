<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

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

    // Permanently deletes the account and the personal files tied to it.
    // Incident reports stay for monitoring and statistics, but lose the link
    // to the account and the reporter's name/contact. Device tokens are removed
    // by their cascading foreign key; other references are nulled by theirs.
    // App sign-in tokens have no foreign key, so they are deleted here.
    public function deleteAccount(): void
    {
        $files = array_filter([
            $this->selfie_path,
            $this->valid_id_front_path,
            $this->valid_id_back_path,
            $this->profile_photo_path,
        ]);

        DB::transaction(function () {
            IncidentReport::where('user_id', $this->id)->update([
                'reporter_name'    => 'Deleted account',
                'reporter_contact' => null,
            ]);

            $this->tokens()->delete();
            $this->delete();
        });

        // Files go last so a failed delete never leaves an account without its ID.
        if ($files) {
            Storage::disk('public')->delete($files);
        }
    }
}
