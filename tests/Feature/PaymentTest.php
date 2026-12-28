<?php

use App\Models\Card;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Cache\Events\CacheMissed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\{Http, Cache};
use Illuminate\Http\Client\ConnectionException;
beforeEach(function () {
    Cache::flush();
    Http::preventStrayRequests();
    $this->user = User::factory()->create();
    $this->card = Card::factory()->for($this->user)->create(['token' => 'pm_test_abc']);
    $this->actingAs($this->user, 'sanctum');
});

test('a payment is created and Stripe is called with the right data', function () {
    Http::fake([
        'api.stripe.com/v1/charges*' => Http::response([
            'id'     => 'pi_test_123',
            'status' => 'succeeded',
        ], 200),
    ]);

    $this->postJson('/api/payment/store',
        ['card_id' => $this->card->id, 'amount' => 5000],
        ['Idempotency-Key' => 'key-1'])
        ->assertCreated();
    Http::assertSent(fn ($request) =>
        $request['source'] === 'pm_test_abc'
        && $request['amount'] == 5000
        && $request->hasHeader('Idempotency-Key', 'key-1')
    );

    $this->assertDatabaseHas('payments', [
        'user_id'         => $this->user->id,
        'card_id'         => $this->card->id,
        'amount'          => 5000,
        'status'          => 'successful',
        'transaction_id'  => 'pi_test_123',
        'idempotency_key' => 'key-1',
    ]);
});

test('a declined card returns an error and the payment is marked failed', function () {
    Http::fake([
        'api.stripe.com/v1/charges*' => Http::response([
            'error' => ['type' => 'card_error', 'message' => 'Your card was declined.'],
        ], 402),
    ]);

    $this->postJson('/api/payment/store',
        ['card_id' => $this->card->id, 'amount' => 5000],
        ['Idempotency-Key' => 'key-fail'])
        ->assertStatus(402);

    $this->assertDatabaseHas('payments', [
        'idempotency_key' => 'key-fail',
        'status'          => 'failed',
    ]);
    $this->assertDatabaseMissing('payments', ['status' => 'pending']);
});



test('a payment is never left pending when Stripe returns an error', function (int $status) {
    Http::fake([
        'api.stripe.com/v1/charges*' => Http::response(['error' => ['message' => 'failure']], $status),
    ]);

    $this->postJson('/api/payment/store',
        ['card_id' => $this->card->id, 'amount' => 5000],
        ['Idempotency-Key' => 'key-gw'])
        ->assertStatus(402);

    $this->assertDatabaseMissing('payments', ['status' => 'pending']);
    $this->assertDatabaseHas('payments', ['idempotency_key' => 'key-gw', 'status' => 'failed']);
})->with([
    'card declined' => 402,
    'stripe 500'    => 500,
    'stripe 503'    => 503,
]);

test('a payment is never left pending when Stripe is unreachable', function () {
    Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('timeout'));

    $response = $this->postJson('/api/payment/store',
        ['card_id' => $this->card->id, 'amount' => 5000],
        ['Idempotency-Key' => 'key-timeout']);

    $this->assertDatabaseMissing('payments', ['status' => 'pending']);
    $this->assertDatabaseHas('payments', ['idempotency_key' => 'key-timeout', 'status' => 'failed']);
    $response->assertStatus(402);
});

test('a repeated idempotency key replays the first response and charges once', function () {
    Http::fake([
        'api.stripe.com/v1/charges*' => Http::response([
            'id'     => 'ch_test_123',
            'status' => 'succeeded',
            'paid'   => true,
        ], 200),
    ]);

    $payload = ['card_id' => $this->card->id, 'amount' => 5000];
    $headers = ['Idempotency-Key' => 'same-key'];

    $first  = $this->postJson('/api/payment/store', $payload, $headers);
    $second = $this->postJson('/api/payment/store', $payload, $headers);

    $first->assertCreated();
    $second->assertCreated();
    expect($second->json())->toEqual($first->json());

    Http::assertSentCount(1);
    expect(Payment::count())->toBe(1);
});

