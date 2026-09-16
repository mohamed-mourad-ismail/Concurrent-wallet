<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'amount',
        'status',
        'transaction_id',
        'idempotency_key',
        'user_id',
        'card_id'
    ];


    public function cards(){
        return $this->hasMany(Card::class);
    }
    public function user(){
        $this->belongsTo(User::class);
    }
}
