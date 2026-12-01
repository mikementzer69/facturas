@extends('layouts.app')

@section('title', 'Clientes · Facturación Electrónica SV')
@section('header', 'Clientes (Receptores)')
@section('subheader', 'Directorio de clientes con datos fiscales de El Salvador (DUI, NIT, NRC)')

@section('header_actions')
    <a href="{{ route('clients.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-sm">
        + Nuevo Cliente
    </a>
@endsection

@section('content')
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('clients.index') }}" class="flex items-center gap-2 flex-1 max-w-md">
                <input type="text" name="q" value="{{ $search }}" placeholder="Buscar por nombre, DUI, NIT, NRC o correo..."
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none">
                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium cursor-pointer">
                    Buscar
                </button>
                @if ($search !== '')
                    <a href="{{ route('clients.index') }}" class="px-3 py-2 rounded-lg border border-slate-300 text-slate-600 text-sm hover:bg-slate-50">
                        Limpiar
                    </a>
                @endif
            </form>
            <div class="text-xs text-slate-500">
                Total: <span class="font-semibold text-slate-700">{{ $clients->total() }}</span> cliente(s)
            </div>
        </div>

        @if ($clients->isEmpty())
            <div class="p-10 text-center text-slate-500 text-sm">
                No se encontraron clientes.
                <a href="{{ route('clients.create') }}" class="text-blue-600 font-semibold hover:underline">Registrar el primero</a>.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                        <tr>
                            <th class="px-5 py-3">Nombre / Razón Social</th>
                            <th class="px-5 py-3">Documento</th>
                            <th class="px-5 py-3">NRC</th>
                            <th class="px-5 py-3">Contacto</th>
                            <th class="px-5 py-3 text-center">Comprobantes</th>
                            <th class="px-5 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($clients as $client)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <a href="{{ route('clients.show', $client) }}" class="font-semibold text-slate-900 hover:text-blue-600">
                                        {{ $client->nombre }}
                                    </a>
                                    @if ($client->nombre_comercial)
                                        <div class="text-xs text-slate-500">{{ $client->nombre_comercial }}</div>
                                    @endif
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <span class="text-xs font-semibold text-slate-500">{{ $client->tipo_documento_nombre }}:</span>
                                    <span class="font-mono text-xs text-slate-800">{{ $client->num_documento }}</span>
                                </td>
                                <td class="px-5 py-3 font-mono text-xs">
                                    @if ($client->nrc)
                                        <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-semibold">{{ $client->nrc }}</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-600">
                                    <div>{{ $client->correo ?: '—' }}</div>
                                    <div>{{ $client->telefono ?: '' }}</div>
                                </td>
                                <td class="px-5 py-3 text-center">
                                    <span class="inline-flex items-center justify-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                        {{ $client->invoices_count }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap space-x-2">
                                    <a href="{{ route('invoices.create', ['client_id' => $client->id]) }}" class="text-emerald-700 hover:underline font-medium">Facturar</a>
                                    <a href="{{ route('clients.edit', $client) }}" class="text-blue-600 hover:underline font-medium">Editar</a>
                                    @if ($client->invoices_count === 0)
                                        <form method="POST" action="{{ route('clients.destroy', $client) }}" class="inline" onsubmit="return confirm('¿Eliminar este cliente?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-600 hover:underline cursor-pointer">Eliminar</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($clients->hasPages())
                <div class="p-4 border-t border-slate-200">
                    {{ $clients->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
