<?php

use App\Models\Card;
use App\Models\Payment;
use App\Models\User;


test('the application - should - returns a successful response', function () {
    $card = Card::factory()->create();
    $payment = Payment::factory()->create(["card_id" => $card->id]);
    expect($payment->user_id)->toBe($card->user_id);
});

test('a default payment creates one consistent user and card', function () {
    $payment = Payment::factory()->create();
    expect(User::count())->toBe(1);
    expect(Card::count())->toBe(1);
    $this->assertDatabaseHas('payments', [
        'id'      => $payment->id,
        'user_id' => Card::first()->user_id,
        'card_id' => Card::first()->id,
        'status'  => 'pending',
        'amount'  => 5000,
    ]);
});

test('a payment built for a given card belongs to that card and its owner', function () {
    $card = Card::factory()->create();
    $payment = Payment::factory()->successful()->for($card)->create();

    expect(User::count())->toBe(1);
    $this->assertDatabaseHas('payments', [
        'id'      => $payment->id,
        'user_id' => $card->user_id,
        'card_id' => $card->id,
        'status'  => 'successful',
    ]);
    expect($payment->transaction_id)->toStartWith('pi_');
});
