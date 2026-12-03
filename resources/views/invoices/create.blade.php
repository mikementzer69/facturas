@extends('layouts.app')

@section('title', 'Nuevo Comprobante DTE · Facturación Electrónica SV')
@section('header', 'Digitar Nuevo Comprobante (DTE)')
@section('subheader', 'Completa los datos del comprobante con cálculo automático de IVA 13% según normativa de El Salvador')

@section('content')
    <form method="POST" action="{{ route('invoices.store') }}" class="space-y-6">
        @csrf
        @include('invoices._form')

        <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-4">
            <label class="inline-flex items-center gap-2.5 text-sm font-medium text-slate-800 cursor-pointer">
                <input type="checkbox" id="transmitir_mh" name="transmitir_mh" value="1" checked
                       class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                <span>Firmar con certificado (.crt) y transmitir en vivo a Ministerio de Hacienda al guardar</span>
            </label>

            <div class="flex items-center gap-3">
                <a href="{{ route('invoices.index') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-sm font-medium">
                    Cancelar
                </a>
                <button type="submit" id="submit-dte-btn" class="px-6 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
                    Guardar y Transmitir a Hacienda
                </button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    const txCheck = document.getElementById('transmitir_mh');
    const submitBtn = document.getElementById('submit-dte-btn');
    txCheck?.addEventListener('change', () => {
        if (txCheck.checked) {
            submitBtn.textContent = 'Guardar y Transmitir a Hacienda';
            submitBtn.classList.remove('bg-blue-600', 'hover:bg-blue-700');
            submitBtn.classList.add('bg-emerald-600', 'hover:bg-emerald-700');
        } else {
            submitBtn.textContent = 'Guardar Comprobante Localmente';
            submitBtn.classList.remove('bg-emerald-600', 'hover:bg-emerald-700');
            submitBtn.classList.add('bg-blue-600', 'hover:bg-blue-700');
        }
    });
</script>
@endpush
