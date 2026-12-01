@extends('layouts.app')

@section('title', 'Editar ' . $invoice->numero_control . ' · Facturación Electrónica SV')
@section('header', 'Editar Comprobante')
@section('subheader', $invoice->numero_control)

@section('content')
    <form method="POST" action="{{ route('invoices.update', $invoice) }}" class="space-y-6">
        @csrf
        @method('PUT')
        @include('invoices._form', ['invoice' => $invoice])

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('invoices.show', $invoice) }}" class="px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-sm font-medium">
                Cancelar
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
                Guardar Cambios
            </button>
        </div>
    </form>
@endsection
