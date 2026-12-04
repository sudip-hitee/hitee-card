<?php

namespace App\Http\Controllers\Api\Integration;

use App\Http\Controllers\Controller;
use App\Services\Fleet\FleetLocationSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FleetPositionController extends Controller
{
    public function store(Request $request, FleetLocationSync $sync): JsonResponse
    {
        return apiResponse(true, 'Fleet position processed', $sync->ingestWebhook($request->all()));
    }
}
