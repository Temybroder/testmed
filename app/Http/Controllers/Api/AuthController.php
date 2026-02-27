<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'phone' => $request->phone,
        ]);

        $user->assignRole('customer');

        $token = auth('api')->login($user);

        return $this->success([
            'user' => new UserResource($user),
            'token' => $this->tokenPayload($token),
        ], 'Account created successfully.', 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->only('email', 'password');

        $token = auth('api')->attempt($credentials);

        if (!$token) {
            return $this->error('Invalid email or password.', 401);
        }

        $user = auth('api')->user();

        return $this->success([
            'user' => new UserResource($user),
            'token' => $this->tokenPayload($token),
        ], 'Logged in successfully.');
    }

    public function me(): JsonResponse
    {
        $user = auth('api')->user();
        $user->load('roles');

        return $this->success(new UserResource($user));
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = auth('api')->user();
        $data = $request->validated();

        if ($request->hasFile('avatar')) {
            $path = $request->file('avatar')->store('avatars', 'public');
            $data['avatar'] = $path;
        }

        $user->update($data);

        return $this->success(new UserResource($user->fresh()), 'Profile updated.');
    }

    public function refresh(): JsonResponse
    {
        $token = auth('api')->refresh();

        return $this->success([
            'token' => $this->tokenPayload($token),
        ], 'Token refreshed.');
    }

    public function logout(): JsonResponse
    {
        auth('api')->logout();

        return $this->success(null, 'Logged out successfully.');
    }

    public function changePassword(): JsonResponse
    {
        $request = request();
        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = auth('api')->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return $this->error('Current password is incorrect.', 422);
        }

        $user->update(['password' => Hash::make($request->password)]);

        return $this->success(null, 'Password changed successfully.');
    }

    private function tokenPayload(string $token): array
    {
        return [
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
        ];
    }
}
