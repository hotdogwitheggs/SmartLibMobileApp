<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MobileLoginRequest;
use App\Http\Requests\MobileRegisterRequest;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MobileAuthController extends Controller
{
    public function login(MobileLoginRequest $request)
    {
        $user = User::where('email', $request->validated('email'))
            ->where('status', 'active')
            ->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            throw ValidationException::withMessages(['email' => ['The provided credentials are invalid.']]);
        }

        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        $request->setUserResolver(fn () => $user);
        Audit::record($request, 'auth.mobile.login', $user);

        return $this->tokenResponse($user);
    }

    public function register(MobileRegisterRequest $request)
    {
        $data = $request->validated();
        $user = User::create([
            ...$data,
            'role' => 'member',
            'status' => 'active',
            'membership_code' => 'M-'.Str::upper(Str::random(8)),
        ]);

        $request->setUserResolver(fn () => $user);
        Audit::record($request, 'member.registered', $user);

        return $this->tokenResponse($user, 201);
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        Audit::record($request, 'auth.mobile.logout', $user);
        $user?->currentAccessToken()?->delete();

        return response()->noContent();
    }

    private function tokenResponse(User $user, int $status = 200)
    {
        $token = $user->createToken('library-mobile-app', ['*'], now()->addDays(30));

        return response()->json([
            'user' => $user,
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
        ], $status);
    }
}
