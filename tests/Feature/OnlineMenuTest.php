<?php

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cookie;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function onboardedComponent(): Testable
{
    return Livewire::withCookies([
        'sajian_customer' => json_encode(['name' => 'John Doe', 'phone' => '081234567890']),
    ])->test('online-menu');
}

function queuedCookie(string $name): ?Symfony\Component\HttpFoundation\Cookie
{
    return collect(Cookie::getQueuedCookies())
        ->filter(fn ($cookie) => $cookie->getName() === $name)
        ->last();
}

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
});

it('renders the home page', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
    $response->assertViewIs('online-menu');
});

it('loads livewire component', function () {
    Livewire::test('online-menu')
        ->assertStatus(200);
});

it('displays products', function () {
    onboardedComponent()
        ->assertSee('Nasi Goreng')
        ->assertSee('25,000');
});

it('filters products by category', function () {
    $otherCategory = Category::create([
        'name' => 'Minuman',
        'slug' => 'minuman',
    ]);

    $otherProduct = Product::create([
        'name' => 'Es Teh',
        'price' => 5000,
        'cogs' => 2000,
        'stock' => 20,
        'daily_stock' => 20,
        'is_active' => true,
        'category_id' => $otherCategory->id,
    ]);

    onboardedComponent()
        ->assertSee('Nasi Goreng')
        ->assertSee('Es Teh')
        ->set('selectedCategory', $this->category->id)
        ->assertSee('Nasi Goreng')
        ->assertDontSee('Es Teh');
});

it('searches products by name', function () {
    Product::create([
        'name' => 'Mie Goreng',
        'price' => 20000,
        'cogs' => 12000,
        'stock' => 15,
        'daily_stock' => 15,
        'is_active' => true,
        'category_id' => $this->category->id,
    ]);

    onboardedComponent()
        ->assertSee('Nasi Goreng')
        ->assertSee('Mie Goreng')
        ->set('search', 'Nasi')
        ->assertSee('Nasi Goreng')
        ->assertDontSee('Mie Goreng');
});

it('searches products case-insensitive', function () {
    Product::create([
        'name' => 'Ayam Bakar',
        'price' => 30000,
        'cogs' => 18000,
        'stock' => 10,
        'daily_stock' => 10,
        'is_active' => true,
        'category_id' => $this->category->id,
    ]);

    onboardedComponent()
        ->set('search', 'ayam')
        ->assertSee('Ayam Bakar')
        ->set('search', 'AYAM')
        ->assertSee('Ayam Bakar')
        ->set('search', 'AyAm')
        ->assertSee('Ayam Bakar');
});

it('opens product detail modal', function () {
    Livewire::test('online-menu')
        ->call('openDetail', $this->product->id)
        ->assertSet('selectedProduct.id', $this->product->id)
        ->assertSet('detailQty', 1);
});

it('increments and decrements detail quantity', function () {
    Livewire::test('online-menu')
        ->call('openDetail', $this->product->id)
        ->assertSet('detailQty', 1)
        ->call('incrementDetailQty')
        ->assertSet('detailQty', 2)
        ->call('decrementDetailQty')
        ->assertSet('detailQty', 1)
        ->call('decrementDetailQty')
        ->assertSet('detailQty', 1);
});

it('adds product to cart', function () {
    Livewire::test('online-menu')
        ->call('openDetail', $this->product->id)
        ->call('addToCart')
        ->assertSet('selectedProduct', null)
        ->assertSet('cart.'.$this->product->id.'.qty', 1)
        ->assertSet('cartCount', 1);
});

it('adds product to cart with custom quantity', function () {
    Livewire::test('online-menu')
        ->call('openDetail', $this->product->id)
        ->call('incrementDetailQty')
        ->call('incrementDetailQty')
        ->assertSet('detailQty', 3)
        ->call('addToCart')
        ->assertSet('cart.'.$this->product->id.'.qty', 3)
        ->assertSet('cartCount', 3);
});

it('updates quantity when adding existing product to cart', function () {
    Livewire::test('online-menu')
        ->call('openDetail', $this->product->id)
        ->call('addToCart')
        ->assertSet('cart.'.$this->product->id.'.qty', 1)
        ->call('openDetail', $this->product->id)
        ->assertSet('detailQty', 1)
        ->call('incrementDetailQty')
        ->assertSet('detailQty', 2)
        ->call('addToCart')
        ->assertSet('cart.'.$this->product->id.'.qty', 2);
});

