<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceAddOn extends Model
{
    protected $fillable = ['invoice_id', 'name', 'quantity', 'unit_price'];

    protected $casts = ['quantity' => 'integer', 'unit_price' => 'decimal:2'];

    protected $appends = ['total'];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function getTotalAttribute(): float
    {
        return (int) $this->quantity * (float) $this->unit_price;
    }
}
