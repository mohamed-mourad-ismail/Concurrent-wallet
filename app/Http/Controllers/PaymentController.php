<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Card;
use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PaymentController extends Controller
{
   /**
     * Store a newly created resource in storage.
     */
    public function store(StorePaymentRequest $request)
    {
        $validated = $request->validated();
        $idempotency_key = $request->header('Idempotency-Key');
        $card = auth()->user()->cards()->findorFail($validated['card_id']);

        $payment = Payment::create([
            'amount' => $validated['amount'],
            'status' => 'pending',
            'transaction_id' => null,
            'idempotency_key' => $idempotency_key,
            'user_id' => auth()->id(),
            'card_id' => $validated['card_id'],
        ]);
        try{
            $response = Http::withToken(config('services.stripe.secret'))->withHeaders([
                'Idempotency-key' => $request->header('Idempotency-Key'),
            ])->asForm()->post('https://api.stripe.com/v1/charges', [
                'amount' => $request->amount,
                'currency' => 'usd',
                'source' => $card->token,
                ]);
        } catch(ConnectionException){
            $payment->update([
                'status' => 'failed'
            ]);

        return response()->json([
            'message' => 'Payment failed',
            'payment' => new PaymentResource($payment),
        ], 402);
    }
        if ($response->successful()) {

            $payment->update([
                'status' => 'successful',
                'transaction_id' => $response->json('id'),
            ]);

            return response()->json([
                'message' => 'Payment successful',
                'payment' => new PaymentResource($payment),
            ], 201);

        }else{
            $payment->update([
                'status' => 'failed',
            ]);

            return response()->json([
                'message' => 'Payment failed',
                'payment' => new PaymentResource($payment),
            ], 402);
        }

    }

    /**
     * Display the specified resource.
     */
    public function show()
    {
        $payments = auth()->user()->payments()->get();
        return response()->json([
            'payments' => PaymentResource::collection($payments),
        ], 200);
    }
   /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Payment $payment)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request,$id)

    {
        $payment =$request->user()->payments()->findorFail($id);

        if ($payment->status !== 'successful') {
            return response()->json([
                'message' => 'Only successful payments can be refunded',
            ], 400);
        }

        $response = Http::withToken(config('services.stripe.secret'))
            ->asForm()
            ->post('https://api.stripe.com/v1/refunds',[
                'charge' => $payment->transaction_id,
            ]);

        if ($response->successful()) {

            $payment->update([
                'status' => 'refunded',
                'transaction_id' => $response->json('id'),
            ]);

            return response()->json([
                'message' => 'Payment refunded',
                'payment' => new PaymentResource($payment),
            ], 200);

        } else {

            return response()->json([
                'message' => 'Payment failed',
                'details' => $response->json('error.message'),
            ], 422);

        }
    }
}
