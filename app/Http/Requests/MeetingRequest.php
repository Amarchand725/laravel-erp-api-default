<?php

namespace App\Http\Requests;

use App\Models\Lead;
use App\Models\Meeting;
use App\Models\Status;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Http\FormRequest;

class MeetingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return Auth::check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */

    public function rules(): array
    {
        return [
            'lead_id'   => ['required', 'exists:leads,id'],
            'status_id'   => ['required', 'exists:statuses,id'],
            // 'assignee_id'   => ['nullable', 'exists:users,id'],
            'assignees' => ['nullable', 'array'],
            'assignees.*' => ['nullable', 'exists:users,id'],
            'time_zone'   => ['required', 'string'],
            'start_date_time' => ['required', 'date', 'date_format:Y-m-d\TH:i'],
            'end_date_time'   => ['required', 'date', 'date_format:Y-m-d\TH:i', 'after_or_equal:start_date_time'],
            'description' => ['nullable', 'string'],
            'google_event_url'   => ['nullable', 'string'],
            'google_sync_status' => [
                'nullable',
                'string',
                'in:pending,success,failed'
            ],
            'google_error_message'   => ['nullable', 'string'],
        ];
    }

    public function prepareForValidation()
    {
        if ($this->has('lead_id')) {
            $this->merge([
                'lead_id' => Lead::where('uuid', $this->input('lead_id'))->value('id')
            ]);
        }
        
        if ($this->has('status_id')) {
            $this->merge([
                'status_id' => Status::where('uuid', $this->input('status_id'))->value('id')
            ]);
        }
        
        if ($this->has('assignee_id')) {
            $this->merge([
                'assignee_id' => User::where('uuid', $this->input('assignee_id'))->value('id')
            ]);
        }

        if ($this->has('assignees')) {
            $assignees = collect($this->input('assignees'))->map(function ($assigneeUuid) {
                return User::where('uuid', $assigneeUuid)->value('id');
            })->filter()->values()->all(); // filter() removes nulls if UUID not found

            $this->merge(['assignees' => $assignees]);
        }
    }
}