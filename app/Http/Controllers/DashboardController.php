<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\IssuerSetting;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $inicioMes = now()->startOfMonth()->toDateString();
        $finMes = now()->endOfMonth()->toDateString();

        $facturasMes = Invoice::whereBetween('fec_emi', [$inicioMes, $finMes])
            ->where('estado', '!=', 'Anulado');

        $totalMes = (clone $facturasMes)->sum('total_pagar');
        $ivaMes = (clone $facturasMes)->sum('total_iva');
        $cantidadMes = (clone $facturasMes)->count();
        $pendientes = Invoice::where('estado', '!=', 'Anulado')
            ->where(function ($q) {
                $q->whereNull('estado_mh')->orWhere('estado_mh', '!=', 'PROCESADO');
            })
            ->count();
        $totalClientes = Client::count();

        $porTipo = Invoice::whereBetween('fec_emi', [$inicioMes, $finMes])
            ->where('estado', '!=', 'Anulado')
            ->selectRaw('tipo_dte, COUNT(*) as cantidad, SUM(total_pagar) as total')
            ->groupBy('tipo_dte')
            ->get()
            ->keyBy('tipo_dte');

        $recientes = Invoice::with('client')
            ->orderByDesc('fec_emi')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $issuer = IssuerSetting::current();

        return view('dashboard', compact(
            'totalMes',
            'ivaMes',
            'cantidadMes',
            'pendientes',
            'totalClientes',
            'porTipo',
            'recientes',
            'issuer'
        ));
    }
}
