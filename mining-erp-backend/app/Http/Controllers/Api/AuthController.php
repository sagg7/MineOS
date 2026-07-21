<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Shared\Application\OperationalEventRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Lang;

final class AuthController extends Controller
{
    public function __construct(
        private readonly OperationalEventRecorder $eventRecorder,
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        /** @var User|null $user */
        $user = User::query()->where('email', $request->string('email')->toString())->first();

        if (! $user || ! Hash::check($request->string('password')->toString(), $user->password)) {
            return response()->json([
                'message' => Lang::get('api.auth.invalid_credentials'),
            ], 422);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => Lang::get('api.auth.inactive_user'),
            ], 403);
        }

        $token = $user->createToken('mobile')->plainTextToken;

        $context = [
            'user_id' => $user->id,
            'email' => $user->email,
            'ip' => $request->ip(),
        ];
        logger()->info('auth.login_succeeded', $context);
        $this->eventRecorder->record('auth.login_succeeded', $context);

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->userPayload($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'user' => $this->userPayload($user),
        ]);
    }

    public function updatePreferences(Request $request): JsonResponse
    {
        $preferences = $request->validate([
            'preferred_locale' => ['sometimes', 'string', 'in:es,en'],
            'preferred_theme' => ['sometimes', 'string', 'in:light,dark,system'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $user->fill($preferences)->save();

        return response()->json([
            'user' => $this->userPayload($user->fresh()),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $request->user()?->currentAccessToken()?->delete();

        $context = [
            'user_id' => $user->id,
            'email' => $user->email,
            'ip' => $request->ip(),
        ];
        logger()->info('auth.logout_succeeded', $context);
        $this->eventRecorder->record('auth.logout_succeeded', $context);

        return response()->json(status: 204);
    }

    /**
     * @return array<string, mixed>
     */
    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'preferred_locale' => $user->preferredLocale(),
            'preferred_theme' => $user->preferredTheme(),
            'roles' => $user->roles->pluck('name')->values()->all(),
            'permissions' => $user->permissionNames(),
        ];
    }
}