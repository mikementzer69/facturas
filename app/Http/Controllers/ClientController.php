<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Services\ElSalvadorCatalogs;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->get('q', ''));

        $clients = Client::withCount('invoices')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('nombre', 'like', "%{$search}%")
                        ->orWhere('nombre_comercial', 'like', "%{$search}%")
                        ->orWhere('num_documento', 'like', "%{$search}%")
                        ->orWhere('nrc', 'like', "%{$search}%")
                        ->orWhere('correo', 'like', "%{$search}%");
                });
            })
            ->orderBy('nombre')
            ->paginate(15)
            ->withQueryString();

        return view('clients.index', compact('clients', 'search'));
    }

    public function create(): View
    {
        return view('clients.create', $this->catalogData());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateClient($request);
        $client = Client::create($data);

        return redirect()
            ->route('clients.index')
            ->with('success', "Cliente \"{$client->nombre}\" registrado correctamente.");
    }

    public function show(Client $client): View
    {
        $client->load(['invoices' => fn ($q) => $q->orderByDesc('fec_emi')->orderByDesc('id')]);

        return view('clients.show', compact('client'));
    }

    public function edit(Client $client): View
    {
        return view('clients.edit', array_merge(['client' => $client], $this->catalogData()));
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $data = $this->validateClient($request);
        $client->update($data);

        return redirect()
            ->route('clients.index')
            ->with('success', "Cliente \"{$client->nombre}\" actualizado correctamente.");
    }

    public function destroy(Client $client): RedirectResponse
    {
        if ($client->invoices()->exists()) {
            return back()->with('error', 'No se puede eliminar este cliente porque ya tiene comprobantes registrados.');
        }

        $nombre = $client->nombre;
        $client->delete();

        return redirect()
            ->route('clients.index')
            ->with('success', "Cliente \"{$nombre}\" eliminado correctamente.");
    }

    private function validateClient(Request $request): array
    {
        return $request->validate([
            'tipo_documento' => ['required', 'string', 'in:' . implode(',', array_keys(ElSalvadorCatalogs::tiposDocumento()))],
            'num_documento' => ['required', 'string', 'max:30'],
            'nrc' => ['nullable', 'string', 'max:20'],
            'nombre' => ['required', 'string', 'max:250'],
            'nombre_comercial' => ['nullable', 'string', 'max:150'],
            'cod_actividad' => ['nullable', 'string', 'max:10'],
            'desc_actividad' => ['nullable', 'string', 'max:150'],
            'departamento' => ['required', 'string', 'in:' . implode(',', array_keys(ElSalvadorCatalogs::departamentos()))],
            'municipio' => ['required', 'string', 'max:4'],
            'distrito' => ['nullable', 'string', 'max:4'],
            'complemento_direccion' => ['nullable', 'string', 'max:200'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'correo' => ['nullable', 'email', 'max:100'],
            'notas' => ['nullable', 'string', 'max:1000'],
        ], [
            'nombre.required' => 'El nombre o razón social es obligatorio.',
            'num_documento.required' => 'El número de documento (DUI/NIT) es obligatorio.',
            'correo.email' => 'El correo electrónico no tiene un formato válido.',
        ]);
    }

    private function catalogData(): array
    {
        return [
            'tiposDocumento' => ElSalvadorCatalogs::tiposDocumento(),
            'departamentos' => ElSalvadorCatalogs::departamentos(),
            'municipios' => ElSalvadorCatalogs::municipios(),
            'territorioV2' => \App\Services\CatalogoTerritorialV2::paraFrontend(),
            'actividades' => ElSalvadorCatalogs::actividadesFrecuentes(),
        ];
    }
}
