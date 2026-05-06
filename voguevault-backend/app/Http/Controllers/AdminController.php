<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Vendor;
use App\Models\Customer;
use App\Models\Logistics;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    // ─── List all users ───────────────────────────────────────────────────────
    public function listUsers(Request $request)
    {
        $query = User::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        $users = $query->orderBy('created_at', 'desc')->paginate(15);

        return response()->json($users);
    }

    // ─── Show a single user ───────────────────────────────────────────────────
    public function showUser($id)
    {
        $user = User::findOrFail($id);
        return response()->json($user);
    }

    // ─── Create a new user (admin-initiated) ──────────────────────────────────
    public function createUser(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role'     => 'required|in:admin,vendor,logistics,customer',
            'phone'    => 'nullable|string|max:30',
            'address'  => 'nullable|string|max:500',
        ]);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'role'     => $request->role,
            'phone'    => $request->phone,
            'address'  => $request->address,
            'status'   => 'active',
        ]);

        // Create role-specific profile records
        if ($user->role === 'vendor') {
            Vendor::create([
                'user_id'    => $user->id,
                'store_name' => $request->store_name ?? $user->name . "'s Boutique",
                'status'     => 'approved',
            ]);
            $user->load('vendor');
        } elseif ($user->role === 'customer') {
            Customer::create([
                'user_id'       => $user->id,
                'loyalty_points' => 0,
            ]);
        } elseif ($user->role === 'logistics') {
            Logistics::create([
                'user_id'    => $user->id,
                'fleet_size' => 1,
            ]);
        }

        return response()->json([
            'message' => 'User created successfully.',
            'user'    => $user,
        ], 201);
    }

    // ─── Update a user ────────────────────────────────────────────────────────
    public function updateUser(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name'    => 'sometimes|string|max:255',
            'email'   => ['sometimes', 'email', 'max:255', Rule::unique('users')->ignore($id)],
            'role'    => 'sometimes|in:admin,vendor,logistics,customer',
            'phone'   => 'nullable|string|max:30',
            'address' => 'nullable|string|max:500',
            'status'  => 'sometimes|in:active,suspended',
            'password'=> 'nullable|string|min:8',
        ]);

        $data = $request->except('password');

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return response()->json([
            'message' => 'User updated successfully.',
            'user'    => $user->fresh(),
        ]);
    }

    // ─── Toggle user status (active ↔ suspended) ─────────────────────────────
    public function toggleStatus($id)
    {
        $user = User::findOrFail($id);

        // Prevent admin from suspending themselves
        if ($user->id === request()->user()->id) {
            return response()->json(['message' => 'You cannot suspend your own account.'], 422);
        }

        $user->status = $user->status === 'active' ? 'suspended' : 'active';
        $user->save();

        return response()->json([
            'message' => "User has been {$user->status}.",
            'user'    => $user,
        ]);
    }

    // ─── Delete a user ────────────────────────────────────────────────────────
    public function deleteUser($id)
    {
        $user = User::findOrFail($id);

        if ($user->id === request()->user()->id) {
            return response()->json(['message' => 'You cannot delete your own account.'], 422);
        }

        $user->delete();

        return response()->json(['message' => 'User deleted successfully.']);
    }
}
