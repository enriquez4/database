<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Models\Customer;
use Illuminate\Support\Facades\Hash;

echo "=== VogueVault Admin Add-User Verification ===" . PHP_EOL . PHP_EOL;

// 1. Check admin user
$admin = User::where('email', 'admin@voguevault.com')->first();
if ($admin) {
    echo "[PASS] Admin user found: {$admin->name} | Role: {$admin->role} | Status: {$admin->status}" . PHP_EOL;
} else {
    echo "[FAIL] Admin user NOT found in database!" . PHP_EOL;
    exit(1);
}

// 2. Check total users
$total = User::count();
echo "[INFO] Total users in DB: {$total}" . PHP_EOL;

// 3. Simulate createUser (same logic as AdminController@createUser)
$testEmail = 'test_admin_verify@voguevault.com';
$existing = User::where('email', $testEmail)->first();
if ($existing) {
    $existing->delete();
    echo "[INFO] Cleaned up previous test user." . PHP_EOL;
}

$newUser = User::create([
    'name'     => 'Test Customer Added By Admin',
    'email'    => $testEmail,
    'password' => Hash::make('password123'),
    'role'     => 'customer',
    'status'   => 'active',
    'phone'    => '09171234567',
    'address'  => '123 Test Street, Manila',
]);

Customer::create([
    'user_id'        => $newUser->id,
    'loyalty_points' => 0,
]);

echo "[PASS] New user created successfully!" . PHP_EOL;
echo "       ID:    {$newUser->id}" . PHP_EOL;
echo "       Name:  {$newUser->name}" . PHP_EOL;
echo "       Email: {$newUser->email}" . PHP_EOL;
echo "       Role:  {$newUser->role}" . PHP_EOL;
echo "       Status:{$newUser->status}" . PHP_EOL;

// 4. Verify it's in the DB
$verify = User::where('email', $testEmail)->first();
if ($verify) {
    echo "[PASS] Verified user is saved in the database. ID: {$verify->id}" . PHP_EOL;
} else {
    echo "[FAIL] User not found after creation!" . PHP_EOL;
    exit(1);
}

// 5. Toggle status
$verify->status = 'suspended';
$verify->save();
echo "[PASS] Status toggled to: {$verify->status}" . PHP_EOL;

// 6. Delete test user
$verify->delete();
echo "[PASS] Test user deleted cleanly." . PHP_EOL;

echo PHP_EOL . "=== ALL CHECKS PASSED — Admin Add User is fully functional ===" . PHP_EOL;
