<?php

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function makeProcessorOrder(string $type, string $orderStatus, int $finalPrice = 20000): Order
{
    return Order::create([
        'invoice' => Order::generateInvoice(),
        'type' => $type,
        'initial_price' => $finalPrice,
        'discount' => 0,
        'final_price' => $finalPrice,
        'payment_status' => 'pending',
        'order_status' => $orderStatus,
        'payment_method' => 'transfer',
    ]);
}

it('counts online waiting and processing orders only', function () {
    makeProcessorOrder('online', 'waiting');
    makeProcessorOrder('online', 'waiting');
    makeProcessorOrder('online', 'processing');
    makeProcessorOrder('online', 'success');
    makeProcessorOrder('online', 'cancelled');
    makeProcessorOrder('onsite', 'waiting');
    makeProcessorOrder('onsite', 'processing');

    Livewire::test('order-processor')
        ->assertSet('counts.waiting', 2)
        ->assertSet('counts.processing', 1)
        ->assertSet('counts', ['waiting' => 2, 'processing' => 1]);
});

it('renders a count badge on the waiting tab', function () {
    makeProcessorOrder('online', 'waiting');
    makeProcessorOrder('online', 'waiting');

    Livewire::test('order-processor')
        ->assertSee('Menunggu')
        ->assertSee('2');
});

it('caps the badge at 9+ when count exceeds nine', function () {
    foreach (range(1, 10) as $i) {
        makeProcessorOrder('online', 'waiting');
    }

    Livewire::test('order-processor')
        ->assertSee('9+');
});

it('shows the exact count when nine or fewer', function () {
    foreach (range(1, 9) as $i) {
        makeProcessorOrder('online', 'waiting');
    }

    Livewire::test('order-processor')
        ->assertSee('9');
});

it('renders badges in the status color scheme', function () {
    makeProcessorOrder('online', 'waiting');
    makeProcessorOrder('online', 'processing');

    Livewire::withQueryParams(['status' => 'all'])
        ->test('order-processor')
        ->assertSee('bg-yellow-400/25 text-yellow-800', false)
        ->assertSee('bg-blue-400/20 text-blue-800', false);
});

it('keeps success and cancelled orders out of the counts', function () {
    makeProcessorOrder('online', 'success');
    makeProcessorOrder('online', 'cancelled');

    Livewire::test('order-processor')
        ->assertSet('counts', []);
});
