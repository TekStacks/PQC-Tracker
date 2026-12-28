<?php

namespace App\Http\Controllers\Api;

use App\Actions\Findings\IngestFindings;
use App\Http\Controllers\Controller;
use App\Support\Actor\ResolveActor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Takes a scan script's rows and answers with what became of them. The body is JSON, optionally after a UTF-8 BOM.
 */
class FindingsController extends Controller
{
    public function store(Request $request, IngestFindings $ingest, ResolveActor $resolve): JsonResponse
    {
        abort_if(! $request->secure(), 403, 'Post findings over HTTPS.');

        $body = $request->getContent();
        $max = (int) config('findings.max_bytes');

        if (strlen($body) > $max) {
            throw ValidationException::withMessages(['body' => 'The body is over '.round($max / 1024 / 1024).' MB.']);
        }

        $rows = json_decode(str_starts_with($body, "\u{FEFF}") ? substr($body, 3) : $body, true);

        return response()->json($ingest->handle($resolve->current(), $rows, $request->header('X-Batch-Id') ?: null)->toArray(), 202);
    }
}
