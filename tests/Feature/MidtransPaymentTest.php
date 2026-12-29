<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransPaymentTest extends TestCase
{
    use RefreshDatabase;

    private string $serverKey = 'SB-Mid-server-TESTKEY123';

    private string $clientKey = 'SB-Mid-client-TESTKEY123';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.midtrans.server_key' => $this->serverKey,
            'services.midtrans.client_key' => $this->clientKey,
            'services.midtrans.is_production' => false,
            'services.midtrans.expiry_minutes' => 1440,
        ]);
    }

    private function createStaff(): User
    {
        return User::factory()->create([
            'name' => 'Budi Kasir',
            'phone' => '081234567890',
            'role' => 'staff',
            'is_active' => true,
        ]);
    }

    private function createOwner(): User
    {
        return User::factory()->create([
            'name' => 'Pemilik Usaha',
            'phone' => '081299998888',
            'role' => 'owner',
            'is_active' => true,
        ]);
    }

    private function createTransactionWithDecimalItem(User $staff): Transaction
    {
        $service = Service::create([
            'name' => 'Cuci Setrika Reguler',
            'category' => 'kiloan',
            'unit' => 'kg',
            'price' => 8000,
            'estimated_duration' => '2 Hari',
            'is_active' => true,
        ]);

        $tx = Transaction::create([
            'invoice_code' => 'CMK-20261228-001',
            'user_id' => $staff->id,
            'customer_name' => 'Rina Marlina',
            'customer_phone' => '081234567890',
            'customer_address' => 'Jl. Lebak Bulus No. 13',
            'status' => 'diterima',
            'total_amount' => 28000,
            'payment_status' => 'belum_lunas',
        ]);

        $tx->items()->create([
            'service_id' => $service->id,
            'service_name' => $service->name,
            'service_category' => $service->category,
            'unit' => $service->unit,
            'quantity' => 3.5,
            'price_per_unit' => 8000,
            'subtotal' => 28000,
        ]);

        return $tx;
    }

    private function makeSignature(string $orderId, string $statusCode, string $grossAmount): string
    {
        return hash('sha512', $orderId . $statusCode . $grossAmount . $this->serverKey);
    }

    public function test_only_staff_can_access_midtrans_payment_endpoints(): void
    {
        $staff = $this->createStaff();
        $owner = $this->createOwner();
        $tx = $this->createTransactionWithDecimalItem($staff);

        // Guest redirected to login
        $this->post(route('staff.transactions.midtrans.create', $tx))
            ->assertRedirect(route('login'));

        // Owner forbidden
        $this->actingAs($owner)
            ->post(route('staff.transactions.midtrans.create', $tx))
            ->assertForbidden();

        $this->actingAs($owner)
            ->post(route('staff.transactions.midtrans.sync', $tx))
            ->assertForbidden();

        $this->actingAs($owner)
            ->post(route('staff.transactions.midtrans.cancel', $tx))
            ->assertForbidden();
    }

    public function test_staff_can_create_midtrans_snap_transaction_with_decimal_quantity(): void
    {
        $staff = $this->createStaff();
        $tx = $this->createTransactionWithDecimalItem($staff);

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-abc-123',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-abc-123',
            ], 201),
        ]);

        $this->actingAs($staff)
            ->post(route('staff.transactions.midtrans.create', $tx))
            ->assertRedirect(route('staff.transactions.show', $tx))
            ->assertSessionHas('open_midtrans', true);

        Http::assertSent(function ($request) {
            $body = $request->data();

            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $body['transaction_details']['gross_amount'] === 28000
                && $body['item_details'][0]['quantity'] === 1
                && $body['item_details'][0]['price'] === 28000
                && str_contains($body['item_details'][0]['name'], '3.5 kg');
        });

        $tx->refresh();
        $this->assertSame('midtrans', $tx->payment_gateway);
        $this->assertSame('pending', $tx->gateway_status);
        $this->assertSame('snap-token-abc-123', $tx->snap_token);
        $this->assertNotNull($tx->gateway_order_id);
        $this->assertNotNull($tx->gateway_expired_at);

        // Second call without regenerate reuses existing active token
        Http::assertSentCount(1);
        $this->actingAs($staff)
            ->postJson(route('staff.transactions.midtrans.create', $tx))
            ->assertOk()
            ->assertJson([
                'snap_token' => 'snap-token-abc-123',
                'reused' => true,
            ]);
        Http::assertSentCount(1);
    }

    public function test_webhook_verifies_signature_and_marks_transaction_paid(): void
    {
        $staff = $this->createStaff();
        $tx = $this->createTransactionWithDecimalItem($staff);
        $orderId = 'CMK-20261228-001-120000-ABCD';
        $tx->update([
            'payment_gateway' => 'midtrans',
            'gateway_order_id' => $orderId,
            'gateway_status' => 'pending',
            'snap_token' => 'token-123',
        ]);

        // Invalid signature rejected
        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => '28000.00',
            'signature_key' => 'invalid-signature',
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
        ])->assertForbidden();

        $this->assertSame('belum_lunas', $tx->fresh()->payment_status);

        // Mismatched amount rejected
        $badSig = $this->makeSignature($orderId, '200', '10000.00');
        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => '10000.00',
            'signature_key' => $badSig,
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
        ])->assertStatus(422);

        $this->assertSame('belum_lunas', $tx->fresh()->payment_status);

        // Valid QRIS settlement succeeds
        $validSig = $this->makeSignature($orderId, '200', '28000.00');
        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => '28000.00',
            'signature_key' => $validSig,
            'transaction_id' => 'mid-tx-999',
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'acquirer' => 'gopay',
        ])->assertOk()->assertJson([
            'status' => 'ok',
            'payment_status' => 'lunas',
        ]);

        $tx->refresh();
        $this->assertSame('lunas', $tx->payment_status);
        $this->assertSame('qris', $tx->payment_method);
        $this->assertSame('midtrans', $tx->payment_gateway);
        $this->assertSame('qris_gopay', $tx->payment_channel);
        $this->assertSame('mid-tx-999', $tx->gateway_transaction_id);
        $this->assertNotNull($tx->paid_at);

        // Stale expire callback does not downgrade already-paid transaction
        $expireSig = $this->makeSignature($orderId, '202', '28000.00');
        $this->postJson(route('webhooks.midtrans'), [
            'order_id' => $orderId,
            'status_code' => '202',
            'gross_amount' => '28000.00',
            'signature_key' => $expireSig,
            'transaction_status' => 'expire',
            'payment_type' => 'qris',
        ])->assertOk();

        $this->assertSame('lunas', $tx->fresh()->payment_status);

        // Owner report shows the Midtrans transaction
        $owner = $this->createOwner();
        $this->actingAs($owner)
            ->get(route('owner.reports.index'))
            ->assertOk()
            ->assertSee($tx->invoice_code)
            ->assertSee('Midtrans');

        // Cannot overwrite Midtrans-paid transaction with manual cash
        $this->actingAs($staff)
            ->post(route('staff.transactions.payment', $tx), [
                'payment_method' => 'tunai',
            ])
            ->assertSessionHasErrors('payment_method');

        $this->assertSame('midtrans', $tx->fresh()->payment_gateway);
    }

    public function test_staff_can_sync_status_and_switch_pending_gateway_to_cash(): void
    {
        $staff = $this->createStaff();
        $tx = $this->createTransactionWithDecimalItem($staff);
        $orderId = 'CMK-20261228-001-130000-EFGH';
        $tx->update([
            'payment_gateway' => 'midtrans',
            'gateway_order_id' => $orderId,
            'gateway_status' => 'pending',
            'snap_token' => 'token-pending',
            'gateway_expired_at' => now()->addDay(),
        ]);

        Http::fake([
            "https://api.sandbox.midtrans.com/v2/{$orderId}/status" => Http::response([
                'status_code' => '200',
                'order_id' => $orderId,
                'gross_amount' => '28000.00',
                'transaction_id' => 'va-tx-111',
                'transaction_status' => 'settlement',
                'payment_type' => 'bank_transfer',
                'va_numbers' => [['bank' => 'bca', 'va_number' => '1234567890']],
            ], 200),
            'https://api.sandbox.midtrans.com/v2/*/cancel' => Http::response(['status_code' => '200'], 200),
        ]);

        $this->actingAs($staff)
            ->post(route('staff.transactions.midtrans.sync', $tx))
            ->assertRedirect(route('staff.transactions.show', $tx));

        $tx->refresh();
        $this->assertSame('lunas', $tx->payment_status);
        $this->assertSame('transfer', $tx->payment_method);
        $this->assertSame('bca_va', $tx->payment_channel);

        // New transaction with pending Midtrans -> switch to manual cash cancels pending Midtrans
        $tx2 = Transaction::create([
            'invoice_code' => 'CMK-20261228-002',
            'user_id' => $staff->id,
            'customer_name' => 'Andi Wijaya',
            'customer_phone' => '081277778888',
            'customer_address' => 'Jl. Cilandak No. 5',
            'status' => 'diterima',
            'total_amount' => 16000,
            'payment_status' => 'belum_lunas',
            'payment_gateway' => 'midtrans',
            'gateway_order_id' => 'CMK-20261228-002-130500-XYZW',
            'gateway_status' => 'pending',
            'snap_token' => 'token-cancel-me',
            'gateway_expired_at' => now()->addDay(),
        ]);

        $this->actingAs($staff)
            ->post(route('staff.transactions.payment', $tx2), [
                'payment_method' => 'tunai',
                'payment_description' => 'Ganti bayar tunai di kasir',
            ])
            ->assertRedirect(route('staff.transactions.show', $tx2));

        $tx2->refresh();
        $this->assertSame('lunas', $tx2->payment_status);
        $this->assertSame('tunai', $tx2->payment_method);
        $this->assertSame('manual', $tx2->payment_gateway);
        $this->assertSame('cancel', $tx2->gateway_status);
        $this->assertNull($tx2->snap_token);

        Http::assertSent(fn ($req) => str_ends_with($req->url(), '/CMK-20261228-002-130500-XYZW/cancel'));
    }

    public function test_updating_total_resets_unpaid_midtrans_and_blocks_paid_total_change(): void
    {
        $staff = $this->createStaff();
        $tx = $this->createTransactionWithDecimalItem($staff);
        $serviceId = $tx->items()->first()->service_id;

        $tx->update([
            'payment_gateway' => 'midtrans',
            'gateway_order_id' => 'CMK-20261228-001-140000-ABCD',
            'gateway_status' => 'pending',
            'snap_token' => 'old-token',
            'gateway_expired_at' => now()->addDay(),
        ]);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/*/cancel' => Http::response(['status_code' => '200'], 200),
        ]);

        // Unpaid: changing quantity resets active Midtrans order
        $this->actingAs($staff)
            ->put(route('staff.transactions.update', $tx), [
                'customer_name' => 'Rina Marlina',
                'customer_phone' => '081234567890',
                'customer_address' => 'Jl. Lebak Bulus No. 13',
                'items' => [['service_id' => $serviceId, 'quantity' => 5]],
            ])
            ->assertRedirect(route('staff.transactions.show', $tx));

        $tx->refresh();
        $this->assertSame(40000, $tx->total_amount);
        $this->assertNull($tx->gateway_order_id);
        $this->assertNull($tx->snap_token);

        // Paid: changing total is blocked
        $tx->update([
            'payment_status' => 'lunas',
            'payment_method' => 'qris',
            'payment_gateway' => 'midtrans',
            'paid_at' => now(),
        ]);

        $this->actingAs($staff)
            ->put(route('staff.transactions.update', $tx), [
                'customer_name' => 'Rina Marlina',
                'customer_phone' => '081234567890',
                'customer_address' => 'Jl. Lebak Bulus No. 13',
                'items' => [['service_id' => $serviceId, 'quantity' => 2]],
            ])
            ->assertSessionHasErrors('items');

        $this->assertSame(40000, $tx->fresh()->total_amount);
    }
}
