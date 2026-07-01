<?php

namespace App\Http\Controllers;

use App\Mail\AccountApprovedMail;
use App\Mail\AccountRejectedMail;
use App\Mail\OtpMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;

class UserController extends Controller
{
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

        $user = User::where('email', $request->username)
            ->orWhere('username', $request->username)
            ->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return back()->withErrors(['login' => 'Invalid username/email or password.']);
        }

        if ($user->account_status !== 'active') {
            return back()->withErrors(['login' => 'Your account is inactive. Contact admin.']);
        }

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

    public function forgotPasswordPage()
    {
        return view('auth.forgot-password');
    }

    public function sendResetOtp(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! in_array($user->role, ['admin', 'official'], true) || $user->account_status !== 'active') {
            return back()->withErrors([
                'email' => 'We could not find an active admin or official account with that email address.',
            ]);
        }

        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user->update([
            'otp' => $otp,
            'otp_expires_at' => now()->addMinutes(10),
        ]);

        Mail::to($user->email)->send(new OtpMail($otp, $user->full_name));

        Session::put('password_reset_user_id', $user->id);

        return redirect('/forgot-password/verify');
    }

    public function forgotPasswordVerifyPage()
    {
        if (! Session::has('password_reset_user_id')) {
            return redirect('/forgot-password');
        }

        return view('auth.forgot-password-verify');
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'otp' => ['required', 'string', 'size:6'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $userId = Session::get('password_reset_user_id');
        $user = $userId ? User::find($userId) : null;

        if (! $user || ! in_array($user->role, ['admin', 'official'], true)) {
            Session::forget('password_reset_user_id');

            return redirect('/forgot-password')->withErrors([
                'otp' => 'Your reset session has expired. Please request a new code.',
            ]);
        }

        if ($user->otp !== $request->otp) {
            return back()->withErrors([
                'otp' => 'The OTP you entered is invalid.',
            ]);
        }

        if ($user->otp_expires_at && now()->isAfter($user->otp_expires_at)) {
            $user->update([
                'otp' => null,
                'otp_expires_at' => null,
            ]);
            Session::forget('password_reset_user_id');

            return redirect('/forgot-password')->withErrors([
                'otp' => 'The OTP has expired. Please request a new one.',
            ]);
        }

        $user->update([
            'password' => Hash::make($request->password),
            'otp' => null,
            'otp_expires_at' => null,
        ]);

        Session::forget('password_reset_user_id');

        return redirect('/login')->with('success', 'Your password has been reset successfully. Please sign in.');
    }

    public function index(Request $request)
    {
        $query = User::query();

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('full_name', 'ILIKE', '%' . $request->search . '%')
                  ->orWhere('username', 'ILIKE', '%' . $request->search . '%')
                  ->orWhere('email', 'ILIKE', '%' . $request->search . '%')
                  ->orWhere('original_username', 'ILIKE', '%' . $request->search . '%')
                  ->orWhere('original_email', 'ILIKE', '%' . $request->search . '%');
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
            'original_username' => $request->username,
            'email'          => $request->email,
            'original_email' => $request->email,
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
            'original_username' => $user->original_username ?: $request->username,
            'email'          => $request->email,
            'original_email' => $user->original_email ?: $request->email,
            'phone_number'   => $request->phone_number,
            'barangay'       => $request->barangay,
            'role'           => $request->role,
            'account_status' => $request->account_status,
        ];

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
            'original_email' => $request->email,
            'phone_number'   => $request->phone_number,
            'barangay'       => $request->barangay,
            'password'       => Hash::make($request->password),
            'role'           => 'resident',
            'account_status' => 'active',
        ]);

        return response()->json(['message' => 'Account created.', 'user' => $user], 201);
    }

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

        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = now()->addMinutes(10);

        $user = User::create([
            'full_name'           => $request->full_name,
            'username'            => $request->username,
            'original_username'   => $request->username,
            'email'               => $request->email,
            'original_email'      => $request->email,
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

        Mail::to($user->email)->send(new OtpMail($otp, $user->full_name));

        return response()->json([
            'message' => 'OTP sent to your email.',
            'user_id' => $user->id,
        ], 201);
    }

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

        $user->update(['otp' => null, 'otp_expires_at' => null]);

        return response()->json([
            'message' => 'Email verified. Your account is pending admin approval.',
        ]);
    }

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

    public function approveUser(User $user)
    {
        $user->update(['account_status' => 'active']);
        Mail::to($user->email)->send(new AccountApprovedMail($user->full_name));

        return redirect('/users')->with('success', 'User approved and notified by email.');
    }

    public function approveResident(User $user)
    {
        if ($user->account_status !== 'pending') {
            return redirect('/verification')->with('success', 'Resident is no longer pending verification.');
        }

        $user->update([
            'account_status' => 'active',
            'original_username' => $user->original_username ?: $user->username,
            'original_email' => $user->original_email ?: $user->email,
        ]);

        Mail::to($user->email)->send(new AccountApprovedMail($user->full_name));

        return redirect('/verification')->with('success', 'Resident approved and notified by email.');
    }

    public function rejectResident(User $user)
    {
        if ($user->account_status !== 'pending') {
            return redirect('/verification')->with('success', 'Resident is no longer pending verification.');
        }

        $originalUsername = $user->original_username ?: $user->username;
        $originalEmail = $user->original_email ?: $user->email;

        DB::transaction(function () use ($user, $originalUsername, $originalEmail) {
            User::where('id', '!=', $user->id)
                ->where('role', 'resident')
                ->where('account_status', 'rejected')
                ->where('original_username', $originalUsername)
                ->where('original_email', $originalEmail)
                ->orderBy('created_at')
                ->first()
                ?->delete();

            $user->update([
                'account_status' => 'rejected',
                'original_username' => $originalUsername,
                'original_email' => $originalEmail,
                'username' => 'rejected_' . $user->id . '_' . substr($originalUsername, 0, 220),
                'email' => 'rejected.' . $user->id . '.' . now()->format('YmdHis') . '@resq-lipa.local',
                'otp' => null,
                'otp_expires_at' => null,
            ]);
        });

        Mail::to($originalEmail)->send(new AccountRejectedMail($user->full_name));

        return redirect('/verification')->with('success', 'Resident rejected and notified by email.');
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
}
