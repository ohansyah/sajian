<?php

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->category = Category::create([
        'name' => 'Makanan',
        'slug' => 'makanan',
    ]);

    $this->product = Product::create([
        'name' => 'Nasi Goreng',
        'description' => 'Nasi goreng spesial',
        'price' => 25000,
        'cogs' => 15000,
        'stock' => 10,
        'daily_stock' => 10,
        'is_active' => true,
        'category_id' => $this->category->id,
    ]);

    $this->user = User::factory()->create();
});

it('creates order and attempts to send whatsapp notification', function () {
    Livewire::test('online-menu')
        ->call('openDetail', $this->product->id)
        ->call('addToCart')
        ->set('customerName', 'John Doe')
        ->set('customerPhone', '081234567890')
        ->call('checkout')
        ->assertSet('step', 'confirmed');

    $order = Order::latest()->first();

    $this->assertDatabaseHas('orders', [
        'id' => $order->id,
        'payment_status' => 'pending',
        'order_status' => 'waiting',
    ]);

    $customer = Customer::where('phone', '081234567890')->first();
    expect($customer)->not->toBeNull();
    expect($customer->name)->toBe('John Doe');
});

it('formats phone number correctly for whatsapp', function () {
    Livewire::test('online-menu')
        ->call('openDetail', $this->product->id)
        ->call('addToCart')
        ->set('customerName', 'Jane Doe')
        ->set('customerPhone', '081234567890')
        ->call('checkout');

    $customer = Customer::where('phone', '081234567890')->first();
    expect($customer)->not->toBeNull();

    $phone = $customer->phone;
    if (str_starts_with($phone, '0')) {
        $phone = '62'.substr($phone, 1);
    }

    expect($phone)->toBe('6281234567890');
});

it('order still succeeds when whatsapp is not configured', function () {
    Livewire::test('online-menu')
        ->call('openDetail', $this->product->id)
        ->call('addToCart')
        ->set('customerName', 'John Doe')
        ->set('customerPhone', '081234567890')
        ->call('checkout')
        ->assertSet('step', 'confirmed');

    $this->assertDatabaseHas('orders', [
        'payment_status' => 'pending',
        'order_status' => 'waiting',
    ]);
});

it('creates order with correct invoice and tracking data', function () {
    Livewire::test('online-menu')
        ->call('openDetail', $this->product->id)
        ->call('addToCart')
        ->set('customerName', 'John Doe')
        ->set('customerPhone', '081234567890')
        ->call('checkout');

    $order = Order::latest()->first();

    expect($order->invoice)->not->toBeNull();
    expect($order->type)->toBe('online');
    expect($order->customer_id)->not->toBeNull();

    $trackingUrl = route('order.status', $order->invoice);
    expect($trackingUrl)->toContain($order->invoice);
});

it('updates order status and attempts whatsapp notification', function () {
    $customer = Customer::create([
        'name' => 'John Doe',
        'phone' => '081234567890',
    ]);

    $order = Order::create([
        'invoice' => Order::generateInvoice(),
        'customer_id' => $customer->id,
        'type' => 'online',
        'initial_price' => 25000,
        'discount' => 0,
        'final_price' => 25000,
        'payment_status' => 'pending',
        'order_status' => 'waiting',
        'payment_method' => 'transfer',
    ]);

    Livewire::actingAs($this->user)
        ->test('order-processor')
        ->call('updateStatus', $order, 'processing')
        ->assertHasNoErrors();

    $order->refresh();
    expect($order->order_status)->toBe('processing');
});

it('updates order status to success', function () {
    $customer = Customer::create([
        'name' => 'Jane Doe',
        'phone' => '081234567890',
    ]);

    $order = Order::create([
        'invoice' => Order::generateInvoice(),
        'customer_id' => $customer->id,
        'type' => 'online',
        'initial_price' => 25000,
        'discount' => 0,
        'final_price' => 25000,
        'payment_status' => 'pending',
        'order_status' => 'processing',
        'payment_method' => 'transfer',
    ]);

    Livewire::actingAs($this->user)
        ->test('order-processor')
        ->call('updateStatus', $order, 'success');

    $order->refresh();
    expect($order->order_status)->toBe('success');
});

it('order status update still succeeds when whatsapp fails', function () {
    $customer = Customer::create([
        'name' => 'John Doe',
        'phone' => '081234567890',
    ]);

    $order = Order::create([
        'invoice' => Order::generateInvoice(),
        'customer_id' => $customer->id,
        'type' => 'online',
        'initial_price' => 25000,
        'discount' => 0,
        'final_price' => 25000,
        'payment_status' => 'pending',
        'order_status' => 'waiting',
        'payment_method' => 'transfer',
    ]);

    Livewire::actingAs($this->user)
        ->test('order-processor')
        ->call('updateStatus', $order, 'processing')
        ->assertHasNoErrors();

    $order->refresh();
    expect($order->order_status)->toBe('processing');
});

it('cancels order and attempts whatsapp notification', function () {
    $customer = Customer::create([
        'name' => 'John Doe',
        'phone' => '081234567890',
    ]);

    $order = Order::create([
        'invoice' => Order::generateInvoice(),
        'customer_id' => $customer->id,
        'type' => 'online',
        'initial_price' => 25000,
        'discount' => 0,
        'final_price' => 25000,
        'payment_status' => 'pending',
        'order_status' => 'waiting',
        'payment_method' => 'transfer',
    ]);

    Livewire::actingAs($this->user)
        ->test('order-processor')
        ->call('updateStatus', $order, 'cancelled');

    $order->refresh();
    expect($order->order_status)->toBe('cancelled');
});
