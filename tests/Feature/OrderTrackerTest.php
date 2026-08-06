<?php

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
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
        'price' => 25000,
        'cogs' => 15000,
        'stock' => 10,
        'daily_stock' => 10,
        'is_active' => true,
        'category_id' => $this->category->id,
    ]);

    $this->customer = Customer::create([
        'name' => 'John Doe',
        'phone' => '081234567890',
    ]);

    $this->order = Order::create([
        'invoice' => Order::generateInvoice(),
        'customer_id' => $this->customer->id,
        'type' => 'online',
        'initial_price' => 50000,
        'discount' => 0,
        'final_price' => 50000,
        'payment_status' => 'pending',
        'order_status' => 'waiting',
        'payment_method' => 'transfer',
    ]);

    OrderDetail::create([
        'order_id' => $this->order->id,
        'product_id' => $this->product->id,
        'qty' => 2,
        'cogs' => 15000,
        'price' => 25000,
        'subtotal' => 50000,
    ]);
});

it('renders order status page', function () {
    $this->get('/order/'.$this->order->invoice.'/status')
        ->assertStatus(200);
});

it('requires both invoice and phone', function () {
    Livewire::test('order-tracker')
        ->call('check')
        ->assertHasErrors(['invoice' => 'required', 'phone' => 'required']);
});

it('shows order with matching phone and invoice', function () {
    Livewire::test('order-tracker', ['id' => $this->order->invoice])
        ->set('phone', '081234567890')
        ->call('check')
        ->assertSet('order.invoice', $this->order->invoice)
        ->assertSet('notFound', false)
        ->assertSee('Nasi Goreng');
});

it('matches international phone format', function () {
    Livewire::test('order-tracker', ['id' => $this->order->invoice])
        ->set('phone', '6281234567890')
        ->call('check')
        ->assertSet('order.invoice', $this->order->invoice);
});

it('does not show order with wrong phone', function () {
    Livewire::test('order-tracker', ['id' => $this->order->invoice])
        ->set('phone', '081111111111')
        ->call('check')
        ->assertSet('order', null)
        ->assertSet('notFound', true);
});

it('does not show orders older than 7 days', function () {
    $this->order->forceFill(['created_at' => now()->subDays(8)])->save();

    Livewire::test('order-tracker', ['id' => $this->order->invoice])
        ->set('phone', '081234567890')
        ->call('check')
        ->assertSet('order', null)
        ->assertSet('notFound', true);
});

it('shows order within 7 days window', function () {
    $this->order->forceFill(['created_at' => now()->subDays(6)])->save();

    Livewire::test('order-tracker', ['id' => $this->order->invoice])
        ->set('phone', '081234567890')
        ->call('check')
        ->assertSet('order.invoice', $this->order->invoice)
        ->assertSet('notFound', false);
});