test('a request without an idempotency key is rejected', function () {
    Http::fake();

    $this->postJson('/api/payment/store', ['card_id' => $this->card->id, 'amount' => 5000])
        ->assertStatus(400);

    Http::assertNothingSent();
    expect(Payment::count())->toBe(0);
});

test('a request is rejected while the same idempotency key is being processed', function () {
    Http::fake([
        'api.stripe.com/v1/charges*' => Http::response([
            'id'   => 'ch_test_123',
            'paid' => true,
        ], 200),
    ]);

    $payload = ['card_id' => $this->card->id, 'amount' => 5000];
    $headers = ['Idempotency-Key' => 'busy-key'];

    $lock = Cache::lock("idempotency_processing_{$this->user->id}_busy-key", 10);
    expect($lock->get())->toBeTrue();

    $this->postJson('/api/payment/store', $payload, $headers)->assertStatus(409);

    Http::assertNothingSent();
    expect(Payment::count())->toBe(0);

    $lock->release();

    $this->postJson('/api/payment/store', $payload, $headers)->assertCreated();
});

test('two users sending the same idempotency key do not share a response', function () {
    Http::fake([
        'api.stripe.com/v1/charges*' => Http::sequence()
            ->push(['id' => 'ch_test_1', 'paid' => true], 200)
            ->push(['id' => 'ch_test_2', 'paid' => true], 200),
    ]);
    $otherUser = User::factory()->create();
    $otherCard = Card::factory()->for($otherUser)->create();
    $headers   = ['Idempotency-Key' => 'shared-key'];

    $first = $this->postJson('/api/payment/store',
        ['card_id' => $this->card->id, 'amount' => 5000], $headers);

    $first->assertCreated();
    expect($first->json('payment.ID'))->not->toBeNull();

    $this->actingAs($otherUser, 'sanctum');   // use the same guard as in beforeEach

    $second = $this->postJson('/api/payment/store',
        ['card_id' => $otherCard->id, 'amount' => 5000], $headers);
    $second->assertCreated();
    expect($second->json('payment.ID'))->not->toBe($first->json('payment.ID'));
    expect(Payment::where('user_id', $otherUser->id)->count())->toBe(1);
});

test('two failed payments in a row do not break each other', function () {
    Http::fake([
        'api.stripe.com/v1/charges*' => Http::response(['error' => ['message' => 'declined']], 402),
    ]);

    $payload = ['card_id' => $this->card->id, 'amount' => 5000];

    $this->postJson('/api/payment/store', $payload, ['Idempotency-Key' => 'fail-1'])->assertStatus(402);
    $this->postJson('/api/payment/store', $payload, ['Idempotency-Key' => 'fail-2'])->assertStatus(402);

    expect(Payment::where('status', 'failed')->count())->toBe(2);
});

test('a request that loses the race replays the winner\'s response instead of processing again', function () {
    Http::fake();

    $key      = 'race-key';
    $cacheKey = "idempotency_response_{$this->user->id}_{$key}";
    $fired    = false;

    // Simulates request A finishing right after request B's first cache check.
    Event::listen(CacheMissed::class, function (CacheMissed $event) use (&$fired, $cacheKey) {
        if (! $fired && str_contains($event->key, $cacheKey)) {
            $fired = true;
            Cache::put($cacheKey, response()->json([
                'message' => 'Payment successful',
                'payment' => ['ID' => 99],
            ], 201), now()->addDay());
        }
    });

    $response = $this->postJson('/api/payment/store',
        ['card_id' => $this->card->id, 'amount' => 5000],
        ['Idempotency-Key' => $key]);

    expect($fired)->toBeTrue();   // the interleaving really happened

    $response->assertStatus(201)->assertJsonPath('payment.ID', 99);
    Http::assertNothingSent();
    expect(Payment::count())->toBe(0);
});
