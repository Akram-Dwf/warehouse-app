<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Restock;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WarehouseSecurityAndLogicTest extends TestCase
{
    use RefreshDatabase;

    private function createProduct(int $stock = 10): Product
    {
        $category = Category::create(['name' => 'Cat ' . uniqid()]);

        return Product::create([
            'name' => 'Produk ' . uniqid(),
            'sku' => 'SKU-' . uniqid(),
            'category_id' => $category->id,
            'purchase_price' => 10000,
            'selling_price' => 15000,
            'stock' => $stock,
            'min_stock' => 5,
            'unit' => 'pcs',
        ]);
    }

    public function test_staff_cannot_approve_or_edit_other_staff_transaction(): void
    {
        $staff1 = User::factory()->create(['role' => 'staff']);
        $staff2 = User::factory()->create(['role' => 'staff']);
        $product = $this->createProduct(20);

        $transaction = Transaction::create([
            'reference_number' => 'TRX-20261201-0001',
            'type' => 'outgoing',
            'date' => now()->toDateString(),
            'user_id' => $staff1->id,
            'customer_name' => 'Customer A',
            'status' => 'pending',
        ]);
        $transaction->products()->attach($product->id, ['quantity' => 5]);

        // Staff1 cannot approve their own transaction
        $this->actingAs($staff1)
            ->put(route('transactions.update', $transaction), ['status' => 'approved'])
            ->assertStatus(403);

        $this->assertEquals('pending', $transaction->fresh()->status);
        $this->assertEquals(20, $product->fresh()->stock);

        // Staff2 cannot edit Staff1's transaction
        $this->actingAs($staff2)
            ->put(route('transactions.update', $transaction), [
                'notes' => 'Hacked',
                'products' => [['id' => $product->id, 'quantity' => 1]],
            ])
            ->assertStatus(403);
    }

    public function test_duplicate_products_in_outgoing_transaction_cannot_make_stock_negative(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $staff = User::factory()->create(['role' => 'staff']);
        $product = $this->createProduct(10);

        $this->actingAs($staff)->post(route('transactions.store'), [
            'type' => 'outgoing',
            'date' => now()->toDateString(),
            'customer_name' => 'Customer B',
            'products' => [
                ['id' => $product->id, 'quantity' => 8],
                ['id' => $product->id, 'quantity' => 8],
            ],
        ])->assertRedirect(route('transactions.index'));

        $transaction = Transaction::first();
        // Duplicate rows should be merged into a single pivot row with quantity 16
        $this->assertCount(1, $transaction->products);
        $this->assertEquals(16, $transaction->products->first()->pivot->quantity);

        // Approving should fail because total qty 16 > stock 10
        $this->actingAs($manager)
            ->put(route('transactions.update', $transaction), ['status' => 'approved'])
            ->assertSessionHas('error');

        $this->assertEquals('pending', $transaction->fresh()->status);
        $this->assertEquals(10, $product->fresh()->stock);
    }

    public function test_transaction_reference_number_does_not_collide_after_delete(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $product = $this->createProduct(50);

        $payload = [
            'type' => 'outgoing',
            'date' => now()->toDateString(),
            'customer_name' => 'Customer C',
            'products' => [['id' => $product->id, 'quantity' => 1]],
        ];

        $this->actingAs($staff)->post(route('transactions.store'), $payload);
        $this->actingAs($staff)->post(route('transactions.store'), $payload);

        $first = Transaction::orderBy('id')->first();
        $this->actingAs($staff)->delete(route('transactions.destroy', $first));

        // Creating a 3rd transaction should generate -0003 without unique constraint error
        $this->actingAs($staff)
            ->post(route('transactions.store'), $payload)
            ->assertRedirect(route('transactions.index'))
            ->assertSessionHas('success');

        $this->assertEquals(2, Transaction::count());
        $this->assertStringEndsWith('-0003', Transaction::orderByDesc('id')->first()->reference_number);
    }

    public function test_supplier_cannot_create_restock_or_access_other_supplier_restock(): void
    {
        $manager = User::factory()->create(['role' => 'manager']);
        $supplier1 = User::factory()->create(['role' => 'supplier']);
        $supplier2 = User::factory()->create(['role' => 'supplier']);
        $product = $this->createProduct(5);

        // Supplier cannot open create form or store restock
        $this->actingAs($supplier1)->get(route('restocks.create'))->assertStatus(403);
        $this->actingAs($supplier1)->post(route('restocks.store'), [
            'supplier_id' => $supplier1->id,
            'date' => now()->toDateString(),
            'products' => [['id' => $product->id, 'quantity' => 10]],
        ])->assertStatus(403);

        // Manager creates a restock for supplier1
        $this->actingAs($manager)->post(route('restocks.store'), [
            'supplier_id' => $supplier1->id,
            'date' => now()->toDateString(),
            'products' => [['id' => $product->id, 'quantity' => 10]],
        ])->assertRedirect(route('restocks.index'));

        $restock = Restock::first();

        // Supplier2 cannot view or update supplier1's restock
        $this->actingAs($supplier2)->get(route('restocks.show', $restock))->assertStatus(403);
        $this->actingAs($supplier2)
            ->put(route('restocks.update', $restock), ['status' => 'confirmed'])
            ->assertStatus(403);

        // Supplier1 CAN confirm their own restock
        $this->actingAs($supplier1)
            ->put(route('restocks.update', $restock), ['status' => 'confirmed'])
            ->assertRedirect(route('restocks.show', $restock));

        $this->assertEquals('confirmed', $restock->fresh()->status);
    }

    public function test_deleting_user_with_restocks_returns_friendly_error(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $supplier = User::factory()->create(['role' => 'supplier']);

        Restock::create([
            'po_number' => 'PO-20261201-0001',
            'date' => now()->toDateString(),
            'user_id' => $admin->id,
            'supplier_id' => $supplier->id,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->delete(route('users.destroy', $supplier))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $supplier->id]);
    }

    public function test_demo_accounts_cannot_be_modified_or_deleted(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@gudang.com')->firstOrFail();
        $manager = User::where('email', 'manager@gudang.com')->firstOrFail();

        // Demo data seeded properly
        $this->assertGreaterThanOrEqual(8, Product::count());
        $this->assertGreaterThanOrEqual(3, Transaction::count());
        $this->assertGreaterThanOrEqual(3, Restock::count());

        // Cannot update password on demo account
        $this->actingAs($admin)
            ->put(route('password.update'), [
                'current_password' => 'password',
                'password' => 'new-secret-password',
                'password_confirmation' => 'new-secret-password',
            ])
            ->assertSessionHas('error');

        // Cannot delete demo account via profile or admin users panel
        $this->actingAs($admin)
            ->delete(route('profile.destroy'), ['password' => 'password'])
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['email' => 'admin@gudang.com']);

        $this->actingAs($admin)
            ->delete(route('users.destroy', $manager))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['email' => 'manager@gudang.com']);
    }
}
