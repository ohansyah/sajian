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

it('renders generic tracking page and back to menu button', function () {
    $this->get('/order/status')
        ->assertStatus(200)
        ->assertSee('Kembali');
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

it('prefills phone from customer cookie', function () {
    Livewire::withCookies(['sajian_customer' => json_encode(['name' => 'John Doe', 'phone' => '081234567890'])])
        ->test('order-tracker')
        ->assertSet('phone', '081234567890');
});

it('disables phone input when prefilled from cookie', function () {
    Livewire::withCookies(['sajian_customer' => json_encode(['name' => 'John Doe', 'phone' => '081234567890'])])
        ->test('order-tracker')
        ->assertSeeHtml('disabled="disabled"');
});

it('keeps phone input editable when no cookie', function () {
    Livewire::test('order-tracker')
        ->assertSet('phone', '')
        ->assertDontSeeHtml('disabled="disabled"');
});

it('lists recent orders for the cookie phone', function () {
    $otherCustomer = Customer::create(['name' => 'Jane', 'phone' => '081111111111']);
    $otherOrder = Order::create([
        'invoice' => Order::generateInvoice(),
        'customer_id' => $otherCustomer->id,
        'type' => 'online',
        'initial_price' => 10000,
        'discount' => 0,
        'final_price' => 10000,
        'payment_status' => 'pending',
        'order_status' => 'waiting',
    ]);

    Livewire::withCookies(['sajian_customer' => json_encode(['name' => 'John Doe', 'phone' => '081234567890'])])
        ->test('order-tracker')
        ->assertSet('recentOrders.0.invoice', $this->order->invoice)
        ->assertDontSee($otherOrder->invoice);
});

it('excludes orders older than 7 days from recent list', function () {
    $this->order->forceFill(['created_at' => now()->subDays(8)])->save();

    Livewire::withCookies(['sajian_customer' => json_encode(['name' => 'John Doe', 'phone' => '081234567890'])])
        ->test('order-tracker')
        ->assertSet('recentOrders', fn ($orders) => $orders->isEmpty());
});

it('limits recent orders list to 10', function () {
    for ($i = 0; $i < 11; $i++) {
        Order::create([
            'invoice' => Order::generateInvoice(),
            'customer_id' => $this->customer->id,
            'type' => 'online',
            'initial_price' => 10000,
            'discount' => 0,
            'final_price' => 10000,
            'payment_status' => 'pending',
            'order_status' => 'waiting',
        ]);
    }

    Livewire::withCookies(['sajian_customer' => json_encode(['name' => 'John Doe', 'phone' => '081234567890'])])
        ->test('order-tracker')
        ->assertSet('recentOrders', fn ($orders) => $orders->count() === 10);
});

it('selects a recent order and checks it inline', function () {
    Livewire::withCookies(['sajian_customer' => json_encode(['name' => 'John Doe', 'phone' => '081234567890'])])
        ->test('order-tracker')
        ->call('selectOrder', $this->order->invoice)
        ->assertSet('invoice', $this->order->invoice)
        ->assertSet('order.invoice', $this->order->invoice)
        ->assertSet('notFound', false);
});
