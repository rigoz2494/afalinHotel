<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCallbackRequestRequest;
use App\Http\Resources\CurrencyResource;
use App\Services\CallbackRequestService;
use App\Services\CurrencyService;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PricingController extends Controller
{
    public function quote(Request $request, CallbackRequestService $callbacks): JsonResponse
    {
        $rules = (new StoreCallbackRequestRequest)->rules();
        $data = $request->validate([
            'currency' => $rules['currency'],
            'check_in' => ['required', ...$rules['check_in']],
            'check_out' => ['required', ...$rules['check_out']],
            'rooms' => ['required', ...$rules['rooms']],
            'rooms.*.room_id' => $rules['rooms.*.room_id'],
            'rooms.*.period' => $rules['rooms.*.period'],
            'rooms.*.quantity' => $rules['rooms.*.quantity'],
        ]);

        return response()->json(['total' => $callbacks->quote(array_values($data['rooms']), $data['currency'] ?? null, $data['check_in'], $data['check_out'])]);
    }

    public function index(PricingService $pricing, CurrencyService $currencies): JsonResponse
    {
        $table = $pricing->table();

        return response()->json([
            // Rows are already plain, computed arrays (see PricingService),
            // not Eloquent models, so there is no resource to wrap them with.
            'data' => $table['rows'],
            'columns' => $table['columns'],
            'currencies' => CurrencyResource::collection($currencies->selectable())->resolve(),
        ]);
    }
}
