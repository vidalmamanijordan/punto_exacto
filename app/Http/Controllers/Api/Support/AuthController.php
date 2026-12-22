<?php

namespace App\Http\Controllers\Api\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\Support\GoogleLoginRequest;
use App\Services\Support\Auth\GoogleAuthException;
use App\Services\Support\Auth\MemberAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(protected MemberAuthService $auth) {}

    public function google(GoogleLoginRequest $request): JsonResponse
    {
        try {
            $result = $this->auth->loginWithGoogle(
                $request->validated('id_token'),
                $request->validated('device_name')
            );
        } catch (GoogleAuthException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getCode() === 403 ? 403 : 401);
        }

        $member = $result['member'];

        return response()->json([
            'success' => true,
            'message' => 'Sesión iniciada.',
            'data'    => [
                'token'      => $result['token'],
                'token_type' => 'Bearer',
                'member'     => [
                    'id'         => $member->id,
                    'name'       => $member->name,
                    'email'      => $member->email,
                    'avatar_url' => $member->avatar_url,
                ],
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Sesión cerrada.',
        ]);
    }
}
