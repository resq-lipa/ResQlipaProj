<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use App\Mail\OtpMail;
use App\Mail\AccountApprovedMail;
use Illuminate\Support\Facades\Mail;

class UserController extends Controller
{
    // ─── Web Login Page ───────────────────────────────────────────────────────
    public function loginPage()
    {
        return view('auth.login');
    }

    public function webLogin(Request $request)
    {
        $request->validate([
            'username' => 'required',
            'password' => 'required',
        ]);

        // Allow login by username or email
        $user = User::where('email', $request->username)
            ->orWhere('username', $request->username)
            ->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return back()->withErrors(['login' => 'Invalid username/email or password.']);
        }

        if ($user->account_status !== 'active') {
            return back()->withErrors(['login' => 'Your account is inactive. Contact admin.']);
        }

        // Only allow admin and official to access the web dashboard
        if (! in_array($user->role, ['admin', 'official'])) {
            return back()->withErrors(['login' => 'You do not have access to this portal.']);
        }

        Session::put('user_id', $user->id);
        Session::put('user_name', $user->full_name);
        Session::put('user_role', $user->role);

        return redirect('/dashboard');
    }

    public function webLogout()
    {
        Session::flush();
        return redirect('/login');
    }

    // ─── Users CRUD ───────────────────────────────────────────────────────────
    public function index(Request $request)
    {
        $query = User::query();

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('full_name', 'ILIKE', '%' . $request->search . '%')
                  ->orWhere('username', 'ILIKE', '%' . $request->search . '%')
                  ->orWhere('email', 'ILIKE', '%' . $request->search . '%');
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('status')) {
            $query->where('account_status', $request->status);
        }

        $users = $query->orderBy('full_name')->get();

        return view('modules.users', compact('users'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'full_name' => 'required',
            'username'  => 'required|unique:users,username',
            'email'     => 'required|email|unique:users,email',
            'password'  => 'required|min:8',
        ]);

        User::create([
            'full_name'      => $request->full_name,
            'username'       => $request->username,
            'email'          => $request->email,
            'phone_number'   => $request->phone_number,
            'barangay'       => $request->barangay,
            'role'           => $request->role,
            'account_status' => $request->account_status,
            'password'       => Hash::make($request->password),
        ]);

        return redirect('/users')->with('success', 'User created successfully.');
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'full_name' => 'required',
            'email'     => 'required|email|unique:users,email,' . $user->id,
            'username'  => 'required|unique:users,username,' . $user->id,
        ]);

        $data = [
            'full_name'      => $request->full_name,
            'username'       => $request->username,
            'email'          => $request->email,
            'phone_number'   => $request->phone_number,
            'barangay'       => $request->barangay,
            'role'           => $request->role,
            'account_status' => $request->account_status,
        ];

        // Only update password if a new one was provided
        if ($request->filled('password')) {
            $request->validate([
                'password' => 'min:8|same:confirm_password',
            ]);
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return redirect('/users')->with('success', 'User updated successfully.');
    }

    public function destroy(User $user)
    {
        $user->delete();
        return redirect('/users')->with('success', 'User deleted.');
    }

    // ─── Mobile API ───────────────────────────────────────────────────────────
    public function apiLogin(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Invalid email or password.'], 401);
        }

        if ($user->account_status !== 'active') {
            return response()->json(['message' => 'Your account is inactive. Contact admin.'], 403);
        }

        return response()->json([
            'message' => 'Login successful.',
            'user'    => [
                'id'        => $user->id,
                'full_name' => $user->full_name,
                'email'     => $user->email,
                'phone_number' => $user->phone_number,
                'role'      => $user->role,
                'barangay'  => $user->barangay,
            ],
        ]);
    }

    public function apiRegister(Request $request)
    {
        $request->validate([
            'full_name'    => 'required|string|max:255',
            'email'        => 'required|email|unique:users,email',
            'phone_number' => 'required|string',
            'barangay'     => 'required|string',
            'password'     => 'required|min:8|confirmed',
        ]);

        $user = User::create([
            'full_name'      => $request->full_name,
            'email'          => $request->email,
            'phone_number'   => $request->phone_number,
            'barangay'       => $request->barangay,
            'password'       => Hash::make($request->password),
            'role'           => 'resident',
            'account_status' => 'active',
        ]);

        return response()->json(['message' => 'Account created.', 'user' => $user], 201);
    }

    // ── Step 1: Validate + upload files + send OTP ────────────────────────────
