<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Services\Auth\AuthService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    public function login(LoginRequest $request): UserResource
    {
        abort_unless(
            $request->hasSession(),
            400,
            'La sesión no está disponible. Acceda desde la aplicación web autorizada.',
        );

        $user = $this->auth->login(
            (string) $request->input('email'),
            (string) $request->input('password'),
            $request,
        );

        return new UserResource($user);
    }

    public function logout(Request $request): Response
    {
        $this->auth->logout($request->user(), $request);

        return response()->noContent();
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}
