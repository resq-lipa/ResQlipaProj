<?php

namespace Tests\Feature;

use App\Models\IncidentReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePhotoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function makeUser(string $role, string $username, string $name = 'Juan Dela Cruz', string $barangay = 'Kayumanggi'): User
    {
        return User::create([
            'full_name' => $name,
            'username' => $username,
            'email' => "{$username}@example.com",
            'original_email' => "{$username}@example.com",
            'phone_number' => '+639171234567',
            'barangay' => $barangay,
            'role' => $role,
            'account_status' => 'active',
            'password' => Hash::make('Password123'),
        ]);
    }

    private function asPortalUser(User $user): static
    {
        return $this->withSession(['user_id' => $user->id, 'user_name' => $user->full_name, 'user_role' => $user->role]);
    }

    // A real 1x1 PNG, so the test does not need the GD extension.
    private function photo(string $name = 'me.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    private function formData(User $user, array $extra = []): array
    {
        return $extra + [
            'full_name' => $user->full_name,
            'username' => $user->username,
            'email' => $user->email,
            'barangay' => $user->barangay,
            'role' => $user->role,
        ];
    }

    public function test_initials_use_the_first_name_and_the_whole_surname(): void
    {
        $cases = [
            'Aaron Vladimir De Castro' => 'AD',
            'Juan Dela Cruz' => 'JD',
            'Maria Santos' => 'MS',
            'Jose de la Paz Jr.' => 'JD',
            'Pedro Reyes III' => 'PR',
            'Ñino Óscar' => 'ÑÓ',
            'Administrator' => 'AD',
            '' => '?',
        ];

        foreach ($cases as $name => $initials) {
            $this->assertSame($initials, (new User(['full_name' => $name]))->initials(), $name);
        }
    }

    public function test_accounts_with_the_same_initials_get_different_colors(): void
    {
        $first = $this->makeUser('official', 'aaron', 'Aaron Vladimir De Castro');
        $second = $this->makeUser('official', 'amiel', 'Amiel Vincent De Castro');

        $this->assertSame($first->initials(), $second->initials());
        $this->assertNotSame($first->avatarColor(), $second->avatarColor());
    }

    public function test_staff_can_set_replace_and_remove_their_own_photo(): void
    {
        $official = $this->makeUser('official', 'kap');

        $this->asPortalUser($official)->post('/profile/photo', ['profile_photo' => $this->photo()])->assertSessionHas('success');
        $first = $official->fresh()->profile_photo_path;
        Storage::disk('public')->assertExists($first);
        $this->asPortalUser($official)->get('/map')->assertOk()->assertSee('storage/' . $first);

        $this->asPortalUser($official)->post('/profile/photo', ['profile_photo' => $this->photo('new.png')]);
        $second = $official->fresh()->profile_photo_path;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);

        $this->asPortalUser($official)->post('/profile/photo', ['remove_photo' => '1'])->assertSessionHas('success');
        $this->assertNull($official->fresh()->profile_photo_path);
        Storage::disk('public')->assertMissing($second);
    }

    public function test_only_images_are_accepted(): void
    {
        $official = $this->makeUser('official', 'kap');

        $this->asPortalUser($official)->post('/profile/photo', [
            'profile_photo' => UploadedFile::fake()->createWithContent('page.php', '<?php echo 1;'),
        ])->assertSessionHasErrors('profile_photo');
        $this->asPortalUser($official)->post('/profile/photo', [])->assertSessionHasErrors('profile_photo');

        $this->assertNull($official->fresh()->profile_photo_path);
    }

    public function test_admin_can_set_and_remove_another_users_photo(): void
    {
        $admin = $this->makeUser('admin', 'boss');
        $official = $this->makeUser('official', 'kap');

        $this->asPortalUser($admin)->put("/users/{$official->id}", $this->formData($official, ['profile_photo' => $this->photo()]))->assertSessionHas('success');
        $path = $official->fresh()->profile_photo_path;
        Storage::disk('public')->assertExists($path);

        // Saving the form without a new picture keeps the current one.
        $this->asPortalUser($admin)->put("/users/{$official->id}", $this->formData($official));
        $this->assertSame($path, $official->fresh()->profile_photo_path);

        $this->asPortalUser($admin)->get('/users')->assertOk()->assertSee('storage/' . $path);

        $this->asPortalUser($admin)->put("/users/{$official->id}", $this->formData($official, ['remove_photo' => '1']));
        $this->assertNull($official->fresh()->profile_photo_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_admin_can_add_a_user_with_a_photo(): void
    {
        $admin = $this->makeUser('admin', 'boss');

        $this->asPortalUser($admin)->post('/users', [
            'full_name' => 'New Official', 'username' => 'newbie', 'email' => 'newbie@example.com', 'role' => 'official',
            'barangay' => 'Kayumanggi', 'password' => 'Password123', 'confirm_password' => 'Password123', 'profile_photo' => $this->photo(),
        ])->assertSessionHas('success');

        Storage::disk('public')->assertExists(User::where('username', 'newbie')->value('profile_photo_path'));
    }

    public function test_map_shows_photos_only_to_staff_who_can_open_the_report(): void
    {
        $report = IncidentReport::create([
            'category' => 'Fire', 'description' => 'May sunog sa kanto', 'location_mode' => 'GPS',
            'latitude' => 13.94, 'longitude' => 121.16, 'barangay' => 'Kayumanggi', 'assigned_barangay' => 'Kayumanggi',
            'status' => 'pending', 'photos' => ['incident_photos/a.jpg', 'incident_photos/b.jpg'],
        ]);

        $this->asPortalUser($this->makeUser('official', 'own'))->getJson('/map/data')->assertOk()
            ->assertJsonPath('incidents.0.photos', [route('incidents.photo', [$report->id, 0]), route('incidents.photo', [$report->id, 1])])
            ->assertJsonPath('incidents.0.description', 'May sunog sa kanto');

        $this->asPortalUser($this->makeUser('official', 'other', barangay: 'Sabang'))->getJson('/map/data')->assertOk()
            ->assertJsonPath('incidents.0.photos', [])
            ->assertJsonPath('incidents.0.description', null);
    }
}
