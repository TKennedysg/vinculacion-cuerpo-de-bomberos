<?php

namespace App\Http\Controllers;

use App\Models\Comprobante;
use App\Services\ComprobantePdfService;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class ComprobantePdfController extends Controller
{
    public function __invoke(Comprobante $comprobante, ComprobantePdfService $pdfService): Response
    {
        Gate::authorize('view', $comprobante);

        return $pdfService->descargar($comprobante);
    }
}
