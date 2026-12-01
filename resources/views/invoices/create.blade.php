@extends('layouts.app')

@section('title', 'Nuevo Comprobante DTE · Facturación Electrónica SV')
@section('header', 'Digitar Nuevo Comprobante (DTE)')
@section('subheader', 'Completa los datos del comprobante con cálculo automático de IVA 13% según normativa de El Salvador')

@section('content')
    <form method="POST" action="{{ route('invoices.store') }}" class="space-y-6">
        @csrf
        @include('invoices._form')

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('invoices.index') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-sm font-medium">
                Cancelar
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
                Guardar Comprobante DTE
            </button>
        </div>
    </form>
@endsection
