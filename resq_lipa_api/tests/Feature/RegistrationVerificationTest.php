<?php

namespace Tests\Feature;

use App\Mail\RegistrationStatusMail;
use App\Mail\WelcomeMail;
use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $username, string $barangay, string $status = 'active'): User
    {
        return User::create([
            'full_name' => ucfirst($username) . ' Tester',
            'username' => $username,
            'email' => "{$username}@example.com",
            'original_email' => "{$username}@example.com",
            'phone_number' => '+6391712' . random_int(10000, 99999),
            'barangay' => $barangay,
            'role' => $role,
            'account_status' => $status,
            'password' => Hash::make('Password123'),
        ]);
    }

    private function portal(User $user): array
    {
        return ['user_id' => $user->id, 'user_name' => $user->full_name, 'user_role' => $user->role];
    }

    // Finishes an app registration the way the app does: email code verified.
    private function completeRegistration(string $username, string $barangay)
    {
        Cache::put('pending_registration:4242', [
            'full_name' => 'Juan Dela Cruz',
            'username' => $username,
            'email' => "{$username}@example.com",
            'phone_number' => '+639171234567',
            'barangay' => $barangay,
            'valid_id_type' => 'PhilSys National ID',
            'password' => bcrypt('Password123'),
            'selfie_path' => null,
            'valid_id_front_path' => null,
            'valid_id_back_path' => null,
            'otp' => '123456',
            'otp_expires_at' => now()->addMinutes(10)->toDateTimeString(),
        ], now()->addMinutes(10));

        return $this->postJson('/api/register/verify-otp', ['user_id' => 4242, 'otp' => '123456']);
    }

    public function test_with_approval_on_new_residents_wait_and_cannot_sign_in(): void
    {
        Mail::fake();

        $this->completeRegistration('juan', 'Malitlit')
            ->assertOk()
            ->assertJsonPath('pending', true)
            ->assertJsonFragment(['message' => 'Email verified. The officials of Barangay Malitlit will verify your registration. We will email you once it is approved, then you can sign in.']);

        $this->assertSame('pending', User::where('username', 'juan')->value('account_status'));
        Mail::assertSent(RegistrationStatusMail::class, fn ($m) => $m->kind === 'received');

        $this->postJson('/api/login', ['login' => 'juan', 'password' => 'Password123'])
            ->assertStatus(403)
            ->assertJsonPath('message', 'Your account is waiting for verification by the officials of Barangay Malitlit. We will email you once it is approved.');
    }

    public function test_with_approval_off_residents_can_sign_in_right_away(): void
    {
        Mail::fake();
        AppSetting::setBool(AppSetting::RESIDENT_APPROVAL, false);

        $this->completeRegistration('maria', 'Malitlit')->assertOk()->assertJsonPath('pending', false);

        $this->assertSame('active', User::where('username', 'maria')->value('account_status'));
        Mail::assertSent(WelcomeMail::class);
        $this->postJson('/api/login', ['login' => 'maria', 'password' => 'Password123'])->assertOk();
    }

    public function test_officials_review_only_their_barangay_and_admins_review_all(): void
    {
        Mail::fake();
        $official = $this->makeUser('official', 'kagawad', 'Malitlit');
        $admin = $this->makeUser('admin', 'boss', 'Lipa City');
        $mine = $this->makeUser('resident', 'pedro', 'Malitlit', 'pending');
        $other = $this->makeUser('resident', 'jose', 'Anilao', 'pending');

        $this->withSession($this->portal($official))->get('/registrations')
            ->assertOk()->assertSee('Pedro Tester')->assertDontSee('Jose Tester');
        $this->withSession($this->portal($admin))->get('/registrations')
            ->assertOk()->assertSee('Pedro Tester')->assertSee('Jose Tester');

        $this->withSession($this->portal($official))->post("/registrations/{$other->id}/approve")->assertForbidden();
        $this->assertSame('pending', $other->fresh()->account_status);

        $this->withSession($this->portal($official))->post("/registrations/{$mine->id}/approve")->assertRedirect();
        $this->assertSame('active', $mine->fresh()->account_status);
        Mail::assertSent(WelcomeMail::class, fn ($m) => $m->approved === true);

        $this->withSession($this->portal($admin))->post("/registrations/{$other->id}/approve")->assertRedirect();
        $this->assertSame('active', $other->fresh()->account_status);
    }

    public function test_rejecting_needs_a_reason_and_removes_the_registration(): void
    {
        Mail::fake();
        $official = $this->makeUser('official', 'kagawad', 'Malitlit');
        $resident = $this->makeUser('resident', 'pedro', 'Malitlit', 'pending');

        $this->withSession($this->portal($official))->post("/registrations/{$resident->id}/reject", ['reason' => ''])
            ->assertSessionHasErrors('reason');
        $this->assertNotNull($resident->fresh());

        $this->withSession($this->portal($official))
            ->post("/registrations/{$resident->id}/reject", ['reason' => 'We could not confirm that you live in Malitlit.'])
            ->assertRedirect();

        $this->assertNull(User::find($resident->id));
        Mail::assertSent(RegistrationStatusMail::class, fn ($m) => $m->kind === 'rejected' && str_contains($m->reason, 'Malitlit'));
    }

    public function test_officials_can_open_id_photos_only_of_residents_waiting_for_them(): void
    {
        $official = $this->makeUser('official', 'kagawad', 'Malitlit');
        $active = $this->makeUser('resident', 'ana', 'Malitlit');

        // An active resident's ID stays admin-only.
        $this->withSession($this->portal($official))->get("/users/{$active->id}/document/selfie")->assertForbidden();
    }

    public function test_only_admins_can_turn_the_approval_off(): void
    {
        $official = $this->makeUser('official', 'kagawad', 'Malitlit');
        $admin = $this->makeUser('admin', 'boss', 'Lipa City');

        $this->withSession($this->portal($official))->post('/settings/resident-approval', ['required' => 0]);
        $this->assertTrue(AppSetting::bool(AppSetting::RESIDENT_APPROVAL, true));

        $this->withSession($this->portal($admin))->post('/settings/resident-approval', ['required' => 0])->assertRedirect();
        $this->assertFalse(AppSetting::bool(AppSetting::RESIDENT_APPROVAL, true));
    }

    public function test_the_list_is_paged_and_searchable(): void
    {
        $admin = $this->makeUser('admin', 'boss', 'Lipa City');
        foreach (range(1, 12) as $i) {
            $this->makeUser('resident', "res{$i}", 'Malitlit', 'pending');
        }
        $this->makeUser('resident', 'findme', 'Anilao', 'pending');

        $this->withSession($this->portal($admin))->get('/registrations')
            ->assertOk()->assertSee('Waiting: <strong class="font-extrabold">13</strong>', false)
            ->assertSee('Res1 Tester')->assertDontSee('Findme Tester'); // 10 per page, oldest first
        $this->withSession($this->portal($admin))->get('/registrations?search=findme')
            ->assertSee('Findme Tester')->assertDontSee('Res1 Tester');
        $this->withSession($this->portal($admin))->get('/registrations?barangay=Anilao')
            ->assertSee('Findme Tester')->assertDontSee('Res2 Tester');
    }

    public function test_admin_forms_accept_only_valid_mobile_numbers(): void
    {
        $admin = $this->makeUser('admin', 'boss', 'Lipa City');
        $form = fn (string $phone, string $username) => [
            'full_name' => 'New Official', 'username' => $username, 'email' => "{$username}@example.com",
            'phone_number' => $phone, 'barangay' => 'Tambo', 'role' => 'official',
            'password' => 'Password123', 'confirm_password' => 'Password123',
        ];

        $this->withSession($this->portal($admin))->post('/users', $form('0917abc', 'bad1'))->assertSessionHasErrors('phone_number');
        $this->withSession($this->portal($admin))->post('/users', $form('091712345678', 'bad2'))->assertSessionHasErrors('phone_number');
        $this->assertFalse(User::whereIn('username', ['bad1', 'bad2'])->exists());

        $this->withSession($this->portal($admin))->post('/users', $form('09171234567', 'good'))->assertSessionHasNoErrors();
        $this->assertSame('+639171234567', User::where('username', 'good')->value('phone_number'));
    }
}
