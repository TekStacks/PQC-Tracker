<?php

namespace App\Http\Controllers;

use App\Actions\Audit\ExportAuditLog;
use App\Actions\Inventory\ExportItems;
use App\Actions\Inventory\ExportVendors;
use App\Actions\Questionnaires\ExportQuestionnaires;
use App\Queries\Audit\AuditFilter;
use App\Queries\Inventory\ItemFilter;
use App\Support\Actor\ResolveActor;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * Downloads the items, the vendors, the questionnaire rounds and the audit log as CSV files named for today.
 */
class ExportController extends Controller
{
    /**
     * The items the query string's filter asks for, as the items list reads it.
     */
    public function items(Request $request, ExportItems $export, ResolveActor $resolve): Response
    {
        return $this->download($export->handle($resolve->current(), ItemFilter::fromArray($request->query())), 'items');
    }

    public function vendors(ExportVendors $export, ResolveActor $resolve): Response
    {
        return $this->download($export->handle($resolve->current()), 'vendors');
    }

    public function questionnaires(ExportQuestionnaires $export, ResolveActor $resolve): Response
    {
        return $this->download($export->handle($resolve->current()), 'questionnaires');
    }

    /**
     * The audit entries the query string's filter asks for, as the Audit log page reads it.
     */
    public function auditLog(Request $request, ExportAuditLog $export, ResolveActor $resolve): Response
    {
        return $this->download($export->handle($resolve->current(), AuditFilter::fromArray($request->query())), 'audit-log');
    }

    private function download(string $csv, string $kind): Response
    {
        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $kind.'-'.today()->toDateString().'.csv'),
        ]);
    }
}
