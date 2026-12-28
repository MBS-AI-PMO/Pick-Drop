<?php

namespace App\Http\Controllers\Api\Driver;

use App\Models\LoginLog;
use App\Models\User;
use App\Services\EmailVerificationService;
use App\Services\LoginLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class AuthController extends BaseApiController
{
    public function __construct(
        private readonly LoginLogService $loginLogs,
        private readonly EmailVerificationService $emailVerification,
    ) {
    }
    /**
     * Step 1: Basic signup (no vehicle / no KYC docs).
     * Fields: name, phone, email, password, referral_code (optional)
     */
    public function register(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'phone' => ['required', 'string', 'max:50', 'unique:users,phone'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:6'],
                'referral_code' => ['nullable', 'string', 'max:50'],
                'terms_accepted' => ['nullable', 'boolean'],
            ]);

            $referrerId = null;
            if (!empty($validated['referral_code'])) {
                $referrerId = User::query()
                    ->where('referral_code', $validated['referral_code'])
                    ->where('id', '!=', 0)
                    ->value('id');
            }

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => $validated['password'],
                'role' => 'driver',
                'terms_accepted_at' => $request->boolean('terms_accepted') ? now() : null,
                'status' => 'Pending',
                'otp' => null,
                'referral_code' => $validated['referral_code'] ?? null,
                'referred_by' => $referrerId,
            ]);

            $emailSent = $this->emailVerification->issueAndSend($user)['sent'];

            $token = $user->createToken('driver-api')->plainTextToken;

            return $this->successResponse([
                'user' => $user->toDriverApiArray(),
                'token' => $token,
                'email_verification_required' => true,
                'email_sent' => $emailSent,
                'kyc_required' => true,
                'vehicle_verification_required' => true,
                'next_step' => 'verify_email',
            ], $emailSent
                ? 'Registered successfully. Verification code has been sent to your email.'
                : 'Registered successfully. Verification email could not be sent — please resend OTP.', 201);
        } catch (ValidationException $e) {
            return $this->errorResponse('Validation failed', 422, $e->errors());
        } catch (Throwable $e) {
            return $this->handleException($e, 'Unable to register driver');
        }
    }

    public function login(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'email' => ['required', 'string', 'email'],
                'password' => ['required', 'string'],
            ]);

            /** @var User|null $user */
            $user = User::where('email', $validated['email'])
                ->where('role', 'driver')
                ->first();

            if (!$user || !Hash::check($validated['password'], $user->password)) {
                $this->loginLogs->record(
                    $request,
                    LoginLog::CHANNEL_DRIVER_API,
                    LoginLog::STATUS_FAILED,
                    $user,
                    $validated['email']
                );

                return $this->errorResponse('Invalid credentials', 401);
            }

            if (is_null($user->email_verified_at)) {
                $emailSent = $this->emailVerification->issueAndSend($user)['sent'];

                $user->tokens()->delete();
                $token = $user->createToken('driver-api')->plainTextToken;

                $this->loginLogs->record(
                    $request,
                    LoginLog::CHANNEL_DRIVER_API,
                    LoginLog::STATUS_SUCCESS,
                    $user
                );

                return $this->successResponse([
                    'user' => $user->toDriverApiArray(),
                    'token' => $token,
                    'email_verification_required' => true,
                    'email_sent' => $emailSent,
                    'kyc_status' => $user->kycStatus(),
                    'vehicle_verification_status' => $user->vehicleVerificationStatus(),
                    'next_step' => 'verify_email',
                ], $emailSent
                    ? 'Logged in. A verification code has been sent to your email.'
                    : 'Logged in. Verification email could not be sent — please resend OTP.');
            }

            $user->tokens()->delete();
            $token = $user->createToken('driver-api')->plainTextToken;

            $kycStatus = $user->kycStatus();
            $vehicleVerificationStatus = $user->vehicleVerificationStatus();
            $nextStep = $user->driverNextStep();

            $this->loginLogs->record(
                $request,
                LoginLog::CHANNEL_DRIVER_API,
                LoginLog::STATUS_SUCCESS,
                $user
            );

            return $this->successResponse([
                'user' => $user->toDriverApiArray(),
                'token' => $token,
                'kyc_status' => $kycStatus,
                'vehicle_verification_status' => $vehicleVerificationStatus,
                'next_step' => $nextStep,
            ], 'Logged in successfully');
        } catch (ValidationException $e) {
            return $this->errorResponse('Validation failed', 422, $e->errors());
        } catch (Throwable $e) {
            return $this->handleException($e, 'Unable to login driver');
        }
    }

    public function resendOtp(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'email' => ['required', 'email'],
            ]);

            $user = User::where('email', $validated['email'])
                ->where('role', 'driver')
                ->first();

            if (!$user) {
                return $this->errorResponse('User not found.', 404);
            }

            if ($user->email_verified_at) {
                return $this->errorResponse('Email is already verified.', 422);
            }

            $result = $this->emailVerification->issueAndSend($user);
            if (! $result['sent']) {
                return $this->errorResponse('Unable to send verification email. Please try again in a moment.', 503);
            }

            return $this->successResponse([], 'A new verification code has been sent to your email.');
        } catch (ValidationException $e) {
            return $this->errorResponse('Validation failed', 422, $e->errors());
        } catch (Throwable $e) {
            return $this->handleException($e, 'Unable to resend OTP');
        }
    }

    public function logout(Request $request): JsonResponse
    {
        try {
            $request->user()->currentAccessToken()?->delete();

            return $this->successResponse(null, 'Logged out successfully');
        } catch (Throwable $e) {
            return $this->handleException($e, 'Unable to logout');
        }
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'email' => ['required', 'email'],
            ]);

            $denied = $this->denyUnlessDriverAccount($validated['email']);
            if ($denied) {
                return $denied;
            }

            $status = Password::sendResetLink(['email' => $validated['email']]);

            if ($status === Password::RESET_LINK_SENT) {
                return $this->successResponse(null, __($status));
            }

            return $this->errorResponse(__($status), 422);
        } catch (ValidationException $e) {
            return $this->errorResponse('Validation failed', 422, $e->errors());
        } catch (Throwable $e) {
            return $this->handleException($e, 'Unable to send reset link');
        }
    }

    public function resetPassword(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'email' => ['required', 'email'],
                'token' => ['required', 'string'],
                'password' => ['required', 'string', 'min:6', 'confirmed'],
            ]);

            $denied = $this->denyUnlessDriverAccount($validated['email']);
            if ($denied) {
                return $denied;
            }

            $status = Password::reset(
                [
                    'email' => $validated['email'],
                    'token' => $validated['token'],
                    'password' => $validated['password'],
                    'password_confirmation' => $request->input('password_confirmation'),
                ],
                function (User $user, string $password) {
                    if (strcasecmp(trim((string) $user->role), 'driver') !== 0) {
                        throw new RuntimeException('Account not found');
                    }

                    $user->password = $password;
                    $user->save();
                    $user->tokens()->delete();
                }
            );

            if ($status === Password::PASSWORD_RESET) {
                return $this->successResponse(null, __($status));
            }

            return $this->errorResponse(__($status), 422);
        } catch (ValidationException $e) {
            return $this->errorResponse('Validation failed', 422, $e->errors());
        } catch (RuntimeException $e) {
            return $this->errorResponse('Account not found', 422);
        } catch (Throwable $e) {
            return $this->handleException($e, 'Unable to reset password');
        }
    }

    /**
     * Unknown emails keep Laravel's "user not found" response.
     * A parent or self email is rejected before any driver reset mail is sent.
     */
    private function denyUnlessDriverAccount(string $email): ?JsonResponse
    {
        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            return null;
        }

        if (strcasecmp(trim((string) $user->role), 'driver') !== 0) {
            return $this->errorResponse('Account not found', 422);
        }

        return null;
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'email' => ['required', 'email'],
                'otp' => ['required', 'digits:6'],
            ]);

            $user = User::where('email', $validated['email'])
                ->where('role', 'driver')
                ->where('otp', $validated['otp'])
                ->first();

            if (!$user) {
                return $this->errorResponse('Invalid verification code.', 422);
            }

            $user->update([
                'otp' => null,
                'email_verified_at' => now(),
            ]);

            $kycStatus = $user->kycStatus();
            $vehicleVerificationStatus = $user->vehicleVerificationStatus();

            return $this->successResponse([
                'kyc_status' => $kycStatus,
                'kyc_required' => $kycStatus !== 'approved',
                'vehicle_verification_status' => $vehicleVerificationStatus,
                'vehicle_verification_required' => $vehicleVerificationStatus !== 'approved',
                'next_step' => $user->fresh()->driverNextStep(),
            ], $user->needsPhoneVerification()
                ? 'Email verified successfully. Please verify your phone number.'
                : 'Email verified successfully. Please complete driver verification (KYC).');
        } catch (ValidationException $e) {
            return $this->errorResponse('Validation failed', 422, $e->errors());
        } catch (Throwable $e) {
            return $this->handleException($e, 'Unable to verify email');
        }
    }

    public function sendPhoneVerification(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            if (strcasecmp(trim((string) $user->role), 'driver') !== 0) {
                return $this->errorResponse('Forbidden', 403);
            }

            if (is_null($user->email_verified_at)) {
                return $this->errorResponse('Please verify your email first.', 403, null, [
                    'next_step' => 'verify_email',
                ]);
            }

            app(\App\Services\PhoneOtpService::class)->send($user);

            return $this->successResponse([
                'expires_in_minutes' => 10,
                'next_step' => 'verify_phone',
            ], 'Verification code sent to your phone. A copy was also emailed.');
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        } catch (Throwable $e) {
            return $this->handleException($e, 'Unable to send phone verification');
        }
    }

    public function verifyPhone(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'code' => ['required', 'string', 'size:6', 'regex:/^[0-9]{6}$/'],
            ]);

            $user = $request->user();
            if (strcasecmp(trim((string) $user->role), 'driver') !== 0) {
                return $this->errorResponse('Forbidden', 403);
            }

            $user = app(\App\Services\PhoneOtpService::class)->verify($user, $validated['code']);

            return $this->successResponse([
                'user' => $user->toDriverApiArray(),
                'next_step' => $user->driverNextStep(),
            ], 'Phone verified successfully.');
        } catch (ValidationException $e) {
            return $this->errorResponse('Validation failed', 422, $e->errors());
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        } catch (Throwable $e) {
            return $this->handleException($e, 'Unable to verify phone');
        }
    }
}
