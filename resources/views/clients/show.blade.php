@extends('layouts.app')

@section('title', $client->nombre . ' · Clientes')
@section('header', $client->nombre)
@section('subheader', $client->tipo_documento_nombre . ': ' . $client->num_documento . ($client->nrc ? ' · NRC: ' . $client->nrc : ''))

@section('header_actions')
    <a href="{{ route('clients.edit', $client) }}" class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-sm font-medium">
        Editar
    </a>
    <a href="{{ route('invoices.create', ['client_id' => $client->id]) }}" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold">
        + Nuevo Comprobante
    </a>
@endsection

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-xs space-y-3 text-sm">
            <h2 class="font-semibold text-slate-900 border-b border-slate-100 pb-2">Datos Fiscales</h2>
            <div><span class="text-slate-500">Nombre Comercial:</span> <span class="font-medium">{{ $client->nombre_comercial ?: '—' }}</span></div>
            <div><span class="text-slate-500">{{ $client->tipo_documento_nombre }}:</span> <span class="font-mono font-medium">{{ $client->num_documento }}</span></div>
            <div><span class="text-slate-500">NRC:</span> <span class="font-mono font-medium">{{ $client->nrc ?: 'No registrado' }}</span></div>
            <div><span class="text-slate-500">Actividad:</span> <span class="font-medium">{{ $client->cod_actividad ? $client->cod_actividad . ' - ' . $client->desc_actividad : '—' }}</span></div>
            <div><span class="text-slate-500">Dirección:</span> <span class="font-medium">{{ $client->direccion_completa }}</span></div>
            <div><span class="text-slate-500">Teléfono:</span> <span class="font-medium">{{ $client->telefono ?: '—' }}</span></div>
            <div><span class="text-slate-500">Correo:</span> <span class="font-medium">{{ $client->correo ?: '—' }}</span></div>
            @if ($client->notas)
                <div class="pt-2 border-t border-slate-100">
                    <div class="text-slate-500 text-xs mb-1">Notas:</div>
                    <p class="text-slate-700">{{ $client->notas }}</p>
                </div>
            @endif
        </div>

        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 font-semibold text-slate-900">
                Historial de Comprobantes ({{ $client->invoices->count() }})
            </div>
            @if ($client->invoices->isEmpty())
                <div class="p-8 text-center text-slate-500 text-sm">Este cliente aún no tiene comprobantes registrados.</div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                            <tr>
                                <th class="px-4 py-3">Fecha</th>
                                <th class="px-4 py-3">Tipo</th>
                                <th class="px-4 py-3">N° Control</th>
                                <th class="px-4 py-3 text-right">Total</th>
                                <th class="px-4 py-3">Estado</th>
                                <th class="px-4 py-3 text-right">Ver</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($client->invoices as $inv)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3">{{ $inv->fec_emi->format('d/m/Y') }}</td>
                                    <td class="px-4 py-3">{{ $inv->tipo_dte }} · {{ $inv->tipo_dte_nombre }}</td>
                                    <td class="px-4 py-3 font-mono text-xs">{{ $inv->numero_control }}</td>
                                    <td class="px-4 py-3 text-right font-semibold">${{ number_format($inv->total_pagar, 2) }}</td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $inv->estado_badge_class }}">{{ $inv->estado_label }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-right space-x-2">
                                        <a href="{{ route('invoices.show', $inv) }}" class="text-blue-600 hover:underline">Abrir</a>
                                        <a href="{{ route('invoices.pdf', $inv) }}" class="text-slate-600 hover:underline">PDF</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
