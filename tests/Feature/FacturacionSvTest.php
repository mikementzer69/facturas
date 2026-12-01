<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\IssuerSetting;
use App\Models\User;
use App\Services\DteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FacturacionSvTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'name' => 'Administrador',
            'email' => 'admin@facturas.sv',
            'password' => Hash::make('admin1234'),
        ]);

        IssuerSetting::current();
    }

    public function test_guest_is_redirected_to_login_and_can_authenticate(): void
    {
        $this->get('/')->assertRedirect('/login');

        $this->post('/login', [
            'email' => 'admin@facturas.sv',
            'password' => 'admin1234',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($this->user);
        $this->get('/')->assertOk()->assertSee('Panel Principal');
    }

    public function test_can_create_client_and_issue_factura_01_with_iva_incluido_and_pdf_json(): void
    {
        $this->actingAs($this->user);

        $this->post(route('clients.store'), [
            'tipo_documento' => '13',
            'num_documento' => '01234567-8',
            'nombre' => 'María Elena López',
            'departamento' => '06',
            'municipio' => '14',
            'complemento_direccion' => 'Col. Escalón, San Salvador',
            'correo' => 'maria@ejemplo.sv',
        ])->assertRedirect(route('clients.index'));

        $client = Client::firstOrFail();

        $numeroControl = DteService::generarNumeroControl('01');
        $codigoGen = DteService::generarCodigoGeneracion();

        $response = $this->post(route('invoices.store'), [
            'client_id' => $client->id,
            'tipo_dte' => '01',
            'codigo_generacion' => $codigoGen,
            'numero_control' => $numeroControl,
            'ambiente' => '00',
            'fec_emi' => '2026-12-01',
            'hor_emi' => '11:30:00',
            'condicion_operacion' => 1,
            'forma_pago' => '01',
            'estado' => 'Emitido',
            'items' => [
                [
                    'tipo_item' => 2,
                    'uni_medida' => '59',
                    'descripcion' => 'Consultoría de sistemas',
                    'cantidad' => 1,
                    'precio_uni' => 113.00,
                    'monto_descu' => 0,
                    'tipo_venta' => 'gravada',
                ],
            ],
        ]);

        $invoice = Invoice::firstOrFail();
        $response->assertRedirect(route('invoices.show', $invoice));

        $this->assertEquals(31, strlen($invoice->numero_control));
        $this->assertEquals('113.00', $invoice->total_gravada);
        $this->assertEquals('13.00', $invoice->total_iva);
        $this->assertEquals('113.00', $invoice->total_pagar);
        $this->assertEquals('CIENTO TRECE CON 00/100 DÓLARES', $invoice->total_letras);

        // Descarga PDF
        $pdfRes = $this->get(route('invoices.pdf', $invoice));
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));

        // Descarga JSON DTE
        $jsonRes = $this->get(route('invoices.json', $invoice));
        $jsonRes->assertOk();
        $payload = json_decode($jsonRes->getContent(), true);
        $this->assertEquals('01', $payload['identificacion']['tipoDte']);
        $this->assertEquals($codigoGen, $payload['identificacion']['codigoGeneracion']);
        $this->assertEquals(113.0, $payload['resumen']['totalPagar']);
    }

    public function test_ccf_03_requires_nrc_and_adds_iva_13_percent(): void
    {
        $this->actingAs($this->user);

        $clientSinNrc = Client::create([
            'tipo_documento' => '13',
            'num_documento' => '09876543-2',
            'nombre' => 'Cliente Sin NRC',
            'departamento' => '06',
            'municipio' => '14',
        ]);

        $this->post(route('invoices.store'), [
            'client_id' => $clientSinNrc->id,
            'tipo_dte' => '03',
            'codigo_generacion' => DteService::generarCodigoGeneracion(),
            'numero_control' => DteService::generarNumeroControl('03'),
            'ambiente' => '00',
            'fec_emi' => '2026-12-01',
            'hor_emi' => '12:00:00',
            'condicion_operacion' => 1,
            'forma_pago' => '05',
            'estado' => 'Pagado',
            'items' => [[
                'tipo_item' => 2,
                'uni_medida' => '59',
                'descripcion' => 'Desarrollo web',
                'cantidad' => 1,
                'precio_uni' => 100.00,
                'monto_descu' => 0,
                'tipo_venta' => 'gravada',
            ]],
        ])->assertSessionHasErrors('client_id');

        $clientConNrc = Client::create([
            'tipo_documento' => '36',
            'num_documento' => '0614-120390-101-2',
            'nrc' => '245678-9',
            'nombre' => 'Tech El Salvador S.A. de C.V.',
            'departamento' => '06',
            'municipio' => '14',
        ]);

        $this->post(route('invoices.store'), [
            'client_id' => $clientConNrc->id,
            'tipo_dte' => '03',
            'codigo_generacion' => DteService::generarCodigoGeneracion(),
            'numero_control' => DteService::generarNumeroControl('03'),
            'ambiente' => '00',
            'fec_emi' => '2026-12-01',
            'hor_emi' => '12:05:00',
            'condicion_operacion' => 1,
            'forma_pago' => '05',
            'estado' => 'Pagado',
            'items' => [[
                'tipo_item' => 2,
                'uni_medida' => '59',
                'descripcion' => 'Desarrollo web',
                'cantidad' => 1,
                'precio_uni' => 100.00,
                'monto_descu' => 0,
                'tipo_venta' => 'gravada',
            ]],
        ])->assertRedirect();

        $ccf = Invoice::where('tipo_dte', '03')->firstOrFail();
        $this->assertEquals('100.00', $ccf->total_gravada);
        $this->assertEquals('13.00', $ccf->total_iva);
        $this->assertEquals('113.00', $ccf->total_pagar);
    }

    public function test_fse_14_calculates_zero_iva_and_10_percent_renta_retention(): void
    {
        $calculo = DteService::calcularTotales('14', [
            [
                'descripcion' => 'Servicio de mantenimiento',
                'cantidad' => 1,
                'precio_uni' => 200.00,
                'monto_descu' => 0,
                'tipo_venta' => 'gravada',
            ],
        ], false, true);

        $this->assertEquals(0.0, $calculo['resumen']['total_iva']);
        $this->assertEquals(20.0, $calculo['resumen']['rete_renta']);
        $this->assertEquals(180.0, $calculo['resumen']['total_pagar']);
        $this->assertEquals('CIENTO OCHENTA CON 00/100 DÓLARES', $calculo['resumen']['total_letras']);
    }
}
