<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CardResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // return parent::toArray($request);'
        return [
            'ID' => $this->id,
            'Last Four Digits' => $this->last_four,
            'Token' => $this->token,
            'Exp Month' => $this->exp_month,
            'Exp Year' => $this->exp_year,
            'User ID' => $this->user_id,
        ];
    }
}
