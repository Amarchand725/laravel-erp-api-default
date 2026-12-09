<?php

namespace App\Repositories\Eloquents;

use App\Models\User;
use App\Jobs\SendOtpJob;
use App\Models\OtpToken;
use App\DTOs\RequestParams;
use App\Helpers\FileUploader;
use App\Jobs\PasswordResetJob;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\UserResource;
use App\Mail\UserPortalCredentialsMail;
use App\Models\Status;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Eloquent\Model;
use App\Repositories\Contracts\UserRepositoryContract;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class UserRepository extends BaseRepository implements UserRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = ['avatar'];

    public function __construct(User $model)
    {
        parent::__construct($model, UserResource::class);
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
                ->orWhere('sudo_name', 'like', "%{$search}%")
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

        $model->toFill($payload, ['avatar_id', 'role', 'assigned_numbers', 'team_id']);
        $model->password = Hash::make($payload['password']);

        $model->save();

        // If team selected
        if (!empty($payload['team_id'])) {
            $model->teams()->attach($payload['team_id'], [
                'role' => 'member'
            ]);
        }

        //uploading avatar image
        if (isset($payload['avatar_id']) && $payload['avatar_id'] instanceof \Illuminate\Http\UploadedFile) {
            $model->avatar_id = FileUploader::uploadFile($payload['avatar_id'], $model, 'avatars', size: 64)?->id;
            $model->save();
        }

        if (!empty($payload['role'])) {
            // You can pass role name or role ID, depending on how you send it
            $model->syncRoles([$payload['role']]); 
        }

        if (!empty($payload['assigned_numbers'])) {
            $status_id = Status::where('model', 'AgentAssignedNumber')->where('name', 'Active')->first()->id;
            foreach ($payload['assigned_numbers'] as $number) {
                $model->assignedNumbers()->create([
                    'phone_number' => $number,
                    'status_id'    => $status_id,
                ]);
            }
        }

        if (!empty($model->email)) {
            // Credentials email
            Mail::to($model->email)
                ->queue(new UserPortalCredentialsMail($model, $plainPassword));
            Log::info("Customer credentials email queued for {$model->email}");
        }
        
        return $this->resource && $isResource? $this->resource::make($model) : $model;
    }

    public function updateModel(Model $model, array $payload, bool $isResource = true)
    {
        $model->toFill($payload, ['avatar_id', 'password']);

        if (isset($payload['password'])) {
            $model->password = $payload['password'];
        }
        $model->save();

        // If team selected
        if (!empty($payload['team_id'])) {
            $model->teams()->syncWithoutDetaching($payload['team_id'], [
                'role' => 'member'
            ]);
        }

        //uploading avatar image
        if (isset($payload['avatar_id']) && $payload['avatar_id'] instanceof \Illuminate\Http\UploadedFile) {
            $model->avatar_id = FileUploader::uploadFile($payload['avatar_id'], $model, 'avatars', oldAttachment: $model->avatar_id, size: 64)?->id;
        }

        if (!empty($payload['role'])) {
            // You can pass role name or role ID, depending on how you send it
            $model->syncRoles([$payload['role']]); 
        }

        if (!empty($payload['assigned_numbers'])) {

            $status_id = Status::where('model', 'AgentAssignedNumber')
                ->where('name', 'Active')
                ->first()->id;

            // Existing numbers of agent
            $existingNumbers = $model->assignedNumbers()->pluck('phone_number')->toArray();

            $newNumbers = $payload['assigned_numbers'];

            // Numbers to add
            $numbersToAdd = array_diff($newNumbers, $existingNumbers);

            foreach ($numbersToAdd as $number) {
                $model->assignedNumbers()->create([
                    'phone_number' => $number,
                    'status_id'    => $status_id,
                ]);
            }

            // Numbers to remove
            $numbersToRemove = array_diff($existingNumbers, $newNumbers);

            if (!empty($numbersToRemove)) {
                $model->assignedNumbers()
                    ->whereIn('phone_number', $numbersToRemove)
                    ->delete();
            }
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
        $auth = Auth::user();
        
        /**
         * -------------------------------------------------------
         * 1. TEAM–BASED VISIBILITY (same logic as DBA)
         * -------------------------------------------------------
         */
        if (!$auth->hasRole('Admin')) {
            if($auth->hasPermissionTo('user-list')){
                return $query;
            }
            // Get team members
            $teams = $auth->teams()->with('members')->get();
            
            $userIds = $teams
                ->pluck('members')
                ->flatten()
                ->pluck('id')
                ->toArray();

            // Unique IDs
            $userIds = array_unique($userIds);
            
            /**
             * Leads ownership is tracked via statusLogs.assignee_id
             */
            $query->whereIn('id', $userIds);
        }

        $role = request('role');

        if ($role) {
            $query->whereHas('roles', function ($q) use ($role) {
                $q->where('name', $role);
            });
        }

        return $query;
    }
}
