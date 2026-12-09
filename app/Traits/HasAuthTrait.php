<?php

namespace App\Traits;

use App\Enum\AuthGuardEnum;
use App\Helpers\FileUploader;
use App\Helpers\Helper;
use App\Jobs\PasswordResetJob;
use App\Jobs\SendOtpJob;
use App\Models\OtpToken;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

trait HasAuthTrait
{
    public function login($payload, string $userAgent = 'access-token')
    {
        $credentials = $this->credentials($payload);
        $rememberMe= $payload['remember'] ?? false;
        $guardName = $this->getGuardName();
        if (Auth::guard($guardName)->attempt($credentials, $rememberMe)) {
            $user = Auth::guard($guardName)->user();
            // First load permissions and roles with their permissions
            $user->load(['roles.permissions', 'permissions', 'avatar']);

            $permissions = $this->getAllPermissions($user);


            $token = $user->createToken($userAgent, ['guard:' . $guardName])->plainTextToken;

            return  $this->resource::make($user)->additional([
                'token' => $token,
                'permissions' => $permissions,
                'guardName' => $guardName
            ]);
        }
        throw new Exception(trans('auth.failed'),401);
    }

    public function forgotPassword(array $payload): void
    {
        $model = $this->model->where($payload['type'], $payload['value'])->first();
        if ($model) {
            $otpToken = $model->otpTokens()
                ->where('expires_at', '>=', now())
                ->firstOrCreate(
                    [
                        'type' => $payload['type']
                    ],
                    [
                        'token' => generateOtp(),
                        'expires_at' => now()->addMinutes(15),
                    ]
                );
            if ($otpToken->type == 'email') {
                $otpToken->load('model');
                SendOtpJob::dispatch($otpToken);
            }
        }
    }

    public function resetPassword(array $payload): void
    {
        $otpToken = OtpToken::where('token', $payload['otp'])->where('type', $payload['type'])->where('expires_at', '>=', now())->firstOrFail();
        $otpToken->model()->update([
            'password' => bcrypt($payload['password'])
        ]);
        if ($otpToken->type == 'email') {
            $otpToken->load('model');
            PasswordResetJob::dispatch($otpToken->model);
        }
        $otpToken->delete();
    }

    public function showModel(Model $model, array $relations = [], bool $isResource = true)
    {
        $model = parent::showModel($model, $relations, false);
        return $this->resource && $isResource ? $this->resource::make($model, null) : $model;
    }

    public function updateModel(Model $model, array $payload, bool $isResource = true)
    {
        $model->toFill($payload, ['avatar', 'permissions']);
        if (isset($payload['password'])) {
            $model->password = $payload['password'];
        }
        $model->save();
        //uploading avatar image
        if (isset($payload['avatar']) && $payload['avatar'] instanceof \Illuminate\Http\UploadedFile) {
            $model->avatar_id = FileUploader::uploadFile($payload['avatar'], $model, 'avatars', oldAttachment: $model->avatar_id, size: AVATAR_SIZE)?->id;
        }

        $model->save();
        $model->load('avatar');
        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function showProfile()
    {
        $user = Auth::user();
        $user->load(['avatar', 'roles.permissions', 'permissions']);

        // Load all permissions (direct and via roles) with caching
        $permissions = Cache::remember("user_permissions_{$user->id}", 60, function () use ($user) {
            $directPermissions = $user->permissions;
            $rolePermissions = $user->roles->flatMap->permissions;
            return $directPermissions->concat($rolePermissions)->unique('id')->values();
        });
        $devices = $user->tokens;
        return $this->resource::make($user)->additional([
            'permissions' => $permissions,
            'devices' => $devices,
            'guardName' => $this->getGuardName()
        ]);
    }


    protected function getAllPermissions($user)
    {
        return Cache::remember("user_permissions_{$user->id}", 60, function () use ($user) {
            $directPermissions = $user->permissions;
            $rolePermissions = $user->roles->flatMap->permissions;
            return $directPermissions->concat($rolePermissions)->unique('id')->values();
        });
    }

    public function logout()
    {
        return Auth::user()->currentAccessToken()->delete();
    }

    private function getGuardName()
    {
        return AuthGuardEnum::USER->value;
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
}