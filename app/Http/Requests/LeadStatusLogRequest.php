<?php

namespace App\Http\Requests;

use App\Models\Brand;
use App\Models\Lead;
use App\Models\Meeting;
use App\Models\Source;
use App\Models\Status;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Http\FormRequest;

class LeadStatusLogRequest extends FormRequest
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
            'lead_id' => ['required', 'exists:leads,id'],
            'status' => ['required', 'exists:statuses,id'],
            'meeting_id' => ['required', 'exists:meetings,id'],
            'date' => ['required', 'string', 'max:255'],
            'description' => [ 'nullable'],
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

        if ($this->has('meeting_id')) {
            $this->merge([
                'meeting_id' => Meeting::where('uuid', $this->input('meeting_id'))->value('id')
            ]);
        }
    }
}