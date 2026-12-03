<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\IssuerSetting;
use App\Services\DteService;
use App\Services\ElSalvadorCatalogs;
use App\Services\Mh\DteMailService;
use App\Services\Mh\MhTransmissionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'tipo_dte', 'estado', 'client_id', 'desde', 'hasta']);

        $invoices = Invoice::with('client')
            ->when(! empty($filters['q']), function ($query) use ($filters) {
                $q = trim($filters['q']);
                $query->where(function ($sub) use ($q) {
                    $sub->where('numero_control', 'like', "%{$q}%")
                        ->orWhere('codigo_generacion', 'like', "%{$q}%")
                        ->orWhere('sello_recibido', 'like', "%{$q}%")
                        ->orWhereHas('client', fn ($c) => $c->where('nombre', 'like', "%{$q}%"));
                });
            })
            ->when(! empty($filters['tipo_dte']), fn ($q) => $q->where('tipo_dte', $filters['tipo_dte']))
            ->when(! empty($filters['estado']), fn ($q) => $q->where('estado', $filters['estado']))
            ->when(! empty($filters['client_id']), fn ($q) => $q->where('client_id', $filters['client_id']))
            ->when(! empty($filters['desde']), fn ($q) => $q->whereDate('fec_emi', '>=', $filters['desde']))
            ->when(! empty($filters['hasta']), fn ($q) => $q->whereDate('fec_emi', '<=', $filters['hasta']))
            ->orderByDesc('fec_emi')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $clients = Client::orderBy('nombre')->get(['id', 'nombre', 'num_documento']);
        $tiposDte = ElSalvadorCatalogs::tiposDte();

        return view('invoices.index', compact('invoices', 'clients', 'tiposDte', 'filters'));
    }

    public function create(Request $request): View
    {
        $tipoDte = $request->get('tipo_dte', '01');
        if (! array_key_exists($tipoDte, ElSalvadorCatalogs::tiposDte())) {
            $tipoDte = '01';
        }

        $issuer = IssuerSetting::current();
        $clients = Client::orderBy('nombre')->get();
        $numeroControlSugerido = DteService::generarNumeroControl($tipoDte, $issuer);
        $codigoGeneracionSugerido = DteService::generarCodigoGeneracion();

        return view('invoices.create', array_merge([
            'issuer' => $issuer,
            'clients' => $clients,
            'tipoDteInicial' => $tipoDte,
            'numeroControlSugerido' => $numeroControlSugerido,
            'codigoGeneracionSugerido' => $codigoGeneracionSugerido,
            'clientIdInicial' => $request->get('client_id'),
        ], $this->formCatalogs()));
    }

    public function nextControlNumber(Request $request): JsonResponse
    {
        $tipoDte = (string) $request->get('tipo_dte', '01');
        if (! array_key_exists($tipoDte, ElSalvadorCatalogs::tiposDte())) {
            $tipoDte = '01';
        }

        return response()->json([
            'numero_control' => DteService::generarNumeroControl($tipoDte),
        ]);
    }

    public function store(Request $request, MhTransmissionService $transmission): RedirectResponse
    {
        $validated = $this->validateInvoice($request);
        $client = Client::findOrFail($validated['client_id']);

        if ($validated['tipo_dte'] === '03' && empty($client->nrc)) {
            return back()
                ->withErrors(['client_id' => 'Para emitir un Comprobante de Crédito Fiscal (CCF 03), el cliente debe tener un NRC registrado.'])
                ->withInput();
        }

        $issuer = IssuerSetting::current();
        $calculo = DteService::calcularTotales(
            $validated['tipo_dte'],
            $validated['items'],
            $request->boolean('aplicar_retencion_iva'),
            $request->boolean('aplicar_retencion_renta')
        );

        $invoice = DB::transaction(function () use ($validated, $calculo, $issuer, $request) {
            $invoice = Invoice::create(array_merge([
                'client_id' => $validated['client_id'],
                'user_id' => $request->user()?->id,
                'tipo_dte' => $validated['tipo_dte'],
                'codigo_generacion' => strtoupper(($validated['codigo_generacion'] ?? null) ?: DteService::generarCodigoGeneracion()),
                'numero_control' => strtoupper(($validated['numero_control'] ?? null) ?: DteService::generarNumeroControl($validated['tipo_dte'], $issuer)),
                'sello_recibido' => ($validated['sello_recibido'] ?? null) ?: null,
                'ambiente' => ($validated['ambiente'] ?? null) ?: $issuer->ambiente,
                'tipo_modelo' => $validated['tipo_modelo'] ?? 1,
                'tipo_operacion' => $validated['tipo_operacion'] ?? 1,
                'fec_emi' => $validated['fec_emi'],
                'hor_emi' => $validated['hor_emi'],
                'tipo_moneda' => 'USD',
                'doc_relacionado_tipo' => ($validated['doc_relacionado_tipo'] ?? null) ?: null,
                'doc_relacionado_numero' => ($validated['doc_relacionado_numero'] ?? null) ?: null,
                'doc_relacionado_fecha' => ($validated['doc_relacionado_fecha'] ?? null) ?: null,
                'condicion_operacion' => $validated['condicion_operacion'],
                'forma_pago' => $validated['forma_pago'],
                'estado' => ! empty($validated['sello_recibido']) ? 'Transmitido' : ($validated['estado'] ?? 'Pendiente'),
                'estado_mh' => ! empty($validated['sello_recibido']) ? 'PROCESADO' : 'PENDIENTE',
                'observaciones' => ($validated['observaciones'] ?? null) ?: null,
            ], $calculo['resumen']));

            foreach ($calculo['items'] as $itemData) {
                $invoice->items()->create($itemData);
            }

            return $invoice;
        });

        if ($request->boolean('transmitir_mh')) {
            try {
                $resultado = $transmission->firmarYTransmitir($invoice, $issuer);
                if ($resultado['ok'] ?? false) {
                    return redirect()
                        ->route('invoices.show', $invoice)
                        ->with('success', "DTE {$invoice->numero_control} TRANSMITIDO y PROCESADO por Hacienda. Sello: {$resultado['selloRecibido']}");
                }

                $obs = ! empty($resultado['observaciones']) ? ' — ' . implode(' | ', $resultado['observaciones']) : '';

                return redirect()
                    ->route('invoices.show', $invoice)
                    ->with('error', "Comprobante guardado, pero Hacienda respondió [{$resultado['estado']}]: {$resultado['descripcionMsg']}{$obs}");
            } catch (\Throwable $e) {
                return redirect()
                    ->route('invoices.show', $invoice)
                    ->with('error', "Comprobante guardado como PENDIENTE, pero no se pudo enviar a Hacienda: {$e->getMessage()}");
            }
        }

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', "Comprobante {$invoice->numero_control} guardado localmente (PENDIENTE de transmisión a Hacienda).");
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load(['client', 'items']);
        $issuer = IssuerSetting::current();
        $qrDataUri = DteService::generarQrDataUri($invoice);
        $urlConsulta = DteService::urlConsultaPublica($invoice);
        $logoDataUri = DteService::logoDataUri();

        return view('invoices.show', compact('invoice', 'issuer', 'qrDataUri', 'urlConsulta', 'logoDataUri'));
    }

    public function edit(Invoice $invoice): View
    {
        $invoice->load(['client', 'items']);
        $issuer = IssuerSetting::current();
        $clients = Client::orderBy('nombre')->get();

        return view('invoices.edit', array_merge([
            'invoice' => $invoice,
            'issuer' => $issuer,
            'clients' => $clients,
        ], $this->formCatalogs()));
    }

    public function update(Request $request, Invoice $invoice): RedirectResponse
    {
        $validated = $this->validateInvoice($request, $invoice->id);
        $client = Client::findOrFail($validated['client_id']);

        if ($validated['tipo_dte'] === '03' && empty($client->nrc)) {
            return back()
                ->withErrors(['client_id' => 'Para un Comprobante de Crédito Fiscal (CCF 03), el cliente debe tener un NRC registrado.'])
                ->withInput();
        }

        $calculo = DteService::calcularTotales(
            $validated['tipo_dte'],
            $validated['items'],
            $request->boolean('aplicar_retencion_iva'),
            $request->boolean('aplicar_retencion_renta')
        );

        DB::transaction(function () use ($invoice, $validated, $calculo) {
            $invoice->update(array_merge([
                'client_id' => $validated['client_id'],
                'tipo_dte' => $validated['tipo_dte'],
                'codigo_generacion' => strtoupper($validated['codigo_generacion']),
                'numero_control' => strtoupper($validated['numero_control']),
                'sello_recibido' => ($validated['sello_recibido'] ?? null) ?: null,
                'ambiente' => $validated['ambiente'],
                'tipo_modelo' => $validated['tipo_modelo'] ?? 1,
                'tipo_operacion' => $validated['tipo_operacion'] ?? 1,
                'fec_emi' => $validated['fec_emi'],
                'hor_emi' => $validated['hor_emi'],
                'doc_relacionado_tipo' => ($validated['doc_relacionado_tipo'] ?? null) ?: null,
                'doc_relacionado_numero' => ($validated['doc_relacionado_numero'] ?? null) ?: null,
                'doc_relacionado_fecha' => ($validated['doc_relacionado_fecha'] ?? null) ?: null,
                'condicion_operacion' => $validated['condicion_operacion'],
                'forma_pago' => $validated['forma_pago'],
                'estado' => $validated['estado'],
                'observaciones' => ($validated['observaciones'] ?? null) ?: null,
            ], $calculo['resumen']));

            $invoice->items()->delete();
            foreach ($calculo['items'] as $itemData) {
                $invoice->items()->create($itemData);
            }
        });

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('success', "Comprobante {$invoice->numero_control} actualizado correctamente.");
    }

    public function updateStatus(Request $request, Invoice $invoice): RedirectResponse
    {
        $request->validate([
            'estado' => ['required', 'in:Pendiente,Transmitido,Emitido,Pagado,Anulado'],
        ]);

        $invoice->update(['estado' => $request->estado]);

        return back()->with('success', "Estado del comprobante actualizado a \"{$invoice->fresh()->estado_label}\".");
    }

    public function transmit(Invoice $invoice, MhTransmissionService $transmission): RedirectResponse
    {
        if ($invoice->estado_mh === 'PROCESADO' && ! empty($invoice->sello_recibido)) {
            return back()->with('success', "Este comprobante ya fue PROCESADO por Hacienda (Sello: {$invoice->sello_recibido}).");
        }

        try {
            $resultado = $transmission->firmarYTransmitir($invoice);
            if ($resultado['ok'] ?? false) {
                return back()->with('success', "DTE TRANSMITIDO y PROCESADO por Hacienda. Sello de Recepción: {$resultado['selloRecibido']}");
            }

            $obs = ! empty($resultado['observaciones']) ? ' — ' . implode(' | ', $resultado['observaciones']) : '';

            return back()->with('error', "Hacienda respondió [{$resultado['estado']}]: {$resultado['descripcionMsg']}{$obs}");
        } catch (\Throwable $e) {
            return back()->with('error', 'Error al firmar o transmitir a Hacienda: ' . $e->getMessage());
        }
    }

    public function consultMh(Invoice $invoice, MhTransmissionService $transmission): RedirectResponse
    {
        try {
            $data = $transmission->consultarEstadoDte($invoice);
            if (! $data) {
                return back()->with('error', 'No se obtuvo respuesta de Hacienda al consultar el DTE.');
            }

            $estado = $data['estado'] ?? 'SIN ESTADO';
            $sello = $data['selloRecibido'] ?? 'N/A';

            return back()->with('success', "Consulta Hacienda: Estado [{$estado}] · Sello: {$sello}");
        } catch (\Throwable $e) {
            return back()->with('error', 'Error consultando en Hacienda: ' . $e->getMessage());
        }
    }

    public function sendEmail(Request $request, Invoice $invoice, DteMailService $mailService): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:150'],
        ], [
            'email.required' => 'Ingresa el correo electrónico del destinatario.',
            'email.email' => 'Ingresa un correo electrónico válido.',
        ]);

        try {
            $mailService->enviarComprobante($invoice, $validated['email']);

            return back()->with('success', "Comprobante (PDF + JSON) enviado correctamente a {$validated['email']}.");
        } catch (\Throwable $e) {
            return back()->with('error', 'No se pudo enviar el correo: ' . $e->getMessage());
        }
    }

    public function destroy(Invoice $invoice): RedirectResponse
    {
        $num = $invoice->numero_control;
        $invoice->delete();

        return redirect()
            ->route('invoices.index')
            ->with('success', "Comprobante {$num} eliminado correctamente.");
    }

    public function pdf(Invoice $invoice): Response
    {
        $invoice->load(['client', 'items']);
        $issuer = IssuerSetting::current();
        $qrDataUri = DteService::generarQrDataUri($invoice);
        $logoDataUri = DteService::logoDataUri();

        $pdf = Pdf::loadView('invoices.pdf', compact('invoice', 'issuer', 'qrDataUri', 'logoDataUri'))
            ->setPaper('letter', 'portrait');

        $filename = $invoice->numero_control . '.pdf';

        return $pdf->download($filename);
    }

    public function json(Invoice $invoice): Response
    {
        $dte = DteService::construirJsonDte($invoice);
        $json = json_encode($dte, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return response($json, 200, [
            'Content-Type' => 'application/json; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $invoice->codigo_generacion . '.json"',
        ]);
    }

    private function validateInvoice(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'tipo_dte' => ['required', 'in:' . implode(',', array_keys(ElSalvadorCatalogs::tiposDte()))],
            'codigo_generacion' => [
                'required',
                'string',
                'size:36',
                Rule::unique('invoices', 'codigo_generacion')->ignore($ignoreId),
            ],
            'numero_control' => [
                'required',
                'string',
                'max:31',
                Rule::unique('invoices', 'numero_control')->ignore($ignoreId),
            ],
            'sello_recibido' => ['nullable', 'string', 'max:100'],
            'ambiente' => ['required', 'in:00,01'],
            'tipo_modelo' => ['nullable', 'in:1,2'],
            'tipo_operacion' => ['nullable', 'in:1,2'],
            'fec_emi' => ['required', 'date'],
            'hor_emi' => ['required', 'string', 'max:8'],
            'doc_relacionado_tipo' => ['nullable', 'string', 'max:2'],
            'doc_relacionado_numero' => ['nullable', 'string', 'max:36'],
            'doc_relacionado_fecha' => ['nullable', 'date'],
            'condicion_operacion' => ['required', 'in:1,2,3'],
            'forma_pago' => ['required', 'in:' . implode(',', array_keys(ElSalvadorCatalogs::formasPago()))],
            'estado' => ['required', 'in:Pendiente,Transmitido,Emitido,Pagado,Anulado'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.descripcion' => ['required', 'string', 'max:1000'],
            'items.*.cantidad' => ['required', 'numeric', 'gt:0'],
            'items.*.precio_uni' => ['required', 'numeric', 'gte:0'],
            'items.*.monto_descu' => ['nullable', 'numeric', 'gte:0'],
            'items.*.tipo_item' => ['required', 'in:1,2,3'],
            'items.*.uni_medida' => ['required', 'string', 'max:4'],
            'items.*.tipo_venta' => ['required', 'in:gravada,exenta,no_sujeta'],
            'items.*.codigo' => ['nullable', 'string', 'max:25'],
        ], [
            'client_id.required' => 'Debes seleccionar un cliente.',
            'items.required' => 'Agrega al menos un ítem al comprobante.',
            'items.*.descripcion.required' => 'La descripción del ítem es obligatoria.',
            'items.*.cantidad.gt' => 'La cantidad debe ser mayor que 0.',
            'numero_control.unique' => 'Ese Número de Control ya está registrado.',
            'codigo_generacion.unique' => 'Ese Código de Generación ya está registrado.',
        ]);
    }

    private function formCatalogs(): array
    {
        return [
            'tiposDte' => ElSalvadorCatalogs::tiposDte(),
            'tiposItem' => ElSalvadorCatalogs::tiposItem(),
            'unidadesMedida' => ElSalvadorCatalogs::unidadesMedida(),
            'condicionesOperacion' => ElSalvadorCatalogs::condicionesOperacion(),
            'formasPago' => ElSalvadorCatalogs::formasPago(),
            'ambientes' => ElSalvadorCatalogs::ambientes(),
        ];
    }
}
