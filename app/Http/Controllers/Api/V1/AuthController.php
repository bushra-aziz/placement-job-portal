<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Resources\V1\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Token abilities are scoped to the persona, so a leaked candidate token
     * can never call employer endpoints (and vice versa).
     *
     * @var array<string, list<string>>
     */
    public const ABILITIES = [
        'candidate' => ['profile:read', 'profile:write', 'applications:read', 'applications:write'],
        'employer' => ['opportunities:write', 'applications:read'],
        'admin' => ['*'],
    ];

    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = User::query()->where('email', $data['email'])->first();

        if ($user === null || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Invalid credentials.'], Response::HTTP_UNAUTHORIZED);
        }

        if ($user->suspended_at !== null) {
            return response()->json(['message' => 'Your account is suspended.'], Response::HTTP_FORBIDDEN);
        }

        $abilities = self::ABILITIES[$user->role->value] ?? [];
        $expiresAt = now()->addMinutes((int) config('sanctum.expiration'));
        $token = $user->createToken($data['device_name'], $abilities, $expiresAt);

        return response()->json([
            'data' => [
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $expiresAt->toIso8601String(),
                'abilities' => $abilities,
                'user' => new UserResource($user),
            ],
        ]);
    }

    public function logout(Request $request): Response
    {
        // Revoke only the token used for this request; other devices stay signed in.
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /**
     * @return list<string>
     */
    public static function abilitiesFor(UserRole $role): array
    {
        return self::ABILITIES[$role->value];
    }
}
