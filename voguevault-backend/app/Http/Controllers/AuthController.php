<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role' => 'required|in:admin,vendor,logistics,customer',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'phone' => $request->phone,
            'address' => $request->address,
        ]);

        // Create the role-specific profile
        if ($user->role === 'vendor') {
            \App\Models\Vendor::create([
                'user_id' => $user->id,
                'store_name' => $user->name . "'s Boutique",
            ]);
        } elseif ($user->role === 'customer') {
            \App\Models\Customer::create([
                'user_id' => $user->id,
                'loyalty_points' => 0,
            ]);
        } elseif ($user->role === 'logistics') {
            \App\Models\Logistics::create([
                'user_id' => $user->id,
                'fleet_size' => 1,
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        if ($user->role === 'vendor') {
            $user->load('vendor');
        } elseif ($user->role === 'customer') {
            $user->load('customer');
        } elseif ($user->role === 'logistics') {
            $user->load('logistics');
        }

        return response()->json([
            'user' => $user,
            'token' => $token,
        ]);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Invalid email or password'], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        if ($user->role === 'vendor') {
            $user->load('vendor');
        } elseif ($user->role === 'customer') {
            $user->load('customer');
        } elseif ($user->role === 'logistics') {
            $user->load('logistics');
        } elseif ($user->role === 'customer') {
            $user->load('customer');
        } elseif ($user->role === 'logistics') {
            $user->load('logistics');
        }

        return response()->json([
            'user' => $user,
            'token' => $token,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out successfully']);
    }

    public function me(Request $request)
    {
        $user = $request->user();
        if ($user->role === 'vendor') {
            $user->load('vendor');
        } elseif ($user->role === 'customer') {
            $user->load('customer');
        } elseif ($user->role === 'logistics') {
            $user->load('logistics');
        }
        return response()->json($user);
    }
}