it('increments cart item quantity', function () {
    Livewire::test('online-menu')
        ->call('openDetail', $this->product->id)
        ->call('addToCart')
        ->assertSet('cart.'.$this->product->id.'.qty', 1)
        ->call('incrementCartItem', $this->product->id)
        ->assertSet('cart.'.$this->product->id.'.qty', 2)
        ->assertSet('cartCount', 2);
});

it('decrements cart item quantity', function () {
    Livewire::test('online-menu')
        ->call('openDetail', $this->product->id)
        ->call('incrementDetailQty')
        ->call('addToCart')
        ->assertSet('cart.'.$this->product->id.'.qty', 2)
        ->call('decrementCartItem', $this->product->id)
        ->assertSet('cart.'.$this->product->id.'.qty', 1);
});

it('removes item when decrementing to zero', function () {
    Livewire::test('online-menu')
        ->call('openDetail', $this->product->id)
        ->call('addToCart')
        ->assertSet('cart.'.$this->product->id.'.qty', 1)
        ->call('decrementCartItem', $this->product->id)
        ->assertSet('cart', []);
});

it('removes item from cart', function () {
    Livewire::test('online-menu')
        ->call('openDetail', $this->product->id)
        ->call('addToCart')
        ->assertSet('cartCount', 1)
        ->call('removeFromCart', $this->product->id)
        ->assertSet('cart', [])
        ->assertSet('cartCount', 0);
});

it('calculates total correctly', function () {
    $product2 = Product::create([
        'name' => 'Es Teh',
        'price' => 5000,
        'cogs' => 2000,
        'stock' => 20,
        'daily_stock' => 20,
        'is_active' => true,
        'category_id' => $this->category->id,
    ]);

    Livewire::test('online-menu')
        ->call('openDetail', $this->product->id)
        ->call('addToCart')
        ->call('openDetail', $product2->id)
        ->call('incrementDetailQty')
        ->call('addToCart')
        ->assertSet('total', 35000);
});

it('prevents adding more than stock', function () {
    $lowStockProduct = Product::create([
        'name' => 'Limited Item',
        'price' => 10000,
        'cogs' => 5000,
        'stock' => 2,
        'daily_stock' => 2,
        'is_active' => true,
        'category_id' => $this->category->id,
    ]);

    Livewire::test('online-menu')
        ->call('openDetail', $lowStockProduct->id)
        ->call('incrementDetailQty')
        ->assertSet('detailQty', 2)
        ->call('incrementDetailQty')
        ->assertSet('detailQty', 2)
        ->call('addToCart')
        ->assertSet('cart.'.$lowStockProduct->id.'.qty', 2);
});

it('toggles cart modal', function () {
    Livewire::test('online-menu')
        ->assertSet('showCart', false)
        ->call('toggleCart')
        ->assertSet('showCart', true)
        ->call('toggleCart')
        ->assertSet('showCart', false);
});

it('validates customer information on checkout', function () {
    Livewire::test('online-menu')
        ->call('openDetail', $this->product->id)
        ->call('addToCart')
        ->call('checkout')
        ->assertHasErrors(['customerName' => 'required', 'customerPhone' => 'required']);
});

it('validates phone number format', function () {
    Livewire::test('online-menu')
        ->call('openDetail', $this->product->id)
        ->call('addToCart')
        ->set('customerName', 'John Doe')
        ->set('customerPhone', '123')
        ->call('checkout')
        ->assertHasErrors(['customerPhone' => 'min']);
});

it('creates order on successful checkout', function () {
    Livewire::test('online-menu')
        ->call('openDetail', $this->product->id)
        ->call('incrementDetailQty')
        ->call('addToCart')
        ->set('customerName', 'John Doe')
        ->set('customerPhone', '081234567890')
        ->call('checkout')
        ->assertSet('step', 'confirmed');

    $this->assertDatabaseHas('orders', [
        'initial_price' => 50000,
        'final_price' => 50000,
        'payment_status' => 'pending',
        'order_status' => 'waiting',
    ]);

    $this->assertDatabaseHas('order_details', [
        'product_id' => $this->product->id,
        'qty' => 2,
        'price' => 25000,
        'subtotal' => 50000,
    ]);

    $this->assertDatabaseHas('products', [
        'id' => $this->product->id,
        'stock' => 8,
    ]);

    $this->assertDatabaseHas('customers', [
        'name' => 'John Doe',
        'phone' => '081234567890',
    ]);
});

