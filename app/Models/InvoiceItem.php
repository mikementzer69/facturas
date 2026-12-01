<?php

namespace App\Models;

use App\Services\ElSalvadorCatalogs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    protected $fillable = [
        'invoice_id',
        'num_item',
        'tipo_item',
        'codigo',
        'uni_medida',
        'descripcion',
        'cantidad',
        'precio_uni',
        'monto_descu',
        'tipo_venta',
        'venta_no_suj',
        'venta_exenta',
        'venta_gravada',
        'iva_item',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:4',
            'precio_uni' => 'decimal:4',
            'monto_descu' => 'decimal:2',
            'venta_no_suj' => 'decimal:2',
            'venta_exenta' => 'decimal:2',
            'venta_gravada' => 'decimal:2',
            'iva_item' => 'decimal:2',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function getUnidadNombreAttribute(): string
    {
        return ElSalvadorCatalogs::unidadesMedida()[$this->uni_medida] ?? 'Unidad';
    }
}
