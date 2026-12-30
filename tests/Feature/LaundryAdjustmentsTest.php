<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Service;
use App\Models\StockLog;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaundryAdjustmentsTest extends TestCase
{
    use RefreshDatabase;

    private function createStaff(): User
    {
        return User::factory()->create([
            'name' => 'Budi Staff',
            'phone' => '081234567890',
            'role' => 'staff',
            'is_active' => true,
        ]);
    }

    private function createOwner(): User
    {
        return User::factory()->create([
            'name' => 'Owner Camank',
            'phone' => '081299998888',
            'role' => 'owner',
            'is_active' => true,
        ]);
    }

    private function createService(): Service
    {
        return Service::create([
            'name' => 'Cuci Setrika Reguler',
            'category' => 'kiloan',
            'unit' => 'kg',
            'price' => 8000,
            'estimated_duration' => '2 Hari',
            'is_active' => true,
        ]);
    }

    public function test_order_statuses_are_simplified_to_four_steps(): void
    {
        $this->assertSame(
            ['diterima', 'diproses', 'siap_ambil', 'selesai'],
            array_keys(config('laundry.order_statuses'))
        );

        $staff = $this->createStaff();
        $tx = Transaction::create([
            'invoice_code' => 'CMK-TEST-001',
            'user_id' => $staff->id,
            'customer_name' => 'Rina Marlina',
            'customer_phone' => '081234567890',
            'customer_address' => 'Jl. Test No. 1',
            'status' => 'diproses',
            'total_amount' => 16000,
            'payment_status' => 'belum_lunas',
        ]);

        // Reject legacy removed statuses
        $this->actingAs($staff)
            ->patch(route('staff.transactions.status', $tx), ['status' => 'dicuci'])
            ->assertSessionHasErrors('status');

        $this->actingAs($staff)
            ->patch(route('staff.transactions.status', $tx), ['status' => 'siap_diambil'])
            ->assertSessionHasErrors('status');
    }

    public function test_order_status_cannot_move_backward(): void
    {
        $staff = $this->createStaff();
        $tx = Transaction::create([
            'invoice_code' => 'CMK-TEST-002',
            'user_id' => $staff->id,
            'customer_name' => 'Rina Marlina',
            'customer_phone' => '081234567890',
            'customer_address' => 'Jl. Test No. 2',
            'status' => 'diterima',
            'total_amount' => 16000,
            'payment_status' => 'belum_lunas',
        ]);

        // From diterima: only diterima and diproses allowed; skipping to siap_ambil/selesai blocked
        $this->assertSame(['diterima', 'diproses'], array_keys($tx->fresh()->availableStatuses()));
        $this->actingAs($staff)
            ->patch(route('staff.transactions.status', $tx), ['status' => 'siap_ambil'])
            ->assertSessionHasErrors('status');
        $this->assertSame('diterima', $tx->fresh()->status);

        $this->actingAs($staff)
            ->patch(route('staff.transactions.status', $tx), ['status' => 'selesai'])
            ->assertSessionHasErrors('status');
        $this->assertSame('diterima', $tx->fresh()->status);

        // Forward: diterima -> diproses (allowed)
        $this->actingAs($staff)
            ->patch(route('staff.transactions.status', $tx), ['status' => 'diproses'])
            ->assertRedirect(route('staff.transactions.show', $tx));
        $this->assertSame('diproses', $tx->fresh()->status);

        // From diproses: only diproses and siap_ambil allowed; skipping to selesai blocked
        $this->assertSame(['diproses', 'siap_ambil'], array_keys($tx->fresh()->availableStatuses()));
        $this->actingAs($staff)
            ->patch(route('staff.transactions.status', $tx), ['status' => 'selesai'])
            ->assertSessionHasErrors('status');
        $this->assertSame('diproses', $tx->fresh()->status);

        // Backward: diproses -> diterima (blocked)
        $this->actingAs($staff)
            ->patch(route('staff.transactions.status', $tx), ['status' => 'diterima'])
            ->assertSessionHasErrors('status');
        $this->assertSame('diproses', $tx->fresh()->status);

        // Forward: diproses -> siap_ambil (allowed while unpaid)
        $this->actingAs($staff)
            ->patch(route('staff.transactions.status', $tx), ['status' => 'siap_ambil'])
            ->assertRedirect(route('staff.transactions.show', $tx));

        // Transition to selesai while unpaid must be blocked
        $this->assertSame(['siap_ambil'], array_keys($tx->fresh()->availableStatuses()));
        $this->assertNotContains('selesai', array_keys($tx->fresh()->availableStatuses()));
        $this->actingAs($staff)
            ->patch(route('staff.transactions.status', $tx), ['status' => 'selesai'])
            ->assertSessionHasErrors('status');
        $this->assertSame('siap_ambil', $tx->fresh()->status);

        // Once paid, transition to selesai is allowed
        $tx->update([
            'payment_status' => 'lunas',
            'payment_method' => 'tunai',
            'payment_gateway' => 'manual',
            'paid_at' => now(),
        ]);

        $this->assertSame(['siap_ambil', 'selesai'], array_keys($tx->fresh()->availableStatuses()));
        $this->actingAs($staff)
            ->patch(route('staff.transactions.status', $tx), ['status' => 'selesai'])
            ->assertRedirect(route('staff.transactions.show', $tx));
        $this->assertSame('selesai', $tx->fresh()->status);
        $this->assertNotNull($tx->fresh()->completed_at);

        // Backward from selesai -> siap_ambil (blocked)
        $this->actingAs($staff)
            ->patch(route('staff.transactions.status', $tx), ['status' => 'siap_ambil'])
            ->assertSessionHasErrors('status');
        $this->assertSame('selesai', $tx->fresh()->status);
        $this->assertNotNull($tx->fresh()->completed_at);
    }

    public function test_recorded_orders_cannot_be_edited_or_deleted_but_unpaid_can_still_be_paid(): void
    {
        $staff = $this->createStaff();
        $service = $this->createService();

        $activeTx = Transaction::create([
            'invoice_code' => 'CMK-TEST-ACT',
            'user_id' => $staff->id,
            'customer_name' => 'Dina Marlina',
            'customer_phone' => '081234567891',
            'delivery_type' => 'diambil',
            'customer_address' => null,
            'status' => 'diproses',
            'total_amount' => 16000,
            'payment_status' => 'belum_lunas',
        ]);
        $activeTx->items()->create([
            'service_id' => $service->id,
            'service_name' => $service->name,
            'service_category' => $service->category,
            'unit' => $service->unit,
            'quantity' => 2,
            'price_per_unit' => $service->price,
            'subtotal' => 16000,
        ]);

        $tx = Transaction::create([
            'invoice_code' => 'CMK-TEST-FIN',
            'user_id' => $staff->id,
            'customer_name' => 'Siti Aminah',
            'customer_phone' => '081234567890',
            'delivery_type' => 'diantar',
            'customer_address' => 'Jl. Melati No. 10',
            'status' => 'selesai',
            'total_amount' => 16000,
            'payment_status' => 'belum_lunas',
            'completed_at' => now(),
        ]);
        $tx->items()->create([
            'service_id' => $service->id,
            'service_name' => $service->name,
            'service_category' => $service->category,
            'unit' => $service->unit,
            'quantity' => 2,
            'price_per_unit' => $service->price,
            'subtotal' => 16000,
        ]);

        // Both active and finished orders are locked
        foreach ([$activeTx, $tx] as $order) {
            $this->assertFalse($order->canBeEdited());
            $this->assertFalse($order->canBeDeleted());

            $this->actingAs($staff)
                ->get(route('staff.transactions.show', $order))
                ->assertOk()
                ->assertDontSee('Edit Pesanan');

            $this->actingAs($staff)
                ->get(route('staff.transactions.receipt', $order))
                ->assertOk();

            $this->actingAs($staff)
                ->get(route('staff.transactions.edit', $order))
                ->assertRedirect(route('staff.transactions.show', $order))
                ->assertSessionHasErrors('status');

            $this->actingAs($staff)
                ->put(route('staff.transactions.update', $order), [
                    'customer_name' => 'Nama Baru',
                    'customer_phone' => '081234567890',
                    'delivery_type' => 'diantar',
                    'customer_address' => 'Alamat Baru',
                    'items' => [['service_id' => $service->id, 'quantity' => 3]],
                ])
                ->assertRedirect(route('staff.transactions.show', $order))
                ->assertSessionHasErrors('status');

            $this->actingAs($staff)
                ->delete(route('staff.transactions.destroy', $order))
                ->assertSessionHasErrors('status');

            $this->assertDatabaseHas('transactions', ['id' => $order->id]);
        }

        $this->assertSame('Dina Marlina', $activeTx->fresh()->customer_name);
        $this->assertSame('Siti Aminah', $tx->fresh()->customer_name);

        // Index hides Edit and Delete buttons for all recorded orders
        $this->actingAs($staff)
            ->get(route('staff.transactions.index'))
            ->assertOk()
            ->assertDontSee(route('staff.transactions.edit', $activeTx))
            ->assertDontSee(route('staff.transactions.edit', $tx))
            ->assertDontSee('>Hapus<', false);

        // Paying an existing recorded unpaid transaction is still allowed
        $this->actingAs($staff)
            ->post(route('staff.transactions.payment', $tx), [
                'payment_method' => 'tunai',
            ])
            ->assertRedirect(route('staff.transactions.show', $tx));

        $this->assertSame('lunas', $tx->fresh()->payment_status);
    }

    public function test_delivery_toggle_controls_address_and_report_hides_proof_column(): void
    {
        $staff = $this->createStaff();
        $owner = $this->createOwner();
        $service = $this->createService();

        $this->actingAs($staff)
            ->get(route('staff.transactions.create'))
            ->assertOk()
            ->assertSee('Ambil di Tempat')
            ->assertSee('Diantar')
            ->assertSee('id="pos-delivery-switch"', false)
            ->assertSee('id="pos-address-wrapper"', false);

        // Pickup order works without address and stores null address
        $this->actingAs($staff)
            ->post(route('staff.transactions.store'), [
                'customer_name' => 'Rina Marlina',
                'customer_phone' => '081234567890',
                'delivery_type' => 'diambil',
                'customer_address' => 'Alamat yang harus diabaikan',
                'items' => [['service_id' => $service->id, 'quantity' => 2]],
            ])
            ->assertSessionHasNoErrors();

        $pickupTx = Transaction::where('customer_name', 'Rina Marlina')->firstOrFail();
        $this->assertSame('diambil', $pickupTx->delivery_type);
        $this->assertNull($pickupTx->customer_address);

        $this->actingAs($staff)
            ->get(route('staff.transactions.show', $pickupTx))
            ->assertOk()
            ->assertSee('Ambil di Tempat')
            ->assertDontSee('Alamat Pengantaran');

        $this->actingAs($staff)
            ->get(route('staff.transactions.receipt', $pickupTx))
            ->assertOk()
            ->assertSee('Ambil di Tempat')
            ->assertDontSee('Alamat:');

        // Delivery order requires address
        $this->actingAs($staff)
            ->post(route('staff.transactions.store'), [
                'customer_name' => 'Andi Wijaya',
                'customer_phone' => '081299997777',
                'delivery_type' => 'diantar',
                'customer_address' => '',
                'items' => [['service_id' => $service->id, 'quantity' => 2]],
            ])
            ->assertSessionHasErrors('customer_address');

        $this->actingAs($staff)
            ->post(route('staff.transactions.store'), [
                'customer_name' => 'Andi Wijaya',
                'customer_phone' => '081299997777',
                'delivery_type' => 'diantar',
                'customer_address' => 'Jl. Cilandak Dalam No. 5',
                'items' => [['service_id' => $service->id, 'quantity' => 2]],
            ])
            ->assertSessionHasNoErrors();

        $deliveryTx = Transaction::where('customer_name', 'Andi Wijaya')->firstOrFail();
        $this->assertSame('diantar', $deliveryTx->delivery_type);
        $this->assertSame('Jl. Cilandak Dalam No. 5', $deliveryTx->customer_address);

        $this->actingAs($staff)
            ->get(route('staff.transactions.show', $deliveryTx))
            ->assertOk()
            ->assertSee('Diantar')
            ->assertSee('Jl. Cilandak Dalam No. 5');

        $this->actingAs($staff)
            ->get(route('staff.transactions.receipt', $deliveryTx))
            ->assertOk()
            ->assertSee('Diantar')
            ->assertSee('Jl. Cilandak Dalam No. 5');

        // Mark paid and check owner transaction report table has no Bukti column
        $deliveryTx->update([
            'payment_status' => 'lunas',
            'payment_method' => 'tunai',
            'payment_gateway' => 'manual',
            'payment_proof_path' => 'payment-proofs/legacy.jpg',
            'paid_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get(route('owner.reports.index'))
            ->assertOk()
            ->assertDontSee('<th class="px-5 py-3.5">Bukti</th>', false)
            ->assertDontSee('Lihat Bukti')
            ->assertSee($deliveryTx->invoice_code);
    }

    public function test_manual_payment_only_accepts_cash_and_directs_non_cash_to_midtrans(): void
    {
        $staff = $this->createStaff();
        $tx = Transaction::create([
            'invoice_code' => 'CMK-TEST-003',
            'user_id' => $staff->id,
            'customer_name' => 'Rina Marlina',
            'customer_phone' => '081234567890',
            'customer_address' => 'Jl. Test No. 3',
            'status' => 'diterima',
            'total_amount' => 24000,
            'payment_status' => 'belum_lunas',
        ]);

        // Detail page no longer shows cash proof upload input
        $this->actingAs($staff)
            ->get(route('staff.transactions.show', $tx))
            ->assertOk()
            ->assertDontSee('name="payment_proof"', false);

        // Manual QRIS rejected (must use Midtrans)
        $this->actingAs($staff)
            ->post(route('staff.transactions.payment', $tx), [
                'payment_method' => 'qris',
            ])
            ->assertSessionHasErrors('payment_method');

        // Manual Transfer rejected (must use Midtrans)
        $this->actingAs($staff)
            ->post(route('staff.transactions.payment', $tx), [
                'payment_method' => 'transfer',
            ])
            ->assertSessionHasErrors('payment_method');

        // Cash payment succeeds without proof upload
        $this->actingAs($staff)
            ->post(route('staff.transactions.payment', $tx), [
                'payment_method' => 'tunai',
                'payment_description' => 'Bayar tunai di kasir',
            ])
            ->assertRedirect(route('staff.transactions.show', $tx));

        $tx->refresh();
        $this->assertSame('lunas', $tx->payment_status);
        $this->assertSame('manual', $tx->payment_gateway);
        $this->assertSame('tunai', $tx->payment_method);
    }

    public function test_stock_logs_record_and_display_material_unit_even_after_deletion(): void
    {
        $owner = $this->createOwner();

        $this->actingAs($owner)
            ->post(route('owner.materials.store'), [
                'name' => 'Deterjen Cair',
                'category' => 'Deterjen',
                'unit' => 'Liter',
                'stock' => 10,
                'min_stock' => 3,
            ])
            ->assertRedirect(route('owner.materials.index'));

        $material = Material::firstOrFail();

        $this->actingAs($owner)
            ->post(route('owner.materials.adjust', $material), [
                'type' => 'keluar',
                'amount' => 2.5,
                'notes' => 'Pemakaian shift pagi',
            ])
            ->assertRedirect(route('owner.materials.index'));

        $this->actingAs($owner)
            ->delete(route('owner.materials.destroy', $material))
            ->assertRedirect(route('owner.materials.index'));

        $this->assertSame(3, StockLog::count());
        $this->assertTrue(StockLog::all()->every(fn ($log) => $log->unit === 'Liter'));

        $response = $this->actingAs($owner)->get(route('owner.stock-logs.index'));
        $response->assertOk();
        $response->assertSee('+10 Liter');
        $response->assertSee('-2.5 Liter');
        $response->assertSee('10 Liter');
        $response->assertSee('7.5 Liter');
    }

    public function test_customer_and_staff_name_and_phone_validation(): void
    {
        $staff = $this->createStaff();
        $owner = $this->createOwner();
        $service = $this->createService();

        // Customer name with numbers or symbols fails
        $this->actingAs($staff)
            ->post(route('staff.transactions.store'), [
                'customer_name' => 'Budi123',
                'customer_phone' => '081234567890',
                'customer_address' => 'Jl. Merdeka',
                'items' => [['service_id' => $service->id, 'quantity' => 2]],
            ])
            ->assertSessionHasErrors('customer_name');

        $this->actingAs($staff)
            ->post(route('staff.transactions.store'), [
                'customer_name' => 'Budi@Santoso!',
                'customer_phone' => '081234567890',
                'customer_address' => 'Jl. Merdeka',
                'items' => [['service_id' => $service->id, 'quantity' => 2]],
            ])
            ->assertSessionHasErrors('customer_name');

        // Customer phone not starting with 08 or 62 fails
        $this->actingAs($staff)
            ->post(route('staff.transactions.store'), [
                'customer_name' => 'Budi Santoso',
                'customer_phone' => '0215551234',
                'customer_address' => 'Jl. Merdeka',
                'items' => [['service_id' => $service->id, 'quantity' => 2]],
            ])
            ->assertSessionHasErrors('customer_phone');

        // Customer phone with dashes fails
        $this->actingAs($staff)
            ->post(route('staff.transactions.store'), [
                'customer_name' => 'Budi Santoso',
                'customer_phone' => '0812-3456-7890',
                'customer_address' => 'Jl. Merdeka',
                'items' => [['service_id' => $service->id, 'quantity' => 2]],
            ])
            ->assertSessionHasErrors('customer_phone');

        // Valid 08 and 62 succeed
        $this->actingAs($staff)
            ->post(route('staff.transactions.store'), [
                'customer_name' => 'Budi Santoso',
                'customer_phone' => '081234567890',
                'customer_address' => 'Jl. Merdeka',
                'items' => [['service_id' => $service->id, 'quantity' => 2]],
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($staff)
            ->post(route('staff.transactions.store'), [
                'customer_name' => 'Siti Aminah',
                'customer_phone' => '6281234567890',
                'customer_address' => 'Jl. Sudirman',
                'items' => [['service_id' => $service->id, 'quantity' => 1]],
            ])
            ->assertSessionHasNoErrors();

        // Staff validation (letters-only name & 08/62 phone)
        $this->actingAs($owner)
            ->post(route('owner.staff.store'), [
                'name' => 'Staff 01',
                'email' => 'bad@camank.id',
                'phone' => '07123456789',
                'password' => 'password',
            ])
            ->assertSessionHasErrors(['name', 'phone']);

        $this->actingAs($owner)
            ->post(route('owner.staff.store'), [
                'name' => 'Andi Pratama',
                'email' => 'andi@camank.id',
                'phone' => '6281298765432',
                'password' => 'password',
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_transaction_item_quantity_must_be_at_least_one(): void
    {
        $staff = $this->createStaff();
        $service = $this->createService();

        foreach ([0, 0.1, 0.5, -1] as $invalidQty) {
            $this->actingAs($staff)
                ->post(route('staff.transactions.store'), [
                    'customer_name' => 'Budi Santoso',
                    'customer_phone' => '081234567890',
                    'customer_address' => 'Jl. Merdeka',
                    'items' => [['service_id' => $service->id, 'quantity' => $invalidQty]],
                ])
                ->assertSessionHasErrors('items.0.quantity');
        }

        $this->actingAs($staff)
            ->post(route('staff.transactions.store'), [
                'customer_name' => 'Budi Santoso',
                'customer_phone' => '081234567890',
                'customer_address' => 'Jl. Merdeka',
                'items' => [['service_id' => $service->id, 'quantity' => 1.5]],
            ])
            ->assertSessionHasNoErrors();
    }
}
