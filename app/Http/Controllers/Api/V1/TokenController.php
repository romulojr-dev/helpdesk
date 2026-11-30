<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreTokenRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class TokenController extends Controller
{
    public function store(StoreTokenRequest $request): JsonResponse
    {
        $password = $request->string('password')->value();
        $user = User::query()->where('email', $request->string('email')->value())->first();

        if ($user === null) {
            // Spend the same time as checking a real password, so timing does not reveal accounts.
            Hash::make($password);
        }

        if ($user === null || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        // Only someone who knows the password learns anything about the account.
        abort_unless($user->is_active, 403, __('Your account is inactive.'));
        abort_unless($user->hasVerifiedEmail(), 403, __('Verify your email address first.'));
        // A password alone must not get around the second factor.
        abort_if($user->hasEnabledTwoFactorAuthentication(), 403, __('Accounts with two-factor authentication cannot get an API token.'));

        $expiresAt = now()->addMinutes(config()->integer('sanctum.expiration'));
        $token = $user->createToken($request->string('device_name')->value(), expiresAt: $expiresAt);

        return response()->json(['data' => [
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt,
        ]], 201);
    }
}
