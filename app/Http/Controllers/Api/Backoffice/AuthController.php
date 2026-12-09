<?php

namespace App\Http\Controllers\Api\Backoffice;

use App\Enum\GenderEnum;
use App\Enum\UserGuardEnum;
use Illuminate\Http\Request;
use App\Helpers\FileUploader;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;
use App\Http\Resources\AuthResource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use App\Http\Requests\Auth\AuthLoginRequest;
use App\Models\User;
use App\Repositories\Contracts\Auth\UserRepositoryContract;
use Throwable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Str;


class AuthController extends Controller
{
    public function __construct(
        private readonly UserRepositoryContract $repo
    ) {}

    // public function login(AuthLoginRequest $request)
    // {
    //     $payload = $request->validated();

    //     $credentials = $this->credentials($payload);

    //     if (Auth::guard(UserGuardEnum::USER->value)->attempt($credentials)) {
    //         $user = Auth::guard(UserGuardEnum::USER->value)->user();

    //         // ✅ Check user status
    //         if ($user->status->name != 'active') {
    //             Auth::guard(UserGuardEnum::USER->value)->logout();

    //             return errorResponse('You are not allowed to login. Contact with support.');
    //         }

    //         // First load permissions and roles with their permissions
    //         $user->load(['roles.permissions', 'permissions']);

    //         // Load all permissions (direct and via roles)

    //         $permissions = Cache::remember("user_permissions_{$user->id}", 60, function () use ($user) {
    //             $directPermissions = $user->permissions;
    //             $rolePermissions = $user->roles->flatMap->permissions;
    //             return $directPermissions->concat($rolePermissions)->unique('id')->values();
    //         });

    //         $token = $user->createToken('user-token')->plainTextToken;
    //         $response['access_token'] = $token;

    //         $response['user'] = (new AuthResource($user))
    //             ->additional([
    //                 'permissions' => $permissions
    //             ]);

    //         return successResponse($response, trans('auth.loggedin'));
    //     } else {
    //         return errorResponse(trans('auth.failed'));
    //     }
    // }

    public function login(AuthLoginRequest $request)
    {
        $payload = $request->validated();

        $credentials = $this->credentials($payload);

        // Find user without establishing an authenticated session.
        $identity = array_key_first($credentials);
        $user = User::where($identity, $credentials[$identity])->first();

        if (!$user || !Hash::check($payload['password'], $user->password)) {
            return errorResponse(trans('auth.failed'), 401);
        }

        if ($user->status?->name !== 'active') {
            return errorResponse(
                'You are not allowed to login. Contact with support.',
                403
            );
        }

        // Require OTP when 2FA is confirmed.
        if ($user->two_factor_confirmed_at) {

            $challengeToken = Str::random(64);

            Cache::put(
                'two_factor_login:' . hash('sha256', $challengeToken),
                [
                    'user_id' => $user->id,
                ],
                now()->addMinutes(5)
            );

            return successResponse([
                'two_factor_required' => true,
                'challenge_token' => $challengeToken,
            ], 'Two-factor verification required.');
        }

        return $this->completeLogin($user);
    }

    private function completeLogin(User $user)
    {
        $user->load(['roles.permissions', 'permissions']);

        $permissions = Cache::remember(
            "user_permissions_{$user->id}",
            60,
            function () use ($user) {
                return $user->permissions
                    ->concat($user->roles->flatMap->permissions)
                    ->unique('id')
                    ->values();
            }
        );

        $token = $user->createToken('user-token')->plainTextToken;

        $response['access_token'] = $token;

        $response['user'] = (new AuthResource($user))
            ->additional([
                'permissions' => $permissions,
            ]);

        return successResponse($response, trans('auth.loggedin'));
    }

