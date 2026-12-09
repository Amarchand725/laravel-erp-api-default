<?php

namespace App\Repositories\Eloquents;

use App\Http\Resources\ESignContractResource;
use App\Models\ESignContract;
use App\Models\ESignTemplate;
use App\Models\Lead;
use App\Repositories\Contracts\ESignContractRepositoryContract;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Http;
use Illuminate\Database\Eloquent\Model;

class ESignContractRepository extends BaseRepository implements ESignContractRepositoryContract
{
    /**
     * Default relations to load
     */
    protected array $defaultRelations = [];

    /**
     * Constructor with property promotion
     */
    public function __construct(ESignContract $model)
    {
        parent::__construct($model, ESignContractResource::class);
    }

    public function storeModel(array $payload, bool $isResource = true)
    {
        $template = ESignTemplate::where('id', $payload['template_id'])->first();
        $payload['template_id'] = $template->template_id; //for eSignature api
        
        $response = $this->addContractToEsignature($payload);
        
        $signer_api = $response['contract']['signers'];
        
        $payload['template_id'] = $template->id; //for storing in db
        $payload['contract_api_id'] = $response['contract']['id'];
        $payload['signer_api_id'] = $signer_api[0]['id'] ?? null;
        
        $model = $this->model->make();
        $model->toFill($payload);
        $model->save();

        if($model){
            $expiresAt = isset($response['contract']['expires_at'])
            ? Carbon::parse($response['contract']['expires_at'])->format('Y-m-d H:i:s')
            : null;

            $model->eSignContractLogs()->create([
                'status' => $response['contract']['status'],
                'sign_page_url' => isset($signer_api[0]) ? $signer_api[0]['sign_page_url'] : null,
                'signed_at' => now(),
                'expires_at' => $expiresAt,
                'payload' => $response,
            ]);

            // ✅ MANUAL NOTIFICATION RIGHT AFTER SAVE
            $lead = $model->lead;
            
            $title = 'Contract Sent to client';
            $message = "The contract of lead '{lead}' has been sent to client.";
            $type = 'contract_sent';
            $this->notifyAssignees($lead, $title, $message, $type);
        }
        
        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function addContractToEsignature($payload){
        $lead = Lead::where('id', $payload['lead_id'])->first();
        $response = Http::withHeaders([
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ])
        ->post(config('system.e_sign_base_url').'/contracts', [
                'token'  => config('system.e_sign_secret_token'),
                'template_id' => $payload['template_id'],
                'signers' => [
                    [
                        'name' => $lead->name,
                        'email' => $lead->email,
                        'mobile' => $lead->phone,
                    ]
                ]
            ]);
        
        if (!$response->successful()) {
            return [
                'error' => true,
                'status' => $response->status(),
                'body' => $response->body(),
            ];
        }

        return $response->json('data');
    }

    public function resendSignRequest(Model $model, array $payload, bool $isResource = true){
        $signer_api_id = $payload['signer_api_id'];
        
        $response = Http::withHeaders([
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ])
        ->post(config('system.e_sign_base_url')."/contracts/{$model->contract_api_id}/signers/{$signer_api_id}/send_contract", [
                'token'  => config('system.e_sign_secret_token')
            ]);
        
        if (!$response->successful()) {
            // ✅ MANUAL NOTIFICATION RIGHT AFTER SAVE
            $lead = $model->lead;
            $title = 'Contract resent to client';
            $message = "The contract of lead '{lead}' has been resent to client.";
            $type = 'contract_resent';
            $this->notifyAssignees($lead, $title, $message, $type);

            return [
                'error' => true,
                'status' => $response->status(),
                'body' => $response->body(),
            ];
        }

        return $this->resource && $isResource ? $this->resource::make($model) : $model;
    }

    public function pdfPreview(Model $model)
    {
        $response = Http::withHeaders([
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ])
        ->post(config('system.e_sign_base_url')."/contracts/{$model->contract_api_id}/generate_pdf_preview", [
            'token' => config('system.e_sign_secret_token')
        ]);

        if (!$response->successful()) {
            throw new \Exception($response->body());
        }

        return $response->json(); // ✅ Return actual API response
    }

    public function notifyAssignees($lead, $title, $message, $type)
    {
        $assignees = $lead->assignees;

        if (!$assignees || !$assignees->count()) {
            return;
        }

        $link = rtrim(env('FULL_APP_URL'), '/') . '/leads/' . $lead->uuid;
        $leadName = $lead->name ?? 'N/A';

        foreach ($assignees as $user) {
            $lead->notifyUser(
                $user,
                $title,
                str_replace('{lead}', $leadName, $message),
                $link,
                $type
            );
        }
    }

    /**
     * Get search callback for Issue model
     *
     * @return \Closure
     */
   
    public function getSearchCallback(): \Closure
    {
        return function ($query, $search) {
            $query->where(function ($q) use ($search) {
                $this->applyLeadSearch($q, $search);
                $this->applyContractLogSearch($q, $search);
                $this->applyAuthorSearch($q, $search);
            });
        };
    }

    protected function applyLeadSearch($query, string $search): void
    {
        $query->orWhereHas('lead', function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
            ->orWhere('dba_name', 'like', "%{$search}%");
        });
    }

    protected function applyContractLogSearch($query, string $search): void
    {
        $query->orWhereHas('latestESignContractLog', function ($q) use ($search) {
            $q->where('status', 'like', "%{$search}%")
            ->orWhereRaw(
                "JSON_UNQUOTE(JSON_EXTRACT(payload, '$.contract.signers[0].email')) LIKE ?",
                ["%{$search}%"]
            );
        });
    }

    protected function applyAuthorSearch($query, string $search): void
    {
        $query->orWhereHas('author', function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
            ->orWhere('email', 'like', "%{$search}%")
            ->orWhere('username', 'like', "%{$search}%");
        });
    }

    protected function applyCustomFilters($query): Builder
    {
        return $query;
    }
}