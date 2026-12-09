<?php

namespace App\Repositories\Eloquents;

use App\Models\Customer;
use App\Jobs\SendOtpJob;
use App\Models\OtpToken;
use App\Helpers\FileUploader;
use App\Jobs\PasswordResetJob;
use App\Http\Resources\CustomerResource;
use App\Mail\UserPortalCredentialsMail;
use App\Models\Status;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Eloquent\Model;
use App\Repositories\Contracts\CustomerRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class CustomerRepository extends BaseRepository implements CustomerRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = ['avatar'];

    public function __construct(Customer $model)
    {
        parent::__construct($model, CustomerResource::class);
    }

    /**
     * Get search callback for user model
     *
     * @return \Closure
     */
    public function getSearchCallback(): \Closure
    {
        return function ($query, $search) {
            $query->where('name', 'like','%'. $search .'%')
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('username', 'like', "%{$search}%");
        };
    }

    public function storeModel(array $payload, bool $isResource = true)
    {
        $model = $this->model;
        
        // Capture plain password for email
        $plainPassword = $payload['password'];

        $model->toFill($payload, ['avatar_id', 'role']);
        $model->password = Hash::make($payload['password']);

        $model->save();

        //uploading avatar image
        if (isset($payload['avatar_id']) && $payload['avatar_id'] instanceof \Illuminate\Http\UploadedFile) {
            $model->avatar_id = FileUploader::uploadFile($payload['avatar_id'], $model, 'avatars', size: 64)?->id;
            $model->save();
        }

        if (!empty($payload['role'])) {
            // You can pass role name or role ID, depending on how you send it
            $model->syncRoles([$payload['role']]); 
        }

        // if (!empty($model->email)) {
        //     // Credentials email
        //     Mail::to($model->email)
        //         ->queue(new UserPortalCredentialsMail($model, $plainPassword));
        //     Log::info("Customer credentials email queued for {$model->email}");
        // }
        
        return $this->resource && $isResource? $this->resource::make($model) : $model;
    }

    public function updateModel(Model $model, array $payload, bool $isResource = true)
    {
        $model->toFill($payload, ['avatar_id', 'password']);

        if (isset($payload['password'])) {
            $model->password = $payload['password'];
        }
        $model->save();

        //uploading avatar image
        if (isset($payload['avatar_id']) && $payload['avatar_id'] instanceof \Illuminate\Http\UploadedFile) {
            $model->avatar_id = FileUploader::uploadFile($payload['avatar_id'], $model, 'avatars', oldAttachment: $model->avatar_id, size: 64)?->id;
        }

        if (!empty($payload['role'])) {
            // You can pass role name or role ID, depending on how you send it
            $model->syncRoles([$payload['role']]); 
        }

        $model->save();
        return $this->resource && $isResource ? $this->resource::make($model) : $model;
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

    protected function applyCustomFilters($query): Builder
    {
        return $query;
    }
}
