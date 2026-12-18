<?php

namespace App\Http\Controllers;

use App\Mail\OtpMail;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class UserController extends Controller
{
    private const PHOTO_RULE = 'nullable|file|mimes:jpeg,jpg,png|max:10240';
    private const PHOTO_MESSAGES = [
        'profile_photo.mimes' => 'The profile picture must be a JPG or PNG image.',
        'profile_photo.max' => 'The profile picture must not exceed 10MB.',
        'profile_photo.uploaded' => 'The profile picture could not be uploaded. Try a smaller image.',
    ];

    public function loginPage()
    {
        if (session()->has('user_id')) {
            return redirect('/dashboard');
        }

        return view('auth.login');
    }

    public function webLogin(Request $request)
    {
        $request->validate([
            'username' => 'required',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->username)
            ->orWhere('username', $request->username)
            ->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            $this->logFailedLogin($request->username, $user, 'wrong username/email or password', 'web portal');

            return back()->withErrors(['login' => 'Invalid username/email or password.']);
        }

        if ($user->account_status !== 'active') {
            $this->logFailedLogin($request->username, $user, "account is {$user->account_status}", 'web portal');

            return back()->withErrors(['login' => 'Your account is inactive or suspended. Contact admin.']); //will add separate condition for suspended accounts if needed
        }

        if (! in_array($user->role, ['admin', 'official'])) {
            $this->logFailedLogin($request->username, $user, 'residents cannot use the web portal', 'web portal');

            return back()->withErrors(['login' => 'You do not have access to this portal.']);
        }

        Session::put('user_id', $user->id);
        Session::put('user_name', $user->full_name);
        Session::put('user_role', $user->role);

        ActivityLog::record('auth.login', 'Signed in to the web portal.', $user);

        return redirect('/dashboard');
    }

    private function logFailedLogin(string $login, ?User $user, string $reason, string $where): void
    {
        $description = $user
            ? "Failed sign-in to the {$where}: {$reason}."
            : "Failed sign-in to the {$where} with an unknown username/email.";

        ActivityLog::record('auth.login_failed', $description, $user, $user, ['login' => $login, 'reason' => $reason]);
    }

    public function webLogout(Request $request)
    {
        ActivityLog::record('auth.logout', 'Signed out of the web portal.');

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    public function forgotPasswordPage()
    {
        return view('auth.forgot-password');
    }

    public function sendResetOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $request->email)->first();

        // Same generic message whether the account doesn't exist, or exists
        // but isn't an Admin — this avoids revealing account existence/role
        // to whoever is testing emails against this form.
        if (! $user || $user->role !== 'admin') {
            return back()->with(
                'error',
                'No account was found with that email address.'
            );
        }

        $otp             = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAtCarbon = now()->addMinutes(5);

        Cache::put("password_reset:{$user->email}", [
            'otp' => $otp,
            'otp_expires_at' => $expiresAtCarbon->toDateTimeString(),
        ], $expiresAtCarbon);

        Session::put('password_reset_email', $user->email);
        Session::put('password_reset_expires_at', $expiresAtCarbon->toIso8601String());

        try {

            Mail::to($user->email)->send(new OtpMail($otp, $user->full_name, 'password_reset'));

        } catch (Throwable $e) {

            Log::error('Forgot password email failed.', [
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);

            Cache::forget("password_reset:{$user->email}");
            Session::forget('password_reset_email');
            Session::forget('password_reset_expires_at');

            return back()
                ->withInput()
                ->with(
                    'error',
                    'We were unable to send the reset code right now. Please check your internet connection or try again in a few minutes.'
                );
        }

        ActivityLog::record('auth.password_reset_requested', 'Requested a password reset code for the web portal.', $user);

        return redirect('/forgot-password/verify')
            ->with('success', 'A reset code has been sent to your email.');
    }

    public function forgotPasswordVerifyPage()
    {
        if (! Session::has('password_reset_email')) {
            return redirect('/forgot-password')->withErrors(['email' => 'Please request a reset code first.']);
        }

        return view('auth.forgot-password-verify');
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'otp'      => 'required|string|size:6',
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/',
            ],
        ], [
            'password.regex' => 'Password must be at least 8 characters long and include both letters and numbers.',
        ]);

        $email = Session::get('password_reset_email');

        if (! $email) {
            return redirect('/forgot-password')->withErrors(['email' => 'Please request a reset code first.']);
        }

        $pending = Cache::get("password_reset:{$email}");

        if (! $pending) {
            return back()->withErrors(['otp' => 'Reset code expired. Please request a new one.']);
        }

        if ($pending['otp'] !== $request->otp) {
            return back()->withErrors(['otp' => 'Invalid reset code.']);
        }

        if (now()->isAfter($pending['otp_expires_at'])) {
            Cache::forget("password_reset:{$email}");

            return back()->withErrors(['otp' => 'Reset code expired. Please request a new one.']);
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            return redirect('/forgot-password')->withErrors(['email' => 'Account not found.']);
        }

        try {
            $user->update(['password' => Hash::make($request->password)]);

            Cache::forget("password_reset:{$email}");

            Session::forget('password_reset_email');
            Session::forget('password_reset_expires_at');

            ActivityLog::record('auth.password_reset', 'Reset the password with an emailed code (web portal).', $user);

            return redirect('/login')
                ->with('success', 'Password reset successfully. Please sign in.');
        } catch (\Exception $e) {
            Log::error('Password reset failed: ' . $e->getMessage());
            return back()->with('error', 'Something went wrong while resetting your password. Please try again.');
        }
    }

    public function index(Request $request)
    {
        $query = User::query()->where('account_status', '!=', 'rejected');

        $includeResidents = $request->boolean('include_residents');

        if ($request->filled('search')) {
            $operator = DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';

            $query->where(function ($q) use ($request, $operator) {
                $q->where('full_name', $operator, '%' . $request->search . '%')
                ->orWhere('username', $operator, '%' . $request->search . '%')
                ->orWhere('email', $operator, '%' . $request->search . '%')
                ->orWhere('original_username', $operator, '%' . $request->search . '%')
                ->orWhere('original_email', $operator, '%' . $request->search . '%');
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        } elseif (! $includeResidents) {
            $query->where('role', '!=', 'resident');
        }

        if ($request->filled('status')) {
            $query->where('account_status', $request->status);
        }

        $stats = [
            'total'     => (clone $query)->count(),
            'active'    => (clone $query)->where('account_status', 'active')->count(),
            'admins'    => (clone $query)->where('role', 'admin')->count(),
            'officials' => (clone $query)->where('role', 'official')->count(),
        ];

        $perPage = (int) $request->input('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

        $users = $query->orderBy('full_name')
            ->paginate($perPage)
            ->appends($request->query());

        return view('modules.users', compact('users', 'stats', 'includeResidents'));
    }

    public function store(Request $request) //Add new user
    {
        $request->validate([
            'full_name' => 'required',
            'username'  => 'required|unique:users,username',
            'email'     => 'required|email|unique:users,email',
            'phone_number' => ['nullable', $this->philippineMobileRule()],
            'profile_photo' => self::PHOTO_RULE,
            'password' => [
                'required',
                'string',
                'min:8',
                'same:confirm_password',
                'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/',
            ],
        ], [
            'password.same' => 'Password and confirmation do not match.',
            'password.regex' => 'Password must be at least 8 characters long and include both letters and numbers.',
        ] + self::PHOTO_MESSAGES);

        $created = User::create([
            'full_name'      => $request->full_name,
            'username'       => $request->username,
            'original_username' => $request->username,
            'email'          => $request->email,
            'original_email' => $request->email,
            'phone_number'   => $request->filled('phone_number') ? $this->normalizePhilippinePhone($request->phone_number) : null,
            'barangay'       => $this->canonicalBarangay($request->barangay),
            'role'           => $request->role,
            'account_status' => 'active', // New users are active by default
            'password'       => Hash::make($request->password),
        ]);

        if ($request->hasFile('profile_photo')) {
            $created->setProfilePhoto($request->file('profile_photo'));
        }

        ActivityLog::record(
            'account.created',
            "Created the {$created->role} account of {$created->full_name} (@{$created->username}).",
            subject: $created,
            properties: ['role' => $created->role, 'barangay' => $created->barangay],
        );

        return redirect('/users')->with('success', 'User created successfully.');
    }

    public function update(Request $request, User $user) //Update user details
    {
        $request->validate([
            'full_name' => 'required',
            'email'     => 'required|email|unique:users,email,' . $user->id,
            'username'  => 'required|unique:users,username,' . $user->id,
            'phone_number' => ['nullable', $this->philippineMobileRule()],
            'profile_photo' => self::PHOTO_RULE,
        ], self::PHOTO_MESSAGES);

        $roleLocked = $user->role === 'official' || $user->id === Session::get('user_id');

        $data = [
            'full_name'      => $request->full_name,
            'username'       => $request->username,
            'original_username' => $user->original_username ?: $request->username,
            'email'          => $request->email,
            'original_email' => $user->original_email ?: $request->email,
            // Saved like the app saves them: +639XXXXXXXXX.
            'phone_number'   => $request->filled('phone_number') ? $this->normalizePhilippinePhone($request->phone_number) : null,
            'barangay'       => $this->canonicalBarangay($request->barangay),
            'role'           => $roleLocked ? $user->role : $request->role,
        ];

        if ($request->filled('password')) {
            $request->validate([
                'password' => [
                    'string',
                    'min:8',
                    'same:confirm_password',
                    'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/',
                ],
            ], [
                'password.same' => 'Password and confirmation do not match.',
                'password.regex' => 'Password must be at least 8 characters long and include both letters and numbers.',
            ]);
            $data['password'] = Hash::make($request->password);
        }

        $tracked = ['full_name', 'username', 'email', 'phone_number', 'barangay', 'role'];
        $before = $user->only($tracked);

        $user->update($data);

        $photoChanged = $request->hasFile('profile_photo') || ($request->boolean('remove_photo') && $user->profile_photo_path);
        if ($photoChanged) {
            $user->setProfilePhoto($request->file('profile_photo'));
        }

        $changes = [];
        foreach ($tracked as $field) {
            if ((string) $before[$field] !== (string) $user->{$field}) {
                $changes[$field] = ['from' => $before[$field], 'to' => $user->{$field}];
            }
        }

        if ($changes || isset($data['password']) || $photoChanged) {
            ActivityLog::record(
                'account.updated',
                "Updated the account of {$user->full_name} (@{$user->username}).",
                subject: $user,
                properties: array_filter(['changes' => $changes, 'password_changed' => isset($data['password']), 'photo_changed' => $photoChanged]),
            );
        }

        // Keep the session in sync if the admin edited their own account
        if ($user->id === Session::get('user_id')) {
            Session::put('user_name', $user->full_name);
            Session::put('user_role', $user->role);
        }
        return redirect('/users')->with('success', 'User updated successfully.');
    }

    public function updateStatus(Request $request, User $user) //Update user account status
    {
        $request->validate([
            'account_status' => 'required|in:active,inactive,suspended',
        ]);

        if ($user->id === Session::get('user_id') && $request->account_status !== 'active') {
            return back()->with('error', 'You cannot deactivate your own account while logged in.');
        }

        $oldStatus = $user->account_status;
        $user->update(['account_status' => $request->account_status]);

        if ($user->account_status !== 'active') {
            $user->tokens()->delete();
        }

        if ($oldStatus !== $user->account_status) {
            ActivityLog::record(
                'account.status_changed',
                "Changed the account status of {$user->full_name} (@{$user->username}) from {$oldStatus} to {$user->account_status}.",
                subject: $user,
                properties: ['from' => $oldStatus, 'to' => $user->account_status],
            );
        }

        return redirect('/users')->with('success', 'Account status updated.');
    }

    public function destroy(User $user) //Delete user account
    {
        if ($user->id === Session::get('user_id')) {
            return redirect('/users')->with('error', 'You cannot delete your own account.');
        }

        $user->deleteAccount();

        ActivityLog::record(
            'account.deleted',
            "Deleted the {$user->role} account of {$user->full_name} (@{$user->username}).",
            subject: $user,
            properties: ['role' => $user->role, 'email' => $user->email],
        );
        return redirect('/users')->with('success', 'User deleted.');
    }

    public function apiLogin(Request $request) //Mobile app login endpoint
    {
        $request->validate([
            'login'    => 'required|string|max:255',
            'password' => 'required',
        ]);

        $login = trim($request->login);
        $user = User::where('email', $login)
            ->orWhere('username', $login)
            ->first();

        if (! $user || $user->role === 'admin') {
            $this->logFailedLogin($login, $user, 'admin accounts cannot use the mobile app', 'mobile app');

            return response()->json(['message' => 'Account not found.'], 401);
        }

        if (! Hash::check($request->password, $user->password)) {
            $this->logFailedLogin($login, $user, 'wrong password', 'mobile app');

            return response()->json(['message' => 'Invalid username/email or password.'], 401);
        }

        if ($user->account_status !== 'active') {
            $this->logFailedLogin($login, $user, "account is {$user->account_status}", 'mobile app');

            return response()->json(['message' => $user->account_status === 'pending'
                ? "Your account is waiting for verification by the officials of Barangay {$user->barangay}. We will email you once it is approved."
                : 'Your account is inactive or suspended. Contact admin.'], 403);
        }

        ActivityLog::record('auth.login', 'Signed in to the mobile app.', $user);

        return response()->json([
            'message' => 'Login successful.',
            'token'   => $user->createToken('mobile-app')->plainTextToken,
            'user'    => [
                'id'                => $user->id,
                'full_name'         => $user->full_name,
                'username'          => $user->username,
                'email'             => $user->email,
                'phone_number'      => $user->phone_number,
                'role'              => $user->role,
                'barangay'          => $user->barangay,
                'account_status'    => $user->account_status,
                'profile_photo_url' => $this->profilePhotoUrl($user, $request),
            ],
        ]);
    }

    public function apiLogout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        ActivityLog::record('auth.logout', 'Signed out of the mobile app.', $request->user());

        return response()->json(['message' => 'Signed out.']);
    }

    public function apiSendForgotPasswordOtp(Request $request)
    {
        $request->validate(['login' => 'required|string|max:255']);

        $login = trim($request->login);
        $user = User::where('email', $login)->orWhere('username', $login)->first();

        if (! $user || $user->role === 'admin' || $user->account_status !== 'active') {
            return response()->json(['message' => 'Account not found.'], 404);
        }

        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = now()->addMinutes(5);
        Cache::put("mobile_password_reset:{$user->id}", [
            'otp' => $otp,
            'otp_expires_at' => $expiresAt->toDateTimeString(),
        ], $expiresAt);

        try {
            Mail::to($user->email)->send(new OtpMail($otp, $user->full_name, 'password_reset'));
        } catch (Throwable $e) {
            Log::error('Mobile password reset email failed.', ['user_id' => $user->id, 'error' => $e->getMessage()]);
            Cache::forget("mobile_password_reset:{$user->id}");
            return response()->json(['message' => 'Unable to send the verification code. Please try again.'], 500);
        }

        ActivityLog::record('auth.password_reset_requested', 'Requested a password reset code in the mobile app.', $user);

        return response()->json(['message' => 'Verification code sent.', 'user_id' => $user->id]);
    }

    public function apiResetForgotPassword(Request $request)
    {
        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'otp' => 'required|string|size:6',
            'password' => ['required', 'string', 'min:8', 'confirmed', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/'],
        ], [
            'password.regex' => 'Password must include both letters and numbers.',
        ]);

        $user = User::find($request->user_id);
        $pending = Cache::get("mobile_password_reset:{$user->id}");

        if (! $pending || now()->isAfter($pending['otp_expires_at'])) {
            Cache::forget("mobile_password_reset:{$user->id}");
            return response()->json(['message' => 'Verification code expired. Please request a new one.'], 422);
        }
        if ($user->role === 'admin' || $user->account_status !== 'active' || $pending['otp'] !== $request->otp) {
            return response()->json(['message' => 'Invalid verification code.'], 422);
        }

        $user->update(['password' => Hash::make($request->password)]);
        Cache::forget("mobile_password_reset:{$user->id}");

        // Whoever knew the old password is signed out everywhere.
        $user->tokens()->delete();

        ActivityLog::record('auth.password_reset', 'Reset the password with an emailed code (mobile app).', $user);

        return response()->json(['message' => 'Password reset successfully.']);
    }

    public function apiUpdateProfilePhoto(Request $request) //Mobile app endpoint to update the user's profile photo
    {
        $request->validate([
            'photo'   => 'required|file|mimes:jpeg,jpg,png|max:10240',
        ]);

        $user = $request->user();

        $user->setProfilePhoto($request->file('photo'));

        ActivityLog::record('account.photo_updated', 'Updated their profile photo in the mobile app.', $user, $user);

        return response()->json([
            'message'           => 'Profile photo updated.',
            'profile_photo_url' => $this->profilePhotoUrl($user, $request),
        ]);
    }

    // Web portal: admins and officials change their own picture from the top bar.
    public function updateOwnPhoto(Request $request)
    {
        $request->validate([
            'profile_photo' => 'required_without:remove_photo|' . self::PHOTO_RULE,
        ], ['profile_photo.required_without' => 'Choose a picture first.'] + self::PHOTO_MESSAGES);

        $user = User::findOrFail(Session::get('user_id'));
        $photo = $request->file('profile_photo');
        $user->setProfilePhoto($photo);

        ActivityLog::record(
            'account.photo_updated',
            $photo ? 'Updated their profile photo in the web portal.' : 'Removed their profile photo in the web portal.',
            $user,
            $user,
        );

        return back()->with('success', $photo ? 'Profile picture updated.' : 'Profile picture removed.');
    }

    private function profilePhotoUrl(User $user, Request $request): ?string
    {
        if (! $user->profile_photo_path) {
            return null;
        }

        return rtrim($request->getSchemeAndHttpHost(), '/')
            . '/storage/'
            . ltrim($user->profile_photo_path, '/');
    }

    // Official PSA spelling, whatever variant the form sent ("Marawoy",
    // "Barangay 1 (Poblacion)", ...). Routing compares these names.
    private function canonicalBarangay(?string $barangay): ?string
    {
        return app(\App\Services\BarangayRoutingService::class)->canonicalBarangayName($barangay);
    }

    public function apiRegister(Request $request) //Mobile app endpoint to register a new user (without OTP verification)
    {
        $request->validate([
            'full_name'    => 'required|string|max:255',
            'email'        => 'required|email|unique:users,email',
            'phone_number' => 'required|string',
            'barangay'     => 'required|string',
            'password'     => ['required', 'min:8', 'regex:/[A-Za-z]/', 'regex:/[0-9]/', 'confirmed'],
        ]);

        $user = User::create([
            'full_name'      => $request->full_name,
            'email'          => $request->email,
            'original_email' => $request->email,
            'phone_number'   => $request->phone_number,
            'barangay'       => $this->canonicalBarangay($request->barangay),
            'password'       => Hash::make($request->password),
            'role'           => 'resident',
            // Old endpoint (no email code); still goes through barangay approval when it's on.
            'account_status' => \App\Models\AppSetting::bool(\App\Models\AppSetting::RESIDENT_APPROVAL, true) ? 'pending' : 'active',
        ]);

        ActivityLog::record('account.registered', 'Registered a resident account in the mobile app.', $user, $user, ['barangay' => $user->barangay]);

        return response()->json(['message' => 'Account created.', 'user' => $user], 201);
    }

    // ── OTP-gated registration ────────────────────────────────────────
    // Nothing is written to the `users` table until the OTP is verified.
    // Submitted data + uploaded file paths are held in cache under a
    // random token with a 10-minute TTL. If the user never verifies,
    // the entry just expires and no account is ever created.

    public function apiRegisterInit(Request $request)
    {
        $request->validate([
            'full_name'        => 'required|string|max:255',
            'username'         => 'required|string|unique:users,username',
            'email'            => 'required|email|unique:users,email',
            'phone_number'     => 'required|string',
            'barangay'         => 'required|string',
            'valid_id_type'    => 'required|string|max:100',
            'password'         => ['required', 'min:8', 'regex:/[A-Za-z]/', 'regex:/[0-9]/', 'confirmed'],
            'selfie'           => 'required|file|mimes:jpeg,jpg,png|max:10240',
            'valid_id_front'   => 'required|file|mimes:jpeg,jpg,png|max:10240',
            'valid_id_back'    => 'required|file|mimes:jpeg,jpg,png|max:10240',
        ]);

        $phone = $this->normalizePhilippinePhone($request->phone_number);
        if (! $phone) {
            return response()->json([
                'message' => 'Invalid Philippine phone number format.',
            ], 422);
        }

        if (User::where('phone_number', $phone)->where('account_status', '!=', 'rejected')->exists()) {
            return response()->json([
                'message' => 'Phone number already registered.',
            ], 422);
        }

        $selfiePath  = $request->file('selfie')->store('registrations/selfies', 'public');
        $idFrontPath = $request->file('valid_id_front')->store('registrations/id_fronts', 'public');
        $idBackPath  = $request->file('valid_id_back')->store('registrations/id_backs', 'public');

        $otp             = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAtCarbon = now()->addMinutes(5);

        // Token doubles as the "user_id" the Flutter app already expects
        // (an int), so the mobile app needs no changes.
        do {
            $token = random_int(100000000, 999999999);
        } while (Cache::has("pending_registration:{$token}"));

        $data = [
            'full_name'           => $request->full_name,
            'username'            => $request->username,
            'email'               => $request->email,
            'phone_number'        => $phone,
            'barangay'            => $this->canonicalBarangay($request->barangay),
            'valid_id_type'       => $request->valid_id_type,
            'password'            => bcrypt($request->password),
            'selfie_path'         => $selfiePath,
            'valid_id_front_path' => $idFrontPath,
            'valid_id_back_path'  => $idBackPath,
            'otp'                 => $otp,
            // Stored as a plain string, not a Carbon object — avoids
            // __PHP_Incomplete_Class errors when the cache driver
            // serializes/unserializes the array. now()->isAfter()
            // accepts a plain string directly, so no parsing needed.
            'otp_expires_at'      => $expiresAtCarbon->toDateTimeString(),
        ];

        Cache::put("pending_registration:{$token}", $data, $expiresAtCarbon);

        try {

            Mail::to($data['email'])->send(new OtpMail($otp, $data['full_name'], 'registration'));

        } catch (Throwable $e) {

            Log::error('Registration OTP email failed.', [
                'email' => $data['email'],
                'error' => $e->getMessage(),
            ]);

            Cache::forget("pending_registration:{$token}");

            return response()->json([
                'message' => 'Unable to send the verification email. Please try again later.'
            ], 500);
        }
        return response()->json(['message' => 'OTP sent to your email.', 'user_id' => $token,], 201);
    }

    public function apiVerifyOtp(Request $request) //Mobile app endpoint to verify the OTP and finalize registration
    {
        $request->validate([
            'user_id' => 'required|integer',
            'otp'     => 'required|string|size:6',
        ]);

        $token   = (int) $request->user_id;
        $pending = Cache::get("pending_registration:{$token}");

        if (! $pending) {
            return response()->json(['message' => 'Registration not found or already expired. Please register again.'], 404);
        }

        if ($pending['otp'] !== $request->otp) {
            return response()->json(['message' => 'Invalid OTP.'], 422);
        }

        if (now()->isAfter($pending['otp_expires_at'])) {
            Cache::forget("pending_registration:{$token}");

            return response()->json(['message' => 'OTP has expired. Please register again.'], 422);
        }

        // Re-check uniqueness in case someone else registered the same
        // username/email while this one was sitting unverified.
        if (User::where('username', $pending['username'])->exists()
            || User::where('email', $pending['email'])->exists()) {
            Cache::forget("pending_registration:{$token}");

            return response()->json(['message' => 'Username or email was taken while awaiting verification. Please register again.'], 422);
        }

        // With barangay approval on, the resident waits until an official of
        // their barangay (or an admin) approves them in the Registrations module.
        $needsApproval = \App\Models\AppSetting::bool(\App\Models\AppSetting::RESIDENT_APPROVAL, true);

        $user = DB::transaction(function () use ($pending, $needsApproval) {
            return User::create([
                'full_name'           => $pending['full_name'],
                'username'            => $pending['username'],
                'original_username'   => $pending['username'],
                'email'               => $pending['email'],
                'original_email'      => $pending['email'],
                'phone_number'        => $pending['phone_number'],
                'barangay'            => $pending['barangay'],
                'valid_id_type'       => $pending['valid_id_type'],
                'password'            => $pending['password'], // already hashed
                'role'                => 'resident',
                'account_status'      => $needsApproval ? 'pending' : 'active',
                'selfie_path'         => $pending['selfie_path'],
                'valid_id_front_path' => $pending['valid_id_front_path'],
                'valid_id_back_path'  => $pending['valid_id_back_path'],
                'otp'                 => null,
                'otp_expires_at'      => null,
            ]);
        });

        Cache::forget("pending_registration:{$token}");

        ActivityLog::record(
            'account.registered',
            'Registered a resident account in the mobile app (email verified' . ($needsApproval ? ', waiting for barangay approval).' : ').'),
            $user,
            $user,
            ['barangay' => $user->barangay, 'valid_id_type' => $user->valid_id_type],
        );

        // The email is nice to have; never fail the registration over it.
        try {
            Mail::to($user->email)->send($needsApproval
                ? new \App\Mail\RegistrationStatusMail('received', $user->full_name, (string) $user->barangay)
                : new \App\Mail\WelcomeMail($user->full_name, (string) $user->username, (string) $user->barangay));
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json($needsApproval ? [
            'message' => "Email verified. The officials of Barangay {$user->barangay} will verify your registration. We will email you once it is approved, then you can sign in.",
            'pending' => true,
        ] : [
            'message' => 'Email verified. Your account is ready. You can now log in.',
            'pending' => false,
        ]);
    }

    public function apiResendOtp(Request $request) //Mobile app endpoint to resend the OTP for pending registration
    {
        $request->validate(['user_id' => 'required|integer']);

        $token   = (int) $request->user_id;
        $pending = Cache::get("pending_registration:{$token}");

        if (! $pending) {
            return response()->json(['message' => 'Registration not found or already expired. Please register again.'], 404);
        }

        $otp             = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAtCarbon = now()->addMinutes(5);

        $pending['otp']            = $otp;
        $pending['otp_expires_at'] = $expiresAtCarbon->toDateTimeString();

        Cache::put("pending_registration:{$token}", $pending, $expiresAtCarbon);

        try {

            Mail::to($pending['email'])->send(new OtpMail($otp, $pending['full_name'], 'registration'));

        } catch (Throwable $e) {

            Log::error('Resend OTP email failed.', [
                'email' => $pending['email'],
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Unable to resend the verification email. Please try again later.'
            ], 500);
        }

        return response()->json(['message' => 'OTP resent.']);
    }

    // Any Philippine mobile number the app or the forms send (09..., 639..., +639...).
    private function philippineMobileRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            if ($this->normalizePhilippinePhone((string) $value) === null) {
                $fail('Enter an 11-digit mobile number starting with 09, numbers only.');
            }
        };
    }

    private function normalizePhilippinePhone(string $input): ?string
    {
        $digits = preg_replace('/\D/', '', $input);

        if (strlen($digits) === 12 && str_starts_with($digits, '63')) {
            return '+' . $digits;
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '09')) {
            return '+63' . substr($digits, 1);
        }

        if (strlen($digits) === 10 && str_starts_with($digits, '9')) {
            return '+63' . $digits;
        }
        return null;
    }

    public function apiSendPasswordChangeOtp(Request $request) //Mobile app endpoint to send an OTP for password change
    {
        $user = $request->user();

        $otp             = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAtCarbon = now()->addMinutes(5);

        Cache::put("password_change:{$user->id}", [
            'otp'            => $otp,
            'otp_expires_at' => $expiresAtCarbon->toDateTimeString(),
        ], $expiresAtCarbon);

        Mail::to($user->email)->send(new OtpMail($otp, $user->full_name, 'password_change'));

        return response()->json(['message' => 'Verification code sent.']);
    }

    public function apiVerifyPasswordChangeOtp(Request $request) //Mobile app endpoint to verify the OTP and change the password
    {
        $request->validate([
            'otp'          => 'required|string|size:6',
            'new_password' => [
                'required',
                'string',
                'min:8',
                'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/',
            ],
        ], [
            'new_password.regex' => 'Password must be at least 8 characters and include both letters and numbers.',
        ]);

        $user = $request->user();
        $pending = Cache::get("password_change:{$user->id}");

        if (! $pending) {
            return response()->json(['message' => 'Verification code expired. Please request a new one.'], 422);
        }

        if ($pending['otp'] !== $request->otp) {
            return response()->json(['message' => 'Invalid verification code.'], 422);
        }

        if (now()->isAfter($pending['otp_expires_at'])) {
            Cache::forget("password_change:{$user->id}");

            return response()->json(['message' => 'Verification code expired. Please request a new one.'], 422);
        }

        $user->update(['password' => Hash::make($request->new_password)]);

        Cache::forget("password_change:{$user->id}");

        // Other phones signed in to this account must sign in again with the new password.
        $current = $user->currentAccessToken();
        $user->tokens()->when($current, fn ($tokens) => $tokens->where('id', '!=', $current->id))->delete();

        ActivityLog::record('auth.password_changed', 'Changed their password in the mobile app.', $user);

        return response()->json(['message' => 'Password updated successfully.']);
    }

    // Residents can delete their own account from the mobile app. Two steps,
    // like the password change: send a code to their email, then confirm with
    // that code plus their current password. Officials are managed by the admin.
    public function apiSendDeleteAccountOtp(Request $request)
    {
        $user = $request->user();

        if ($user->role !== 'resident') {
            return response()->json(['message' => 'Only resident accounts can be deleted from the app. Contact the administrator.'], 403);
        }

        $otp             = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAtCarbon = now()->addMinutes(5);

        Cache::put("account_delete:{$user->id}", [
            'otp'            => $otp,
            'otp_expires_at' => $expiresAtCarbon->toDateTimeString(),
        ], $expiresAtCarbon);

        try {
            Mail::to($user->email)->send(new OtpMail($otp, $user->full_name, 'account_deletion'));
        } catch (Throwable $e) {
            Cache::forget("account_delete:{$user->id}");
            Log::error('Account deletion OTP email failed.', ['user_id' => $user->id, 'error' => $e->getMessage()]);

            return response()->json(['message' => 'Unable to send the verification code. Please try again.'], 500);
        }

        return response()->json(['message' => 'Verification code sent.']);
    }

    public function apiDeleteAccount(Request $request)
    {
        $request->validate([
            'otp'      => 'required|string|size:6',
            'password' => 'required|string',
        ]);

        $user = $request->user();

        if ($user->role !== 'resident') {
            return response()->json(['message' => 'Only resident accounts can be deleted from the app. Contact the administrator.'], 403);
        }

        if (! Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Incorrect password.'], 422);
        }

        $pending = Cache::get("account_delete:{$user->id}");

        if (! $pending || now()->isAfter($pending['otp_expires_at'])) {
            Cache::forget("account_delete:{$user->id}");

            return response()->json(['message' => 'Verification code expired. Please request a new one.'], 422);
        }

        if ($pending['otp'] !== $request->otp) {
            return response()->json(['message' => 'Invalid verification code.'], 422);
        }

        Cache::forget("account_delete:{$user->id}");

        // Logged first so the entry links to the account; the copied name survives the delete.
        ActivityLog::record('account.deleted', 'Deleted their own resident account in the mobile app.', $user, $user, ['email' => $user->email]);

        $user->deleteAccount();

        return response()->json(['message' => 'Your account has been deleted.']);
    }
}
