<?php

namespace App\Helpers;

use App\Models\ESignContract;
use App\Services\ESignService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Mockery\Exception;

class ESignatureHelper
{
    /**
     * @param $arrayPram
     * @return array|\Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\Routing\ResponseFactory|\Illuminate\Http\Response
     */
    public static function sendContract($arrayPram)
    {
        $validated = Validator::make($arrayPram, [
            'client_name' => 'required|max:100|min:3',
            'client_email' => 'required|email',
            'agent_email' => 'required',
            'reply_to_email' => 'required',
            'brand_name' => 'required',
            'brand_logo' => 'required',
            'client_phone' => 'required',
            'template_id' => 'required',
            'is_test' => 'required:in,yes,no',
            'contract_title' => 'required',
            'should_store_webhook' => 'required|in:yes,no',
            'contract_id' => 'required|exists:e_signature_contracts,id'
        ]);

        if ($validated->fails()) {
            return ApiRes::validationError($validated);
        }
        $isTest = $arrayPram['is_test'];
        $apiUrl = config('system.e_sign_base_url') . '/contracts';

        $reqBody = '{
              "template_id": "' . DecryptHelper::decryptdata($arrayPram['template_id']) . '",
              "custom_webhook_url": "' . env('APP_URL') . 'api/contract-signed",
              "test": "' . $isTest . '",
              "title": "' . $arrayPram['contract_title'] . '",
              "locale": "en",
              "token": "' . DecryptHelper::decryptdata(config('services.esign.secret_token')) . '",
              "metadata": {
                "should_store_webhook": "' . $arrayPram['should_store_webhook'] . '",
                "contract_id": "' . $arrayPram['contract_id'] . '"
              },
              "assigned_user_email": "' . $arrayPram['agent_email'] . '",
              "signers": [
                {
                  "name": "' . $arrayPram['client_name'] . '",
                  "email": "' . $arrayPram['client_email'] . '",
                  "mobile": "' . $arrayPram['client_phone'] . '",
                  "auto_sign": "no",
                  "signature_request_delivery_method": "email",
                  "signed_document_delivery_method": "email",
                  "required_identification_methods": ["email"]
                }
              ],
              "placeholder_fields": [
                  {
                      "api_key": "date",
                      "value": "' . Carbon::now()->format("d F Y") . '"
                  },
                  {
                      "api_key": "client_name",
                      "value": "' . ucfirst($arrayPram['client_name']) . '"
                  }
              ],
              "emails": {
                "cc_email_addresses": ["' . $arrayPram['agent_email'] . '"],
                "reply_to": "' . $arrayPram['reply_to_email'] . '"
              },
              "custom_branding": {
                "company_name": "' . $arrayPram['brand_name'] . '",
                "logo_url": "' . str_replace("http://127.0.0.1:8000/", "", $arrayPram['brand_logo']) . '"
              }
            }';

