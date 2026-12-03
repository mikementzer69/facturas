@extends('layouts.app')

@section('title', 'Comprobantes DTE · Facturación Electrónica SV')
@section('header', 'Comprobantes Electrónicos (DTE)')
@section('subheader', 'Listado, filtros, descarga PDF y JSON conforme a normativa de El Salvador')

@section('header_actions')
    <a href="{{ route('invoices.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-sm">
        + Digitar Comprobante
    </a>
@endsection

@section('content')
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <form method="GET" action="{{ route('invoices.index') }}" class="p-4 border-b border-slate-200 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="N° Control, UUID, sello o cliente..."
                   class="lg:col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 outline-none">

            <select name="tipo_dte" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 outline-none">
                <option value="">Todos los DTE</option>
                @foreach ($tiposDte as $cod => $info)
                    <option value="{{ $cod }}" @selected(($filters['tipo_dte'] ?? '') === $cod)>{{ $cod }} - {{ $info['nombre'] }}</option>
                @endforeach
            </select>

            <select name="estado" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 outline-none">
                <option value="">Todos los estados</option>
                @foreach (['Emitido', 'Pagado', 'Anulado'] as $est)
                    <option value="{{ $est }}" @selected(($filters['estado'] ?? '') === $est)>{{ $est }}</option>
                @endforeach
            </select>

            <input type="date" name="desde" value="{{ $filters['desde'] ?? '' }}" title="Desde"
                   class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 outline-none">

            <div class="flex gap-2">
                <input type="date" name="hasta" value="{{ $filters['hasta'] ?? '' }}" title="Hasta"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 outline-none">
                <button type="submit" class="px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium cursor-pointer">
                    Filtrar
                </button>
            </div>
        </form>

        @if ($invoices->isEmpty())
            <div class="p-10 text-center text-slate-500 text-sm">
                No hay comprobantes que coincidan con los filtros.
                <a href="{{ route('invoices.create') }}" class="text-blue-600 font-semibold hover:underline">Digitar un comprobante</a>.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                        <tr>
                            <th class="px-4 py-3">Fecha</th>
                            <th class="px-4 py-3">Tipo DTE</th>
                            <th class="px-4 py-3">N° Control</th>
                            <th class="px-4 py-3">Cliente</th>
                            <th class="px-4 py-3 text-right">IVA 13%</th>
                            <th class="px-4 py-3 text-right">Total Pagar</th>
                            <th class="px-4 py-3">Hacienda (MH)</th>
                            <th class="px-4 py-3">Estado</th>
                            <th class="px-4 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($invoices as $inv)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 whitespace-nowrap">{{ $inv->fec_emi->format('d/m/Y') }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 text-xs font-semibold rounded bg-indigo-50 text-indigo-700">
                                        {{ $inv->tipo_dte }} · {{ $inv->tipo_dte_nombre }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-700 whitespace-nowrap">
                                    <a href="{{ route('invoices.show', $inv) }}" class="hover:text-blue-600 hover:underline">{{ $inv->numero_control }}</a>
                                </td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $inv->client->nombre }}</td>
                                <td class="px-4 py-3 text-right text-slate-600">${{ number_format($inv->total_iva, 2) }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-slate-900">${{ number_format($inv->total_pagar, 2) }}</td>
                                <td class="px-4 py-3">
                                    @php
                                        $mhEst = $inv->estado_mh ?: 'PENDIENTE';
                                        $mhCls = match($mhEst) {
                                            'PROCESADO' => 'bg-emerald-100 text-emerald-800',
                                            'RECHAZADO' => 'bg-rose-100 text-rose-800',
                                            'CONTINGENCIA' => 'bg-orange-100 text-orange-800',
                                            default => 'bg-slate-100 text-slate-600',
                                        };
                                    @endphp
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $mhCls }}">{{ $mhEst }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    @php
                                        $badge = match($inv->estado) {
                                            'Pagado' => 'bg-emerald-100 text-emerald-800',
                                            'Anulado' => 'bg-rose-100 text-rose-800',
                                            default => 'bg-amber-100 text-amber-800',
                                        };
                                    @endphp
                                    <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $badge }}">{{ $inv->estado }}</span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                    <a href="{{ route('invoices.show', $inv) }}" class="text-blue-600 hover:underline font-medium">Ver</a>
                                    <a href="{{ route('invoices.pdf', $inv) }}" class="text-rose-600 hover:underline font-semibold">PDF</a>
                                    <a href="{{ route('invoices.json', $inv) }}" class="text-indigo-600 hover:underline font-semibold">JSON</a>
                                    <a href="{{ route('invoices.edit', $inv) }}" class="text-slate-600 hover:underline">Editar</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($invoices->hasPages())
                <div class="p-4 border-t border-slate-200">
                    {{ $invoices->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