    public function verifyTwoFactorLogin(Request $request)
    {
        $payload = $request->validate([
            'challenge_token' => ['required', 'string'],
            'code' => ['nullable', 'digits:6', 'required_without:recovery_code'],
            'recovery_code' => ['nullable', 'string', 'required_without:code'],
        ]);

        // 1. Find login challenge
        $cacheKey = 'two_factor_login:' .
            hash('sha256', $payload['challenge_token']);

        $challenge = Cache::get($cacheKey);

        if (!$challenge) {
            return errorResponse(
                'Login challenge expired. Please login again.',
                422
            );
        }

        // 2. Check maximum verification attempts
        $attemptKey = $cacheKey . ':attempts';

        if (Cache::get($attemptKey, 0) >= 5) {
            Cache::forget($cacheKey);
            Cache::forget($attemptKey);

            return errorResponse(
                'Too many verification attempts. Please login again.',
                429
            );
        }

        // 3. Find user
        $user = User::find($challenge['user_id']);

        if (
            !$user ||
            !$user->two_factor_confirmed_at ||
            !$user->two_factor_secret
        ) {
            Cache::forget($cacheKey);
            Cache::forget($attemptKey);

            return errorResponse('Invalid login challenge.', 422);
        }

        // 4. Check account status
        if ($user->status?->name !== 'active') {
            Cache::forget($cacheKey);
            Cache::forget($attemptKey);

            return errorResponse('Your account is not active.', 403);
        }

        $valid = false;

        // 5. Verify Google Authenticator code
        if (!empty($payload['code'])) {
            $google2fa = app('pragmarx.google2fa');

            $valid = $google2fa->verifyKey(
                $user->two_factor_secret,
                $payload['code'],
                1 // Allow one 30-second time-step difference
            );
        }

        // 6. Verify one-time recovery code
        if (!$valid && !empty($payload['recovery_code'])) {
            $codes = $user->two_factor_recovery_codes ?? [];

            $recoveryCode = strtoupper(trim($payload['recovery_code']));

            foreach ($codes as $index => $storedCode) {
                if (hash_equals($storedCode, $recoveryCode)) {
                    unset($codes[$index]);

                    $user->two_factor_recovery_codes = array_values($codes);
                    $user->save();

                    $valid = true;
                    break;
                }
            }
        }

        // 7. Invalid code: keep challenge for another attempt
        if (!$valid) {
            Cache::add($attemptKey, 0, now()->addMinutes(5));

            $attempts = Cache::increment($attemptKey);

            if ($attempts >= 5) {
                Cache::forget($cacheKey);
                Cache::forget($attemptKey);

                return errorResponse(
                    'Too many verification attempts. Please login again.',
                    429
                );
            }

            return errorResponse(
                'Invalid verification code. Please try again.',
                422
            );
        }

        // 8. Successful verification: consume challenge
        Cache::forget($cacheKey);
        Cache::forget($attemptKey);

        // 9. Generate actual Sanctum access token
        return $this->completeLogin($user);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return successResponse([], trans('auth.logout'));
    }

    public function profile(Request $request)
    {
        $user = $request->user();

        // Load everything once
        $user->load(['assignedNumbers', 'roles.permissions', 'permissions', 'avatar', 'status']);

        $permissions = Cache::remember(
            "user_permissions_{$user->id}",
            60,
            function () use ($user) {

                return $user->permissions
                    ->concat($user->roles->flatMap->permissions)
                    ->unique('id')
                    ->values();
            }
        );

        $response = $this->repo->showModel(
            $user,
            [], // already loaded above
            true,
            [
                'permissions' => $permissions
            ]
        );

        if($user->is_first_login){
            User::where('id', $user->id)->update([
                'is_first_login' => false
            ]);
        }


        return successResponse($response, trans('auth.profile_fetch'));
    }

    public function updateProfile(Request $request)
    {
        if(isset($request->from) && $request->from=='customer-portal'){
            $payload = $request->all();
        }else{
            $payload = $request->validate([
                'name' => ['required', 'string'],
                'phone' => [
                    'required',
                    'string',
                    Rule::unique('users', 'phone')->ignore($request->user()->id),
                ],
                'gender' => [
                    'required',
                    Rule::in(array_column(GenderEnum::cases(), 'value')), // see note below
                ],
                'dob' => ['required', 'date', 'before:today'],
                'avatar_id' => ['nullable', 'image'],
            ]);
        }

        $user = $request->user();
        $user->toFill($payload, ['avatar_id']);
        $user->save();

        //uploading avatar image
        if (isset($payload['avatar_id']) && $payload['avatar_id'] instanceof \Illuminate\Http\UploadedFile) {
            $user->avatar_id = FileUploader::uploadFile($payload['avatar_id'], $user, 'avatars', size: 64)?->id;
            $user->save();
        }

        return successResponse($user, trans('auth.profile_updated'));
    }

    public function changePassword(Request $request)
    {
        $payload = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
            'password_confirmation' => ['required', 'string'],
        ]);

        $user = $request->user();

        // Check current password
        if (!Hash::check($payload['current_password'], $user->password)) {
            return errorResponse(trans('auth.current_password_incorrect'), 422);
        }

        // Update password
        $user->password = Hash::make($payload['password']);
        $user->save();

        return successResponse([], trans('auth.change_password'));
    }

    protected function credentials(array $payload)
    {
        $username = $payload['username'] ?? '';
        $password = $payload['password'] ?? '';

        // Check if the input is an email or a username
        if (filter_var($username, FILTER_VALIDATE_EMAIL)) {
            return ['email' => $username, 'password' => $password];
        } else {
            return ['username' => $username, 'password' => $password];
        }
    }

    public function forgotPassword(Request $request)
    {
        $payload = $request->validate([
            'type' => 'required|in:email,phone',
            'value' => 'required|string'
        ]);

        $this->repo->forgotPassword($payload);

        $message = "Check your " . ucfirst($payload['type']) . ". We sent a message if it was found.";
        return successResponse([], $message, 200);
    }

    public function resetPassword(Request $request)
    {
        $payload = $request->validate([
            'type' => 'required|in:email,phone',
            'value' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
            'otp' => 'required|string'
        ]);
        try {
            $this->repo->resetPassword($payload);
        } catch (Throwable $e) {
            return errorResponse($e->getMessage(), 500);
        }

        return successResponse([], trans('auth.password_reset'), 200);
    }

    public function meetings(Request $request){
        $user = $request->user();

        // Pass permissions to the repository's showModel method
        $response = $this->repo->getMeetings($user, ['lead', 'status'], true, []);
        return successResponse($response, trans('auth.meetings'));
    }
}