public function apiRegisterInit(Request $request)
{
    $request->validate([
        'full_name'        => 'required|string|max:255',
        'username'         => 'required|string|unique:users,username',
        'email'            => 'required|email|unique:users,email',
        'phone_number'     => 'required|string',
        'barangay'         => 'required|string',
        'password'         => 'required|min:8|confirmed',
        'selfie'           => 'required|file|mimes:jpeg,jpg,png|max:10240',
        'valid_id_front'   => 'required|file|mimes:jpeg,jpg,png|max:10240',
        'valid_id_back'    => 'required|file|mimes:jpeg,jpg,png|max:10240',
    ]);

    // Normalize Philippine phone number
    $phone = $this->normalizePhilippinePhone($request->phone_number);
    if (!$phone) {
        return response()->json([
            'message' => 'Invalid Philippine phone number format.',
        ], 422);
    }

    // Check phone uniqueness after normalization
    if (User::where('phone_number', $phone)->exists()) {
        return response()->json([
            'message' => 'Phone number already registered.',
        ], 422);
    }

    // Store files
    $selfiePath  = $request->file('selfie')->store('registrations/selfies', 'public');
    $idFrontPath = $request->file('valid_id_front')->store('registrations/id_fronts', 'public');
    $idBackPath  = $request->file('valid_id_back')->store('registrations/id_backs', 'public');

    // Generate OTP
    $otp       = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $expiresAt = now()->addMinutes(10);

    // Create user with pending status
    $user = User::create([
        'full_name'           => $request->full_name,
        'username'            => $request->username,
        'email'               => $request->email,
        'phone_number'        => $phone,
        'barangay'            => $request->barangay,
        'password'            => bcrypt($request->password),
        'role'                => 'resident',
        'account_status'      => 'pending',
        'selfie_path'         => $selfiePath,
        'valid_id_front_path' => $idFrontPath,
        'valid_id_back_path'  => $idBackPath,
        'otp'                 => $otp,
        'otp_expires_at'      => $expiresAt,
    ]);

    // Send OTP email
    Mail::to($user->email)->send(new OtpMail($otp, $user->full_name));

    return response()->json([
        'message' => 'OTP sent to your email.',
        'user_id' => $user->id,
    ], 201);
}

// ── Step 2: Verify OTP ────────────────────────────────────────────────────
public function apiVerifyOtp(Request $request)
{
    $request->validate([
        'user_id' => 'required|exists:users,id',
        'otp'     => 'required|string|size:6',
    ]);

    $user = User::find($request->user_id);

    if ($user->otp !== $request->otp) {
        return response()->json(['message' => 'Invalid OTP.'], 422);
    }

    if (now()->isAfter($user->otp_expires_at)) {
        return response()->json(['message' => 'OTP has expired. Please register again.'], 422);
    }

    // Clear OTP
    $user->update(['otp' => null, 'otp_expires_at' => null]);

    return response()->json([
        'message' => 'Email verified. Your account is pending admin approval.',
    ]);
}

// ── Resend OTP ────────────────────────────────────────────────────────────
public function apiResendOtp(Request $request)
{
    $request->validate(['user_id' => 'required|exists:users,id']);

    $user = User::find($request->user_id);
    $otp  = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

    $user->update([
        'otp'            => $otp,
        'otp_expires_at' => now()->addMinutes(10),
    ]);

    Mail::to($user->email)->send(new OtpMail($otp, $user->full_name));

    return response()->json(['message' => 'OTP resent.']);
}

// ── Admin approves user (call this from web dashboard) ───────────────────
public function approveUser(User $user)
{
    $user->update(['account_status' => 'active']);
    Mail::to($user->email)->send(new AccountApprovedMail($user->full_name));
    return redirect('/users')->with('success', 'User approved and notified by email.');
}

// ── Phone normalizer ──────────────────────────────────────────────────────
private function normalizePhilippinePhone(string $input): ?string
{
    $digits = preg_replace('/\D/', '', $input);

    // +639XXXXXXXXX → 13 digits starting with 639
    if (strlen($digits) === 12 && str_starts_with($digits, '63')) {
        return '+' . $digits;
    }
    // 09XXXXXXXXX → 11 digits
    if (strlen($digits) === 11 && str_starts_with($digits, '09')) {
        return '+63' . substr($digits, 1);
    }
    // 9XXXXXXXXX → 10 digits starting with 9
    if (strlen($digits) === 10 && str_starts_with($digits, '9')) {
        return '+63' . $digits;
    }

    return null;
}
}