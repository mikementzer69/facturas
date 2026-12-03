<?php

namespace App\Models;

use App\Services\ElSalvadorCatalogs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $fillable = [
        'client_id',
        'user_id',
        'tipo_dte',
        'codigo_generacion',
        'numero_control',
        'sello_recibido',
        'fh_procesamiento',
        'observaciones_mh',
        'respuesta_mh',
        'jws_firmado',
        'dte_json',
        'ambiente',
        'tipo_modelo',
        'tipo_operacion',
        'fec_emi',
        'hor_emi',
        'tipo_moneda',
        'doc_relacionado_tipo',
        'doc_relacionado_numero',
        'doc_relacionado_fecha',
        'condicion_operacion',
        'forma_pago',
        'plazo',
        'periodo',
        'total_no_suj',
        'total_exenta',
        'total_gravada',
        'sub_total_ventas',
        'descu_no_suj',
        'descu_exenta',
        'descu_gravada',
        'total_descu',
        'sub_total',
        'total_iva',
        'iva_rete1',
        'rete_renta',
        'monto_total_operacion',
        'total_pagar',
        'total_letras',
        'estado',
        'estado_mh',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fec_emi' => 'date',
            'doc_relacionado_fecha' => 'date',
            'observaciones_mh' => 'array',
            'respuesta_mh' => 'array',
            'total_no_suj' => 'decimal:2',
            'total_exenta' => 'decimal:2',
            'total_gravada' => 'decimal:2',
            'sub_total_ventas' => 'decimal:2',
            'total_descu' => 'decimal:2',
            'sub_total' => 'decimal:2',
            'total_iva' => 'decimal:2',
            'iva_rete1' => 'decimal:2',
            'rete_renta' => 'decimal:2',
            'monto_total_operacion' => 'decimal:2',
            'total_pagar' => 'decimal:2',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('num_item');
    }

    public function getTipoDteNombreAttribute(): string
    {
        return ElSalvadorCatalogs::nombreTipoDte($this->tipo_dte);
    }

    public function getTipoDteNombreLargoAttribute(): string
    {
        return ElSalvadorCatalogs::tiposDte()[$this->tipo_dte]['nombre_largo'] ?? $this->tipo_dte;
    }

    public function getCondicionNombreAttribute(): string
    {
        return ElSalvadorCatalogs::condicionesOperacion()[$this->condicion_operacion] ?? 'Contado';
    }

    public function getFormaPagoNombreAttribute(): string
    {
        return ElSalvadorCatalogs::formasPago()[$this->forma_pago] ?? $this->forma_pago;
    }

    public function getEstadoLabelAttribute(): string
    {
        if ($this->estado === 'Anulado') {
            return 'Anulado';
        }
        if ($this->estado === 'Pagado') {
            return 'Pagado';
        }
        if ($this->estado_mh === 'PROCESADO' || $this->estado === 'Transmitido') {
            return 'Transmitido';
        }
        if ($this->estado_mh === 'RECHAZADO') {
            return 'Rechazado MH';
        }

        return 'Pendiente de transmitir';
    }

    public function getEstadoBadgeClassAttribute(): string
    {
        return match ($this->estado_label) {
            'Transmitido' => 'bg-blue-100 text-blue-800',
            'Pagado' => 'bg-emerald-100 text-emerald-800',
            'Anulado', 'Rechazado MH' => 'bg-rose-100 text-rose-800',
            default => 'bg-amber-100 text-amber-800',
        };
    }
}
