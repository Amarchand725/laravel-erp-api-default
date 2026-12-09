<?php

namespace App\Repositories\Eloquents\Auth;

use Exception;
use App\Models\User;
use App\Jobs\SendOtpJob;
use App\Models\OtpToken;
use App\Enum\UserGuardEnum;
use App\Helpers\FileUploader;
use App\Jobs\PasswordResetJob;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\AuthResource;
use App\Http\Resources\MeetingResource;
use App\Models\Meeting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Database\Eloquent\Model;
use App\Repositories\Eloquents\BaseRepository;
use App\Repositories\Contracts\Auth\UserRepositoryContract;
use Illuminate\Validation\ValidationException;

class UserRepository extends BaseRepository implements UserRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = ['avatar'];
    protected $meetingResource = '';
    
    public function __construct(User $model)
    {
        $this->model = $model;
        $this->resource = AuthResource::class;
        $this->meetingResource = MeetingResource::class;
    }

    public function login(array $payload)
    {  
        $auth = Auth::guard(UserGuardEnum::USER->value);
        
        $credentials = $this->credentials($payload);
        
        $rememberMe= $payload['remember'] ?? false;
        if ($auth->attempt($credentials, $rememberMe)) {
            $user = Auth::guard(UserGuardEnum::USER->value)->user();

            // Load theme settings, avatar, and company relationships
            $user->load(['avatar', 'roles','permissions']);

            $token = $user->createToken(request()->userAgent(), ['guard:' . UserGuardEnum::USER->value])->plainTextToken;
            
            $permissions = Cache::remember("user_permissions_{$user->id}", 60, function () use ($user) {
                $directPermissions = $user->permissions;
                $rolePermissions = $user->roles->flatMap->permissions;
                return $directPermissions->concat($rolePermissions)->unique('id')->values();
            });

            return  $this->resource::make($user)->additional(['token' => $token, 'permissions' => $permissions,'guard_name' => UserGuardEnum::USER->value]);

        } else {
            throw new Exception(trans('auth.failed'),401);
        }
    }

    public function profile()
    {
        $user = Auth::user();
        $user->load('avatar');
        $devices = $user->tokens;
        return  $this->resource::make($user)->additional(['devices' => $devices]);
    }

    /**
     * Get search callback for admin model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function ($query, $search) {
            $query->where(DB::raw("CONCAT(first_name, ' ', last_name)"), 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('username', 'like', "%{$search}%");
        };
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
        // $otpToken = OtpToken::where('token', $payload['otp'])->where('type', $payload['type'])->where('expires_at', '>=', now())->firstOrFail();
        $otpToken = OtpToken::where('token', $payload['otp'])
                    ->where('type', $payload['type'])
                    ->where('expires_at', '>=', now())
                    ->first();
        if (! $otpToken) {
            throw ValidationException::withMessages([
                'otp' => ['Invalid or expired OTP.'],
            ]);
        }
        $otpToken->model()->update([
            'password' => bcrypt($payload['password'])
        ]);
        if ($otpToken->type == 'email') {
            $otpToken->load('model');
            PasswordResetJob::dispatch($otpToken->model);
        }
        $otpToken->delete();
    }

    public function showModel(Model $model, array $relations = [], bool $isResource = true, array $extra = [])
    {
        if (!empty($relations)) {
            $model->load($relations);
        }

        if ($isResource) {
            return (new AuthResource($model))
                ->additional($extra);
        }

        return parent::showModel($model, $relations, false);
    }


    public function updateModel(Model $model, array $payload, bool $isResource = true)
    {
        $model->toFill($payload, ['avatar','permissions']);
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

    public function getMeetings(Model $model, array $relations = [], bool $isResource = true)
    {
        $query = $model->meetings();

        // Apply eager-loaded relations if provided
        if (!empty($relations)) {
            $query->with($relations);
        }

        $response = $query->get();

        return $this->meetingResource
        ? $this->meetingResource::collection($response)
        : $response;
    }
}
