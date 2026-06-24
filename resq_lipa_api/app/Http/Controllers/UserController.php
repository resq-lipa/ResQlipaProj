<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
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

        $users = $query
            ->orderBy('full_name')
            ->get();

        return view('modules.users', compact('users'));
    }

    public function store(Request $request)
    {
        User::create([
            'full_name' => $request->full_name,
            'username' => $request->username,
            'email' => $request->email,
            'phone_number' => $request->phone_number,
            'barangay' => $request->barangay,
            'role' => $request->role,
            'account_status' => $request->account_status,
            'password' => Hash::make($request->password),
        ]);

        return redirect('/users');
    }

    public function update(Request $request, User $user)
    {
        $user->update([
            'full_name' => $request->full_name,
            'username' => $request->username,
            'email' => $request->email,
            'phone_number' => $request->phone_number,
            'barangay' => $request->barangay,
            'role' => $request->role,
            'account_status' => $request->account_status,
        ]);

        return redirect('/users');
    }

    public function destroy(User $user)
    {
        $user->delete();

        return redirect('/users');
    }
}