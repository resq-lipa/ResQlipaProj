<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\UploadedFile;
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

    // Where surnames like "De Castro" or "Dela Cruz" begin.
    private const SURNAME_PARTICLES = ['de', 'del', 'dela', 'delas', 'delos', 'la', 'las', 'los', 'san', 'santa', 'santo', 'sta', 'sto', 'van', 'von'];
    private const NAME_SUFFIXES = ['jr', 'sr', 'ii', 'iii', 'iv', 'v'];

    // Avatar backgrounds when there is no photo (all readable under white text).
    private const AVATAR_COLORS = ['#9d1830', '#1d4ed8', '#047857', '#7c3aed', '#b45309', '#0e7490', '#be185d', '#4d7c0f', '#4338ca', '#c2410c'];

    /** First letters of the first name and the surname: "Aaron Vladimir De Castro" is "AD". */
    public function initials(): string
    {
        $words = preg_split('/[\s,]+/u', trim((string) $this->full_name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $plain = fn (string $word) => mb_strtolower(rtrim($word, '.'));

        while (count($words) > 1 && in_array($plain(end($words)), self::NAME_SUFFIXES, true)) {
            array_pop($words);
        }

        if (count($words) < 2) {
            return mb_strtoupper(mb_substr($words[0] ?? '?', 0, 2));
        }

        $surname = count($words) - 1;
        while ($surname > 1 && in_array($plain($words[$surname - 1]), self::SURNAME_PARTICLES, true)) {
            $surname--;
        }

        return mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[$surname], 0, 1));
    }

    /** One color per account, so people with the same initials still look different. */
    public function avatarColor(): string
    {
        return self::AVATAR_COLORS[(int) $this->id % count(self::AVATAR_COLORS)];
    }

    /** The picture set in the app or the web portal, or null to show initials. */
    public function profilePhotoUrl(): ?string
    {
        return $this->profile_photo_path ? asset('storage/' . ltrim($this->profile_photo_path, '/')) : null;
    }

    /** Saves a new picture (or removes it with null) and deletes the old file. */
    public function setProfilePhoto(?UploadedFile $photo): void
    {
        $old = $this->profile_photo_path;
        $path = null;

        if ($photo) {
            $path = $photo->store('profile_photos', 'public');
            if (! $path) {
                throw new \RuntimeException('The profile photo could not be saved.');
            }
        }

        $this->update(['profile_photo_path' => $path]);

        // Last, so a failed save never leaves the account without its picture.
        if ($old) {
            Storage::disk('public')->delete($old);
        }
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
