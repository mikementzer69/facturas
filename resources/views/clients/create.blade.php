@extends('layouts.app')

@section('title', 'Nuevo Cliente · Facturación Electrónica SV')
@section('header', 'Registrar Nuevo Cliente')
@section('subheader', 'Ingresa los datos fiscales del receptor según normativa de El Salvador')

@section('content')
    <form method="POST" action="{{ route('clients.store') }}" class="bg-white rounded-xl border border-slate-200 p-6 shadow-xs space-y-6">
        @csrf
        @include('clients._form')

        <div class="pt-4 border-t border-slate-200 flex items-center justify-end gap-3">
            <a href="{{ route('clients.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-medium">
                Cancelar
            </a>
            <button type="submit" class="px-5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
                Guardar Cliente
            </button>
        </div>
    </form>
@endsection
