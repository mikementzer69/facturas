@extends('layouts.app')

@section('title', 'Panel Principal · Facturación Electrónica SV')
@section('header', 'Panel Principal')
@section('subheader', 'Resumen mensual de facturación · Emisor: ' . ($issuer->nombre_comercial ?: $issuer->nombre))

@section('header_actions')
    <a href="{{ route('clients.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-sm font-medium">
        + Nuevo Cliente
    </a>
    <a href="{{ route('invoices.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-sm">
        + Digitar Comprobante
    </a>
@endsection

@section('content')
    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Facturado este mes</div>
            <div class="mt-2 text-2xl font-bold text-slate-900">${{ number_format($totalMes, 2) }}</div>
            <div class="mt-1 text-xs text-slate-500">{{ $cantidadMes }} comprobante(s) activos</div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">IVA 13% del mes</div>
            <div class="mt-2 text-2xl font-bold text-blue-700">${{ number_format($ivaMes, 2) }}</div>
            <div class="mt-1 text-xs text-slate-500">Acumulado en DTE del mes</div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pendientes de cobro</div>
            <div class="mt-2 text-2xl font-bold text-amber-600">{{ $pendientes }}</div>
            <div class="mt-1 text-xs text-slate-500">En estado "Emitido"</div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Clientes registrados</div>
            <div class="mt-2 text-2xl font-bold text-emerald-700">{{ $totalClientes }}</div>
            <div class="mt-1 text-xs text-slate-500">
                <a href="{{ route('clients.index') }}" class="text-blue-600 hover:underline">Ver directorio →</a>
            </div>
        </div>
    </div>

    {{-- Accesos rápidos por tipo de DTE --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        @foreach (\App\Services\ElSalvadorCatalogs::tiposDte() as $codigo => $info)
            @php $stat = $porTipo->get($codigo); @endphp
            <div class="bg-white rounded-xl border border-slate-200 p-4 flex items-center justify-between">
                <div>
                    <span class="inline-block text-xs font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-700">DTE {{ $codigo }}</span>
                    <div class="font-semibold text-sm text-slate-900 mt-1">{{ $info['nombre'] }}</div>
                    <div class="text-xs text-slate-500 mt-0.5">
                        {{ $stat->cantidad ?? 0 }} este mes · ${{ number_format($stat->total ?? 0, 2) }}
                    </div>
                </div>
                <a href="{{ route('invoices.create', ['tipo_dte' => $codigo]) }}"
                   class="text-xs font-semibold text-blue-600 hover:text-blue-800 bg-blue-50 hover:bg-blue-100 px-2.5 py-1.5 rounded-lg">
                    + Crear
                </a>
            </div>
        @endforeach
    </div>

    {{-- Últimos comprobantes --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="font-semibold text-slate-900">Últimos Comprobantes Digitados</h2>
            <a href="{{ route('invoices.index') }}" class="text-sm text-blue-600 hover:underline font-medium">Ver todos →</a>
        </div>

        @if ($recientes->isEmpty())
            <div class="p-8 text-center text-slate-500 text-sm">
                Aún no hay comprobantes registrados.
                <a href="{{ route('invoices.create') }}" class="text-blue-600 font-semibold hover:underline">Digita tu primer comprobante</a>.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                        <tr>
                            <th class="px-5 py-3">Fecha</th>
                            <th class="px-5 py-3">Tipo</th>
                            <th class="px-5 py-3">N° Control</th>
                            <th class="px-5 py-3">Cliente</th>
                            <th class="px-5 py-3 text-right">Total</th>
                            <th class="px-5 py-3">Estado</th>
                            <th class="px-5 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($recientes as $inv)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 whitespace-nowrap">{{ $inv->fec_emi->format('d/m/Y') }}</td>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 text-xs font-semibold rounded bg-indigo-50 text-indigo-700">
                                        {{ $inv->tipo_dte }} · {{ $inv->tipo_dte_nombre }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 font-mono text-xs text-slate-700 whitespace-nowrap">{{ $inv->numero_control }}</td>
                                <td class="px-5 py-3 font-medium text-slate-900">{{ $inv->client->nombre }}</td>
                                <td class="px-5 py-3 text-right font-semibold">${{ number_format($inv->total_pagar, 2) }}</td>
                                <td class="px-5 py-3">
                                    @php
                                        $badge = match($inv->estado) {
                                            'Pagado' => 'bg-emerald-100 text-emerald-800',
                                            'Anulado' => 'bg-rose-100 text-rose-800',
                                            default => 'bg-amber-100 text-amber-800',
                                        };
                                    @endphp
                                    <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $badge }}">{{ $inv->estado }}</span>
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap space-x-2">
                                    <a href="{{ route('invoices.show', $inv) }}" class="text-blue-600 hover:underline font-medium">Ver</a>
                                    <a href="{{ route('invoices.pdf', $inv) }}" class="text-rose-600 hover:underline font-semibold">PDF</a>
                                    <a href="{{ route('invoices.json', $inv) }}" class="text-indigo-600 hover:underline font-semibold">JSON</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