it('reuses existing customer on checkout', function () {
    $existingCustomer = Customer::create([
        'name' => 'Existing Customer',
        'phone' => '081234567890',
    ]);

    Livewire::test('online-menu')
        ->call('openDetail', $this->product->id)
        ->call('addToCart')
        ->set('customerName', 'Different Name')
        ->set('customerPhone', '081234567890')
        ->call('checkout')
        ->assertSet('step', 'confirmed');

    $this->assertDatabaseCount('customers', 1);

    $this->assertDatabaseHas('orders', [
        'customer_id' => $existingCustomer->id,
    ]);
});

it('prevents checkout with empty cart', function () {
    onboardedComponent()
        ->set('customerName', 'John Doe')
        ->set('customerPhone', '081234567890')
        ->call('checkout')
        ->assertSet('step', 'browse');
});

it('resets state on new order', function () {
    Livewire::test('online-menu')
        ->call('openDetail', $this->product->id)
        ->call('addToCart')
        ->set('customerName', 'John Doe')
        ->set('customerPhone', '081234567890')
        ->call('checkout')
        ->assertSet('step', 'confirmed')
        ->call('newOrder')
        ->assertSet('step', 'browse')
        ->assertSet('cart', [])
        ->assertSet('customerName', 'John Doe')
        ->assertSet('customerPhone', '081234567890')
        ->assertSet('search', '')
        ->assertSet('selectedCategory', null);
});

it('only shows active products with stock', function () {
    $inactiveProduct = Product::create([
        'name' => 'Inactive Product',
        'price' => 10000,
        'cogs' => 5000,
        'stock' => 10,
        'daily_stock' => 10,
        'is_active' => false,
        'category_id' => $this->category->id,
    ]);

    $outOfStockProduct = Product::create([
        'name' => 'Out of Stock Product',
        'price' => 10000,
        'cogs' => 5000,
        'stock' => 0,
        'daily_stock' => 0,
        'is_active' => true,
        'category_id' => $this->category->id,
    ]);

    onboardedComponent()
        ->assertSee('Nasi Goreng')
        ->assertDontSee('Inactive Product')
        ->assertDontSee('Out of Stock Product');
});

it('loads categories with product count', function () {
    $category2 = Category::create([
        'name' => 'Minuman',
        'slug' => 'minuman',
    ]);

    Product::create([
        'name' => 'Es Teh',
        'price' => 5000,
        'cogs' => 2000,
        'stock' => 10,
        'daily_stock' => 10,
        'is_active' => true,
        'category_id' => $category2->id,
    ]);

    onboardedComponent()
        ->assertSee('Makanan')
        ->assertSee('Minuman');
});

it('toggles category selection', function () {
    Livewire::test('online-menu')
        ->assertSet('selectedCategory', null)
        ->call('setCategory', $this->category->id)
        ->assertSet('selectedCategory', (string) $this->category->id)
        ->call('setCategory', $this->category->id)
        ->assertSet('selectedCategory', null);
});

it('closes product detail modal', function () {
    Livewire::test('online-menu')
        ->call('openDetail', $this->product->id)
        ->assertSet('selectedProduct.id', $this->product->id)
        ->call('closeDetail')
        ->assertSet('selectedProduct', null);
});

it('closes cart modal', function () {
    Livewire::test('online-menu')
        ->call('toggleCart')
        ->assertSet('showCart', true)
        ->call('closeCart')
        ->assertSet('showCart', false);
});

it('closes cart modal when last item removed', function () {
    Livewire::test('online-menu')
        ->call('openDetail', $this->product->id)
        ->call('addToCart')
        ->call('toggleCart')
        ->assertSet('showCart', true)
        ->call('removeFromCart', $this->product->id)
        ->assertSet('showCart', false);
});

it('shows welcome gate on first visit', function () {
    Livewire::test('online-menu')
        ->assertSet('step', 'welcome')
        ->assertSee('Selamat Datang');
});

it('validates customer data on welcome', function () {
    Livewire::test('online-menu')
        ->call('startShopping')
        ->assertHasErrors(['customerName' => 'required', 'customerPhone' => 'required']);
});

