<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\TwoFactorRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Responses\ResultResponse;
use App\Responses\ErrorResponse;
use App\Responses\AuthFailureResponse;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Throwable;

/**
 * @OA\Tag(
 *     name="Authentication",
 *     description="API Endpoints for Authentication"
 * )
 */
class AuthController extends Controller
{
    public function __construct(
        protected AuthService $authService
    ) {}

    /**
     * @OA\Post(
     *     path="/api/v1/web/login",
     *     tags={"Authentication"},
     *     summary="Login user",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","password"},
     *             @OA\Property(property="email", type="string", format="email"),
     *             @OA\Property(property="password", type="string", format="password"),
     *             @OA\Property(property="device_name", type="string")
     *         ),
     *     ),
     *     @OA\Response(response=200, description="Login successful"),
     *     @OA\Response(response=202, description="2FA required"),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function login(LoginRequest $request)
    {
        try {
            $result = $this->authService->login($request->toDto());

            if ($result->two_factor_required) {
                return new ResultResponse(
                    $result->toArray(),
                    __('auth.2fa_code_sent'),
                    202
                );
            }

            return new ResultResponse(
                $result->toArray(),
                __('auth.login_success')
            );
        } catch (Throwable $e) {
            return AuthFailureResponse::fromThrowable($e, 'auth.login_failed');
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/web/2fa/verify",
     *     tags={"Authentication"},
     *     summary="Verify 2FA code",
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"code"},
     *             @OA\Property(property="code", type="string", example="123456")
     *         ),
     *     ),
     *     @OA\Response(response=200, description="2FA verified"),
     *     @OA\Response(response=401, description="Invalid code")
     * )
     */
    public function verifyTwoFactor(TwoFactorRequest $request)
    {
        try {
            $result = $this->authService->verifyTwoFactor(
                $request->user(),
                $request->toDto()->code
            );

            return new ResultResponse(
                $result->toArray(),
                __('auth.2fa_verified')
            );
        } catch (Throwable $e) {
            return AuthFailureResponse::fromThrowable($e, 'auth.2fa_invalid');
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/web/2fa/resend",
     *     tags={"Authentication"},
     *     summary="Resend 2FA code",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Code resent")
     * )
     */
    public function resendTwoFactor(Request $request)
    {
        try {
            $this->authService->resendTwoFactorCode($request->user());

            $data = [];

            return new ResultResponse(
                $data,
                __('auth.2fa_resent')
            );
        } catch (Throwable $e) {
            return AuthFailureResponse::fromThrowable($e, 'auth.token_invalid');
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/web/refresh",
     *     tags={"Authentication"},
     *     summary="Refresh access token",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Token refreshed")
     * )
     */
    public function refresh(Request $request)
    {
        try {
            $result = $this->authService->refresh($request->user());

            return new ResultResponse(
                $result->toArray(),
                __('auth.token_refreshed')
            );
        } catch (Throwable $e) {
            return AuthFailureResponse::fromThrowable($e, 'auth.token_invalid');
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/web/logout",
     *     tags={"Authentication"},
     *     summary="Logout user",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Logout successful")
     * )
     */
    public function logout(Request $request)
    {
        try {
            $this->authService->logout($request->user());

            return new ResultResponse(
                null,
                __('auth.logout_success')
            );
        } catch (Throwable $e) {
            return AuthFailureResponse::fromThrowable($e, 'auth.token_invalid');
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/web/me",
     *     tags={"Authentication"},
     *     summary="Get current user data",
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="User data retrieved")
     * )
     */
    public function me(Request $request)
    {
        return new ResultResponse(
            $request->user()->toArray(),
            __('auth.user_data_retrieved')
        );
    }

    /**
     * @OA\Post(
     *     path="/api/v1/web/forgot-password",
     *     tags={"Authentication"},
     *     summary="Send password reset link",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email"},
     *             @OA\Property(property="email", type="string", format="email")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Reset link sent"),
     *     @OA\Response(response=400, description="Unable to send reset link")
     * )
     */
    public function forgotPassword(ForgotPasswordRequest $request)
    {
        try {
            $status = $this->authService->forgotPassword($request->validated());
            if (in_array($status, [Password::RESET_LINK_SENT, Password::INVALID_USER, Password::RESET_THROTTLED], true)) {
                return new ResultResponse([], __('auth.recovery_request_received'));
            }

            return AuthFailureResponse::unavailable();
        } catch (Throwable $e) {
            return AuthFailureResponse::fromThrowable($e);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/web/reset-password",
     *     tags={"Authentication"},
     *     summary="Reset user password",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"token","email","password","password_confirmation"},
     *             @OA\Property(property="token", type="string"),
     *             @OA\Property(property="email", type="string", format="email"),
     *             @OA\Property(property="password", type="string", format="password"),
     *             @OA\Property(property="password_confirmation", type="string", format="password")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Password reset successful"),
     *     @OA\Response(response=400, description="Password reset failed")
     * )
     */
    public function resetPassword(ResetPasswordRequest $request)
    {
        try {
            $status = $this->authService->resetPassword($request->validated());
            if ($status === Password::PASSWORD_RESET) {
                return new ResultResponse([], __('auth.password_reset_success'));
            }
            if (in_array($status, [Password::INVALID_USER, Password::INVALID_TOKEN, Password::RESET_THROTTLED], true)) {
                return new ErrorResponse(__('auth.code_invalid'), 400, ['code' => 'AUTH_RECOVERY_INVALID']);
            }

            return AuthFailureResponse::unavailable();
        } catch (Throwable $e) {
            return AuthFailureResponse::fromThrowable($e);
        }
    }
}
