<?php

namespace App\Http\Controllers\Api;

use App\Enum\BankruptTypeEnum;
use App\Enum\LocaleEnum;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;

class GenericController extends Controller
{
    public function apiPrefixRoute(Request $request)
    {
        return successResponse(
            [
                'application' =>  [config('app.name') . ' application is LIVE'],
                'time' => Carbon::now($request->timezone)->format('Y-m-d h:i:s'),
                'timezone' => $request->timezone ?? config('app.timezone')


            ],
            'The APIs are live. You can now access them through the integrated application.',
            200
        );
    }

    public function bankruptTypes(Request $request)
    {
        $data = [];
        foreach (BankruptTypeEnum::cases() as $case) {
            $data[] = [
                'id' => $case->value,
                'name' => $case->label(),
            ];
        }

        return successResponse(
            $data,
            'Bankrupt types retrieved successfully',
            200
        );
    }
}
