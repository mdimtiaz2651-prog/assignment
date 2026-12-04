<?php

namespace Tests\Feature\Api;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CommerceFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_add_update_and_remove_are_scoped_to_the_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $product = Product::factory()->create(['stock' => 10, 'is_active' => true]);
        Sanctum::actingAs($user);

        $itemId = $this->postJson('/api/cart', ['product_id' => $product->id, 'quantity' => 2])
            ->assertCreated()
            ->json('data.id');

        $this->getJson('/api/cart')
            ->assertOk()
            ->assertJsonPath('data.summary.item_count', 2);

        $this->putJson('/api/cart/'.$itemId, ['quantity' => 3])
            ->assertOk()
            ->assertJsonPath('data.quantity', 3);

        Sanctum::actingAs($other);
        $this->putJson('/api/cart/'.$itemId, ['quantity' => 1])->assertNotFound();
        $this->deleteJson('/api/cart/'.$itemId)->assertNotFound();

        Sanctum::actingAs($user);
        $this->deleteJson('/api/cart/'.$itemId)->assertOk();
        $this->assertDatabaseMissing('cart_items', ['id' => $itemId]);
    }

    public function test_checkout_and_payment_success_create_a_paid_order_and_clear_the_cart(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['price' => 25, 'sale_price' => null, 'stock' => 5, 'is_active' => true]);
        Sanctum::actingAs($user);

        $this->postJson('/api/cart', ['product_id' => $product->id, 'quantity' => 2])->assertCreated();

        $orderNumber = $this->postJson('/api/checkout', [
            'shipping_name' => 'Test Reader',
            'shipping_phone' => '01700000000',
            'shipping_address' => '12 Example Road',
            'shipping_city' => 'Dhaka',
            'notes' => 'Leave at reception.',
        ])->assertCreated()
            ->assertJsonPath('data.order.status', 'pending')
            ->json('data.order.order_number');

        $this->postJson('/api/payments/'.$orderNumber.'/complete', ['result' => 'success'])
            ->assertOk()
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.status', 'paid');

        $this->assertDatabaseHas('orders', ['order_number' => $orderNumber, 'payment_status' => 'paid']);
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_another_user_cannot_view_or_pay_for_an_order(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $product = Product::factory()->create(['stock' => 5, 'is_active' => true]);

        Sanctum::actingAs($owner);
        $this->postJson('/api/cart', ['product_id' => $product->id])->assertCreated();
        $orderNumber = $this->postJson('/api/checkout', [
            'shipping_name' => 'Owner',
            'shipping_phone' => '01700000000',
            'shipping_address' => '1 Road',
            'shipping_city' => 'Dhaka',
        ])->json('data.order.order_number');

        Sanctum::actingAs($intruder);
        $this->getJson('/api/orders/'.$orderNumber)->assertNotFound();
        $this->postJson('/api/payments/'.$orderNumber.'/complete', ['result' => 'success'])->assertNotFound();
    }

    public function test_checkout_requires_a_non_empty_cart_and_valid_shipping_details(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/checkout', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['shipping_name', 'shipping_phone', 'shipping_address', 'shipping_city']);
    }
}
