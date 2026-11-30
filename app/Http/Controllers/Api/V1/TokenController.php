<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreTokenRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * @group Tokens
 */
class TokenController extends Controller
{
    /**
     * Get a token
     *
     * Exchange an email and password for a bearer token that lasts 30 days.
     * Five attempts a minute for each account.
     *
     * @unauthenticated
     *
     * @response 201 {"data": {"token": "1|Yh3fQ0exampletoken", "token_type": "Bearer", "expires_at": "2026-12-30T09:00:00.000000Z"}}
     * @response 403 scenario="Two-factor account" {"message": "Accounts with two-factor authentication cannot get an API token."}
     * @response 422 scenario="Wrong password" {"message": "These credentials do not match our records.", "errors": {"email": ["These credentials do not match our records."]}}
     */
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
