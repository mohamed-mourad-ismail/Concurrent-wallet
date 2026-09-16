<?php

namespace App\Http\Controllers;

use App\Http\Requests\CardRequest;
use App\Http\Resources\CardResource;
use App\Models\Card;
use Illuminate\Http\Request;

use function PHPUnit\Framework\stringContains;

class CardController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    public function store(CardRequest $request)
    {
        $user_id = $request->user()->id;
        $validated = $request->validated();
        $lastFour = substr($validated['card_number'], -4);
        $expmonth = str_pad($validated['exp_month'], 2, '0', STR_PAD_LEFT);
        $expyear = (string)$validated['exp_year'];
        if (strlen($expyear) === 2) {
            $expyear = '20' . $expyear;
        }
        $card = Card::create([
            'last_four' => $lastFour,
            'token' => $validated['token'],
            'exp_month' => $expmonth,
            'exp_year' => $expyear,
            'user_id' => $user_id,
        ]);
        return response()->json([
            'message' => 'Card created successfully',
            'card' => new CardResource($card),
        ], 201);
    }
    /**
     * Display the specified resource.
     */
    public function show()
    {
        $cards = auth()->user()->cards()->get();
        return response()->json([
            'message' => 'Cards retrieved successfully',
            'cards' => CardResource::collection($cards),
        ], 200);
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(CardRequest $request, $id)
    {
        $validated = $request->validated();
        $card = $request->user()->cards()->find($id);
        if (!$card) {
            return response()->json([
                'message' => 'Card not found',
            ], 404);
        }
        $lastFour = substr($validated['card_number'], -4);
        $expmonth = str_pad($validated['exp_month'], 2, '0', STR_PAD_LEFT);
        $expyear = (string)$validated['exp_year'];
        if (strlen($expyear) === 2) {
            $expyear = '20' . $expyear;
        }
        $card->update([
            'last_four' => $lastFour,
            'exp_month' => $expmonth,
            'exp_year' => $expyear,
        ]);
        return response()->json([
            'message' => 'Card updated successfully',
            'card' => new CardResource($card),
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $card = auth()->user()->cards()->find($id);
        if (!$card) {
            return response()->json([
                'message' => 'Card not found',
            ], 404);
        }
        $card->delete();
        return response()->json([
            'message' => 'Card deleted successfully',
        ], 200);
    }
}
