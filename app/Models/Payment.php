<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Database\Factories\PaymentFactory;

#[UseFactory(PaymentFactory::class)]

class Payment extends Model
{
    use HasFactory;
    protected $fillable = [
        'amount',
        'status',
        'transaction_id',
        'idempotency_key',
        'user_id',
        'card_id'
    ];


    public function card(){
        return $this->belongsTo(Card::class);
    }
    public function user(){
        $this->belongsTo(User::class);
    }
}