        try {
            $headers = [];
            $response = Http::withBody($reqBody, 'application/json')
                ->withOptions([
                    'headers' => $headers
                ])
                ->post($apiUrl);

            $resp = $response->json();

            if (!empty(env("E_CONTRACT_DELETE")) && !empty($resp["status"]) && $resp["status"] === "queued") {
                $eContractDel = new ESignService();
                $resp = $eContractDel->esignTemplateRemove($resp["data"]["contract"]["id"]);
            }
            return ApiRes::success("Queued Success", 200, $response->json(), true);

        } catch (\Exception $e) {
            return ApiRes::fail("Failed to execute code", 501, [$e->getMessage() . 'on line:' . $e->getLine()], true);
        }

    }

    public static function copyAndEditContract($arrayPram)
    {
        $validated = Validator::make($arrayPram, [
            'contract_id' => 'required|exists:e_signature_contracts,id',
        ]);
        if ($validated->fails()) {
            return ApiRes::validationError($validated);
        }

        $contract = ESignContract::with('template', 'invoice.projectMilestonesActive', 'invoice.lead', 'invoice.lead.brand', 'invoice.currencyRelation')->find($arrayPram['contract_id']);


        $newTemplateName = "(" . $contract->invoice->lead->name . ") ";

        $apiUrl = 'https://esignatures.io/api/templates/' . $contract->template->template_id . '/copy?token=' . DecryptHelper::decryptdata(config('services.esign.secret_token'));


        $placeholderFieldsDynamic = '';

        foreach ($contract->placeholder_fields as $key => $value) {
            $placeholderFieldsDynamic .= '{
                  "api_key": "' . $key . '",
                  "value": "' . $value . '"
                },';
        }

        $milestones = '';
        $projectMilestones = $contract->invoice->projectMilestones;
        $totalMilestones = count($projectMilestones);
        $totalAmount = 0;
        $services = [];

        foreach ($projectMilestones as $index => $milestone) {
            $services[] = $milestone->milestone_title;
            $currentDate = Carbon::now();
            $endDate = Carbon::parse($milestone->end_date)->format("Y-m-d H:i");
            $monthDifference = $currentDate->diffInMonths($endDate) . " Month(s)";

            if ($monthDifference == "0 Month(s)")
                $monthDifference = $currentDate->diffInDays($endDate) . " Day(s)";


            $milestones .= '[
                {"text": "' . $milestone->milestone_no . '"},
                {"text": "' . $milestone->milestone_title . '"},
                {"text": "' . $milestone->milestone_description . '"},
                {"text": "' . $milestone->amount . '"},
                {"text": "' . $monthDifference . '"},
                {"text": "' . Carbon::parse($milestone->end_date)->format('F j, Y') . '"}
            ]';
            $totalAmount += $milestone->amount;

            // Check if it's not the last element
            if ($index !== $totalMilestones - 1) {
                $milestones .= ',';
            }
        }
        $paidAmount = $contract->invoice->amount;
        $currency = $contract->invoice->currencyRelation->sign;
        $remainingAmount = $totalAmount - $paidAmount;
        $percentageRefund = '';
        $oldPer = 0;
        foreach ($projectMilestones as $index => $milestone) {
            $percentageRefund .= ($milestone->percentage + $oldPer) . ' percent deduction out of the total payment made,  if the refund is claimed at Phase ' . getOrdinalNumber($milestone->milestone_no) . ' of the annexure A; ';
            $oldPer += $milestone->percentage;
        }


        $conditionalMilestone = '';
        if ($milestones != '') {
            $conditionalMilestone .= '

             {
                  "api_key": "refund_list",
                  "document_elements": [
                      {
                        "type": "text_normal",
                        "text": "' . $percentageRefund . '"
                      }
                  ]
             },
                {
                  "api_key": "milestones",
                  "document_elements": [
                      {
                        "type": "table",
                        "table_column_styles": [
                          {"align": "center"},
                          {"align": "left"},
                          {"align": "left"},
                          {"align": "left"},
                          {"align": "left"},
                          {"align": "center"}
                        ],
                        "table_cells": [
                          [
                            {"text": "Phase No", "styles": ["bold"]},
                            {"text": "Title", "styles": ["bold"]},
                            {"text": "Description", "styles": ["bold"]},
                            {"text": "Phase Amount", "styles": ["bold"]},
                            {"text": "Project Completion Period", "styles": ["bold"]},
                            {"text": "Date", "styles": ["bold"]}
                          ],
                          ' . $milestones . '

                        ]
                      },

                      {
                        "type": "text_header_three",
                        "text": "Total Amount: ' . $totalAmount . '"
                      },
                      {
                        "type": "text_header_three",
                        "text": "Paid Amount: ' . $paidAmount . '"
                      },
                      {
                        "type": "text_header_three",
                        "text": "Remaining Amount: ' . $remainingAmount . '"
                      }
                    ]

                    }
                    ';
        }

        if ($conditionalMilestone == "") {
            $lastCommaPosition = strrpos($placeholderFieldsDynamic, ',');
            $placeholderFieldsDynamic = substr($placeholderFieldsDynamic, 0, $lastCommaPosition) . substr($placeholderFieldsDynamic, $lastCommaPosition + 1);
        }

        $parrentId = Invoice::whereHas("esignContractTemplate", function ($q) {
            $q->where('template_type', 1);
        })->where('lead_id', $contract->invoice->lead->id)->whereHas('payment')->first();
        if ($parrentId) {
            $parrentId = $parrentId->custom_invoice_id;
        }

        $contractForAnnexture = Invoice::whereHas("esignContractTemplate", function ($q) {
            $q->where('template_type', 3);
        })->where('lead_id', $contract->invoice->lead->id)->whereHas('payment')->count();

        if ($contract->template->template_type == 3) {
            $contractForAnnexture += 1;
        }
        $contractForAnnexture += 1;
        if ($contractForAnnexture <= 26) {
            $annexure = chr($contractForAnnexture + 64);
        } else {
            $annexure = $contractForAnnexture;
        }
        $hr = "_______________________________________________________________________________________________________________________________________";

        $reqBody = '{
              "title": "' . $newTemplateName . '",
              "placeholder_fields": [
                {
                  "api_key": "primary_id",
                  "value": "' . $parrentId . '"
                },
                 {
                  "api_key": "hr",
                  "value": "' . $hr . '"
                },
                {
                  "api_key": "invoice_date",
                  "value": "' . Carbon::parse($contract->invoice->created_at)->format('F j, Y') . '"
                },
                {
                  "api_key": "service_titles",
                  "value": "' . implode(",", $services) . '"
                },
                 {
                  "api_key": "brand_name",
                  "value": "' . ucfirst($contract->invoice->lead->brand->brand_name) . '"
                },
                {
                  "api_key": "custom_invoice_id",
                  "value": "' . $contract->invoice->custom_invoice_id . '"
                },
                {
                  "api_key": "agent_email",
                  "value": "' . $contract->agent_email . '"
                },
                {
                  "api_key": "client_email",
                  "value": "' . $contract->invoice->lead->email . '"
                },
                {
                  "api_key": "currency",
                  "value": "' . $currency . '"
                },
                {
                  "api_key": "paid_amount",
                  "value": "' . $paidAmount . '"
                },
                {
                  "api_key": "annexture",
                  "value": "' . $annexure . '"
                },
                ' . $placeholderFieldsDynamic . '

                ' . $conditionalMilestone . '
                    ]
                  }
                ';


        $headers = [];
        $response = Http::withBody($reqBody, 'application/json')
            ->withOptions([
                'headers' => $headers
            ])
            ->post($apiUrl);
        $resp = $response->json();

        if (!empty(env("E_CONTRACT_DELETE")) && !empty($resp["status"]) && $resp["status"] === "created") {
            $eContractDel = new ESignService();
            $resp = $eContractDel->esignTemplateRemove($resp["data"]["template_id"]);
        }
        return $resp;
    }


    public
    static function sendDemoContractToAgent($lead, $contractOld)
    {
        $brand = $lead->load('brand')->brand;
        $invoice = $contractOld->load('invoice')->invoice;
        $template = $contractOld->load("template")->template;

        $isSecure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';

        $protocol = $isSecure ? 'https://' : 'http://';
        $domain = $protocol . $_SERVER['HTTP_HOST'];
        try {
            $contract = self::copyAndEditContract(['contract_id' => $contractOld->id]);
            if ($contract['status'] == 'created') {
                $newTemplateId = $contract['data']['template_id'];

                $invoice->contract_template_id = $newTemplateId;
                $invoice->save();
                self::sendContract([
                    'client_name' => $lead->name,
                    'client_email' => $contractOld->agent_email,
                    'agent_email' => $contractOld->agent_email,
                    'reply_to_email' => $contractOld->agent_email,
                    'brand_name' => $brand->brand_name,
                    'client_phone' => $lead->phone ? $lead->phone : "",
                    'brand_logo' => $domain . '/' . $brand->brand_logo,
                    'template_id' => DecryptHelper::encryptdata($newTemplateId),
                    'is_test' => 'yes',
                    'contract_title' => '(' . $lead->name . ') ' . $template->template_name,
                    "should_store_webhook" => "no",
                    "contract_id" => $contractOld->id
                ]);
                return true;
            }
            return false;
        } catch (\Exception $e) {

            return false;
        }
    }

    public
    static function sendContractToClient($invoice)
    {
        Log::create([
            'log_name' => 'payment_journey_log',
            'description' => 'sending contract to client of invoice id:   ' . $invoice->id,
            'causer_type' => 'App\Models\Invoice',
            'causer_id' => $invoice->id,
            'properties' => json_encode($invoice),
            'auth_id' => null,
        ]);
        try {

            $lead = $invoice->load('lead')->lead;
            $brand = $lead->load('brand')->brand;
            $contract = $invoice->load('esignContract')->esignContract;

            if (!$contract) {
                return true;
            }
            $contractTemplate = $contract->load('template')->template;

            $isSecure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
            $protocol = $isSecure ? 'https://' : 'http://';
            $domain = $protocol . $_SERVER['HTTP_HOST'];
            $contractSend = self::sendContract([
                'client_name' => $lead->name,
                'client_email' => $lead->email,
                'agent_email' => $contract->agent_email,
                'reply_to_email' => $contract->agent_email,
                'brand_name' => $brand->brand_name,
                'client_phone' => $lead->phone,
                'brand_logo' => $domain . '/' . $brand->brand_logo,
                'template_id' => DecryptHelper::encryptdata($invoice->contract_template_id),
                'is_test' => config('services.esign.mode') == "live" ? "no" : 'yes',
                'contract_title' => '(' . $lead->name . ') ' . $contractTemplate->template_name,
                "should_store_webhook" => "yes",
                "contract_id" => $contract->id
            ]);

            self::deleteTemplateAfterSendingContract($invoice);
            \App\Models\Log::create([
                'log_name' => 'payment_journey_log',
                'description' => 'success sending contract to client of invoice id:   ' . $invoice->id,
                'causer_type' => 'App\Models\Invoice',
                'causer_id' => $invoice->id,
                'properties' => json_encode($invoice),
                'auth_id' => null,
            ]);

            return true;
        } catch (\Exception $e) {
            return false;
        }
    }


    private static function deleteTemplateAfterSendingContract(Invoice $invoice)
    {
        try {
            $eContractDel = new ESignService();
            $resp = $eContractDel->esignTemplateRemove($invoice->contract_template_id);
            \App\Models\Log::create([
                'log_name' => 'esignature_template_delete',
                'description' => 'success delete contract template of id:' . $invoice->contract_template_id,
                'causer_type' => 'App\Models\Invoice',
                'causer_id' => $invoice->id,
                'properties' => json_encode($resp),
                'auth_id' => null,
            ]);
        } catch (Exception $e) {

        }
    }

    public
    function getContract($contractId)
    {
        $response = Http::get('https://esignatures.io/api/contracts/' . $contractId, [
            'token' => DecryptHelper::decryptdata(config('services.esign.secret_token')),
        ]);

        if ($response->successful()) {
            return $response->json();
        } else {
            // Handle the request failure
        }
    }
}
