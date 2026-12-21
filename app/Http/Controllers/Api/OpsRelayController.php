<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;

/**
 * Pass-through to the Prime Axis Operator worker for the owner's PC, whose
 * connection can't reach workers.dev. Forwards three fixed paths only; the
 * worker does the auth check. Nothing is stored or logged here.
 */
class OpsRelayController extends Controller
{
    public function __invoke(Request $request, string $path): Response
    {
        $url = rtrim(config('services.ops_worker.url'), '/') . '/' . $path;
        $http = Http::timeout(15)->connectTimeout(5)->withHeaders(array_filter([
            'Authorization' => $request->header('Authorization'),
            'User-Agent' => 'LSA-OpsRelay',
        ]));

        try {
            $res = $request->isMethod('post')
                ? $http->withBody($request->getContent(), $request->header('Content-Type', 'application/json'))->post($url)
                : $http->get($url);
        } catch (ConnectionException) {
            return response('{"error":"worker unreachable"}', 504, ['Content-Type' => 'application/json']);
        }

        return response($res->body(), $res->status(), [
            'Content-Type' => $res->header('Content-Type') ?: 'application/json',
            'Cache-Control' => 'no-store',
        ]);
    }
}
