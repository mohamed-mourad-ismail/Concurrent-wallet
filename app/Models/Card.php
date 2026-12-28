<?php

namespace App\Models;

use Database\Factories\CardFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
#[UseFactory(CardFactory::class)]
class Card extends Model
{
    use HasFactory;
    protected $fillable = [
        'last_four',
        'token',
        'exp_month',
        'exp_year',
        'user_id'
    ];

    public function user(){
        return $this->belongsTo(User::class);
    }

    public function payment(){
        return $this->hasMany(Payment::class);
    }
}
