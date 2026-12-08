<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApiLoginRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(ApiLoginRequest $request)
    {
        $data = $request->validated();
        $user = User::with('role')->where('username', $data['username'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Username atau password salah.'], 401);
        }
        $plain = Str::random(60);
        $user->update(['api_token' => hash('sha256', $plain)]);
        return response()->json(['token' => $plain, 'token_type' => 'Bearer', 'role' => $user->role->nama_role]);
    }

    public function logout(Request $request)
    {
        $request->user()->update(['api_token' => null]);
        return response()->json(['message' => 'Logout berhasil.']);
    }
}