it('starts shopping and saves customer cookie', function () {
    Livewire::test('online-menu')
        ->set('customerName', 'John Doe')
        ->set('customerPhone', '081234567890')
        ->call('startShopping')
        ->assertSet('step', 'browse')
        ->assertHasNoErrors();

    $queued = queuedCookie('sajian_customer');
    $this->assertNotNull($queued);
    $this->assertSame(['name' => 'John Doe', 'phone' => '081234567890'], json_decode($queued->getValue(), true));
});

it('skips welcome gate when customer cookie exists', function () {
    Livewire::withCookies(['sajian_customer' => json_encode(['name' => 'John Doe', 'phone' => '081234567890'])])
        ->test('online-menu')
        ->assertSet('step', 'browse')
        ->assertSet('customerName', 'John Doe')
        ->assertSet('customerPhone', '081234567890');
});

it('restores cart from cookie and rehydrates product data', function () {
    Livewire::withCookies(['sajian_cart' => json_encode([$this->product->id => 2])])
        ->test('online-menu')
        ->assertSet('cart.'.$this->product->id.'.qty', 2)
        ->assertSet('cart.'.$this->product->id.'.name', 'Nasi Goreng')
        ->assertSet('cart.'.$this->product->id.'.price', 25000);
});

it('drops inactive or out-of-stock products when restoring cart', function () {
    $outOfStock = Product::create([
        'name' => 'Out of Stock Product',
        'price' => 10000,
        'cogs' => 5000,
        'stock' => 0,
        'daily_stock' => 0,
        'is_active' => true,
        'category_id' => $this->category->id,
    ]);

    Livewire::withCookies(['sajian_cart' => json_encode([$this->product->id => 2, $outOfStock->id => 1])])
        ->test('online-menu')
        ->assertSet('cartCount', 2)
        ->assertSet('cart.'.$this->product->id.'.qty', 2);
});

it('clamps cart quantity to available stock on restore', function () {
    Livewire::withCookies(['sajian_cart' => json_encode([$this->product->id => 50])])
        ->test('online-menu')
        ->assertSet('cart.'.$this->product->id.'.qty', 10);
});

it('persists cart changes to cookie', function () {
    Livewire::test('online-menu')
        ->call('openDetail', $this->product->id)
        ->call('addToCart')
        ->assertSet('cartCount', 1);

    $queued = queuedCookie('sajian_cart');
    $this->assertNotNull($queued);
    $this->assertSame([$this->product->id => 1], json_decode($queued->getValue(), true));
});

it('clears cart cookie after checkout', function () {
    Livewire::test('online-menu')
        ->call('openDetail', $this->product->id)
        ->call('addToCart')
        ->set('customerName', 'John Doe')
        ->set('customerPhone', '081234567890')
        ->call('checkout')
        ->assertSet('step', 'confirmed');

    $queued = queuedCookie('sajian_cart');
    $this->assertNotNull($queued);
    $this->assertNull($queued->getValue());
});

it('clears cart and keeps identity on new order', function () {
    Livewire::test('online-menu')
        ->call('openDetail', $this->product->id)
        ->call('addToCart')
        ->set('customerName', 'John Doe')
        ->set('customerPhone', '081234567890')
        ->call('checkout')
        ->call('newOrder')
        ->assertSet('step', 'browse')
        ->assertSet('cart', [])
        ->assertSet('customerName', 'John Doe')
        ->assertSet('customerPhone', '081234567890');
});

it('toggles user profile modal', function () {
    Livewire::test('online-menu')
        ->assertSet('showUserMenu', false)
        ->call('toggleUserMenu')
        ->assertSet('showUserMenu', true)
        ->call('toggleUserMenu')
        ->assertSet('showUserMenu', false)
        ->call('toggleUserMenu')
        ->call('closeUserMenu')
        ->assertSet('showUserMenu', false);
});

it('validates user profile on save', function () {
    onboardedComponent()
        ->set('customerName', '')
        ->set('customerPhone', '')
        ->call('saveUserProfile')
        ->assertHasErrors(['customerName' => 'required', 'customerPhone' => 'required']);
});

it('saves user profile changes to cookie', function () {
    onboardedComponent()
        ->set('customerName', 'New Name')
        ->set('customerPhone', '081298765432')
        ->call('saveUserProfile')
        ->assertSet('showUserMenu', false)
        ->assertSet('customerName', 'New Name')
        ->assertSet('customerPhone', '081298765432');

    $queued = queuedCookie('sajian_customer');
    $this->assertNotNull($queued);
    $this->assertSame(['name' => 'New Name', 'phone' => '081298765432'], json_decode($queued->getValue(), true));
});
