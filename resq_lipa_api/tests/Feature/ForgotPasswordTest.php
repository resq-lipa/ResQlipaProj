<?php

namespace Tests\Feature;

use App\Mail\OtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ForgotPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_request_password_reset_with_email_otp(): void
    {
        Mail::fake();

        $user = User::create([
            'full_name' => 'Admin User',
            'username' => 'adminuser',
            'email' => 'admin@example.com',
            'original_email' => 'admin@example.com',
            'phone_number' => '+639171234567',
            'barangay' => 'Barangay 1',
            'role' => 'admin',
            'account_status' => 'active',
            'password' => Hash::make('old-password'),
        ]);

        $response = $this->post('/forgot-password', ['email' => 'admin@example.com']);

        $response->assertRedirect('/forgot-password/verify');
        $response->assertSessionHas('password_reset_email', 'admin@example.com');
        $pending = Cache::get("password_reset:{$user->email}");
        $this->assertNotNull($pending);
        $this->assertArrayHasKey('otp', $pending);
        $this->assertArrayHasKey('otp_expires_at', $pending);
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use ($user): bool {
            return $mail->hasTo($user->email);
        });

        $response = $this->withSession(['password_reset_email' => $user->email])
            ->post('/forgot-password/reset', [
                'otp' => $pending['otp'],
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ]);

        $response->assertRedirect('/login');
        $user->refresh();
        $this->assertTrue(Hash::check('NewPassword123!', $user->password));
        $this->assertNull($user->otp);
        $this->assertNull($user->otp_expires_at);
    }

    public function test_resident_cannot_request_password_reset(): void
    {
        Mail::fake();

        User::create([
            'full_name' => 'Resident User',
            'username' => 'residentuser',
            'email' => 'resident@example.com',
            'original_email' => 'resident@example.com',
            'phone_number' => '+639171234568',
            'barangay' => 'Barangay 2',
            'role' => 'resident',
            'account_status' => 'active',
            'password' => Hash::make('old-password'),
        ]);

        $response = $this->from('/forgot-password')->post('/forgot-password', ['email' => 'resident@example.com']);

        $response->assertRedirect('/forgot-password');
        $response->assertSessionHas('error');
        Mail::assertNothingSent();
    }
}
