<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AdminAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $requestId = (string) Str::uuid();

        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'البيانات المدخلة غير صحيحة.',
                    'details' => $validator->errors(),
                    'request_id' => $requestId,
                ],
            ], 422);
        }

        $credentials = $validator->validated();
        $user = User::where('email', $credentials['email'])->first();

        $isAdmin = $user !== null
            && in_array($user->role, ['super_admin', 'content_manager'], true);

        if (! $isAdmin || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'error' => [
                    'code' => 'INVALID_CREDENTIALS',
                    'message' => 'بيانات الدخول غير صحيحة أو لا يملك الحساب صلاحية الدخول للإدارة.',
                    'details' => [],
                    'request_id' => $requestId,
                ],
            ], 401);
        }

        $token = $user->createToken(
            'admin-web',
            ['admin'],
            now()->addHours(8)
        );

        return response()->json([
            'data' => [
                'access_token' => $token->plainTextToken,
                'token_type' => 'Bearer',
                'expires_in' => 28800,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                ],
            ],
            'meta' => [
                'request_id' => $requestId,
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
            'meta' => [
                'request_id' => (string) Str::uuid(),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'data' => [
                'message' => 'تم تسجيل الخروج بنجاح.',
            ],
            'meta' => [
                'request_id' => (string) Str::uuid(),
            ],
        ]);
    }
}
