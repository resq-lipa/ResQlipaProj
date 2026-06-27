<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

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
}