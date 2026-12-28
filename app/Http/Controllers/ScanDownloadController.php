<?php

namespace App\Http\Controllers;

use App\Queries\Inventory\FindScanDownload;
use App\Support\Actor\ResolveActor;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Downloads a scan script or the workbook as this release ships them.
 */
class ScanDownloadController extends Controller
{
    public function __invoke(string $file, FindScanDownload $find, ResolveActor $resolve): BinaryFileResponse
    {
        return response()->download($find->handle($resolve->current(), $file), FindScanDownload::downloadName($file));
    }
}
