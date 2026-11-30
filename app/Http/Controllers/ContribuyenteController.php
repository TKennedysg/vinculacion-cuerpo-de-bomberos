<?php

namespace App\Http\Controllers;

use App\Models\Contribuyente;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class ContribuyenteController extends Controller
{
    public function ficha(Contribuyente $contribuyente): Response
    {
        Gate::authorize('view', $contribuyente);
        $contribuyente->load(['establecimientos', 'predios']);

        return Pdf::loadView('pdf.contribuyente', [
            'contribuyente' => $contribuyente,
        ])->stream("ficha-contribuyente-{$contribuyente->id}.pdf");
    }
}
