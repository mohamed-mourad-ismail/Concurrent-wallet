<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'ID' => $this->id,
            'Amount' => $this->amount,
            'Status' => $this->status,
            'Transaction ID' => $this->transaction_id,
            'Idempotency Key' => $this->idempotency_key,
            'User ID' => $this->user_id,
            'Card ID' => $this->card_id,
        ];
    }
}
