<?php

namespace App\Http\Controllers;

use App\Models\SolarSetting;
use App\Scopes\CompanyScope;
use App\Services\MetaLeadService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MetaLeadWebhookController extends Controller
{
    public function verify(Request $request)
    {
        $mode = $request->query('hub_mode') ?: $request->query('hub.mode');
        $token = $request->query('hub_verify_token') ?: $request->query('hub.verify_token');
        $challenge = $request->query('hub_challenge') ?: $request->query('hub.challenge');

        $validToken = SolarSetting::withoutGlobalScope(CompanyScope::class)
            ->where('meta_lead_enabled', true)
            ->where('meta_verify_token', $token)
            ->exists();

        if ($mode === 'subscribe' && $validToken) {
            return response($challenge, Response::HTTP_OK);
        }

        return response('Invalid verify token', Response::HTTP_FORBIDDEN);
    }

    public function receive(Request $request, MetaLeadService $service)
    {
        $service->handleWebhookPayload($request->all());

        return response('EVENT_RECEIVED', Response::HTTP_OK);
    }
}
