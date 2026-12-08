<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankMutation extends Model
{
    protected $fillable = [
        'type',
        'amount',
        'description',
        'transaction_date',
        'invoice_id',
        'raw_payload',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}
