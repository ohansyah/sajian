<?php

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function makeOrder(string $type, string $orderStatus, int $finalPrice, ?string $createdAt = null): Order
{
    $order = Order::create([
        'invoice' => Order::generateInvoice(),
        'type' => $type,
        'initial_price' => $finalPrice,
        'discount' => 0,
        'final_price' => $finalPrice,
        'payment_status' => 'pending',
        'order_status' => $orderStatus,
        'payment_method' => 'transfer',
    ]);

    if ($createdAt) {
        $order->forceFill(['created_at' => $createdAt])->save();
    }

    return $order;
}

it('sums waiting online orders regardless of date', function () {
    makeOrder('online', 'waiting', 20000, now()->subDays(2));
    makeOrder('online', 'waiting', 50000);
    makeOrder('online', 'processing', 10000);

    Livewire::test('dashboard-summary')
        ->assertSet('summary.waiting.count', 2)
        ->assertSet('summary.waiting.total', 70000);
});

it('sums processing online orders regardless of date', function () {
    makeOrder('online', 'processing', 30000, now()->subDays(1));
    makeOrder('online', 'processing', 15000);
    makeOrder('online', 'waiting', 10000);

    Livewire::test('dashboard-summary')
        ->assertSet('summary.processing.count', 2)
        ->assertSet('summary.processing.total', 45000);
});

it('sums today done online orders and excludes older ones', function () {
    makeOrder('online', 'success', 25000);
    makeOrder('online', 'success', 40000);
    makeOrder('online', 'success', 10000, now()->subDays(1));
    makeOrder('online', 'cancelled', 90000);

    Livewire::test('dashboard-summary')
        ->assertSet('summary.doneOnline.count', 2)
        ->assertSet('summary.doneOnline.total', 65000);
});

it('sums today done offline orders', function () {
    makeOrder('onsite', 'success', 50000);
    makeOrder('onsite', 'success', 20000);
    makeOrder('onsite', 'success', 30000, now()->subDays(1));
    makeOrder('online', 'success', 99999);

    Livewire::test('dashboard-summary')
        ->assertSet('summary.doneOffline.count', 2)
        ->assertSet('summary.doneOffline.total', 70000);
});

it('keeps onsite orders out of the online queue cards', function () {
    makeOrder('onsite', 'waiting', 50000);
    makeOrder('onsite', 'processing', 50000);

    Livewire::test('dashboard-summary')
        ->assertSet('summary.waiting.count', 0)
        ->assertSet('summary.waiting.total', 0)
        ->assertSet('summary.processing.count', 0)
        ->assertSet('summary.processing.total', 0);
});

it('links waiting and processing cards to the orders page', function () {
    Livewire::test('dashboard-summary')
        ->assertSee(route('admin.orders', ['status' => 'waiting']))
        ->assertSee(route('admin.orders', ['status' => 'processing']));
});

it('links selesai cards to the history page by type', function () {
    Livewire::test('dashboard-summary')
        ->assertSee(route('admin.history', ['type' => 'online']))
        ->assertSee(route('admin.history', ['type' => 'onsite']));
});

it('hydrates order processor filter status from the url', function () {
    Livewire::withQueryParams(['status' => 'processing'])
        ->test('order-processor')
        ->assertSet('filterStatus', 'processing');
});

it('hydrates history list type filter from the url', function () {
    Livewire::withQueryParams(['type' => 'online'])
        ->test('history-list')
        ->assertSet('filterType', 'online');
});
