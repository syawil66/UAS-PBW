<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPaymentVerificationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['is_admin' => true]);
        Storage::fake('local');
    }

    private function makeOrder(array $attributes = []): Order
    {
        return Order::factory()->create(array_merge([
            'payment_method' => 'bank_transfer',
            'payment_status' => 'pending_verification',
            'status' => 'pending',
            'total_price' => 30000,
        ], $attributes));
    }

    private function attachProof(Order $order, string $path = 'payment-proofs/proof.jpg'): Order
    {
        Storage::disk('local')->put($path, 'fake-proof');

        $order->forceFill([
            'payment_proof_path' => $path,
            'payment_proof_uploaded_at' => now(),
        ])->save();

        return $order;
    }

    public function test_admin_can_view_pending_verification_orders(): void
    {
        $this->makeOrder([
            'customer_name' => 'Pelanggan Pending',
            'payment_status' => 'pending_verification',
        ]);

        $this->makeOrder([
            'customer_name' => 'Pelanggan Belum Bayar',
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($this->admin)
            ->get('/admin/orders?payment_status=pending_verification')
            ->assertOk()
            ->assertSee('Pelanggan Pending')
            ->assertDontSee('Pelanggan Belum Bayar');
    }

    public function test_admin_can_view_order_detail_with_payment_verification_panel(): void
    {
        $order = $this->attachProof($this->makeOrder(['customer_name' => 'Andi']));

        $this->actingAs($this->admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Andi')
            ->assertSee('Transfer Bank')
            ->assertSee('Rp30.000')
            ->assertSee('Pembayaran: Menunggu Verifikasi')
            ->assertSee('Pesanan: Menunggu')
            ->assertSee('Lihat Bukti Transfer')
            ->assertSee('Konfirmasi Pembayaran (Lunas)');
    }

    public function test_admin_can_view_uploaded_payment_proof(): void
    {
        $order = $this->attachProof($this->makeOrder());

        $this->actingAs($this->admin)
            ->get(route('admin.orders.payment-proof', $order))
            ->assertOk();
    }

    public function test_admin_proof_route_returns_not_found_when_file_is_missing(): void
    {
        $order = $this->makeOrder(['payment_proof_path' => 'payment-proofs/missing.jpg']);

        $this->actingAs($this->admin)
            ->get(route('admin.orders.payment-proof', $order))
            ->assertNotFound();
    }

    public function test_admin_can_confirm_valid_bank_transfer_payment(): void
    {
        $order = $this->attachProof($this->makeOrder());

        $this->actingAs($this->admin)
            ->patch(route('admin.orders.payment.confirm', $order))
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('success');

        $order->refresh();

        $this->assertSame('paid', $order->payment_status);
        $this->assertNotNull($order->payment_verified_at);
        $this->assertSame($this->admin->id, $order->payment_verified_by);
        $this->assertNull($order->payment_rejection_reason);
    }

    public function test_admin_cannot_confirm_payment_without_proof(): void
    {
        $order = $this->makeOrder(['payment_status' => 'pending_verification']);

        $this->actingAs($this->admin)
            ->patch(route('admin.orders.payment.confirm', $order))
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('error');

        $this->assertSame('pending_verification', $order->fresh()->payment_status);
    }

    public function test_admin_cannot_confirm_cancelled_order(): void
    {
        $order = $this->attachProof($this->makeOrder(['status' => 'cancelled']));

        $this->actingAs($this->admin)
            ->patch(route('admin.orders.payment.confirm', $order))
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('error');

        $this->assertSame('pending_verification', $order->fresh()->payment_status);
        $this->assertNull($order->fresh()->payment_verified_at);
    }

    public function test_cancelled_order_detail_hides_payment_verification_actions(): void
    {
        $order = $this->attachProof($this->makeOrder(['status' => 'cancelled']));

        $this->actingAs($this->admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Pesanan ini dibatalkan.')
            ->assertDontSee('Konfirmasi Pembayaran (Lunas)')
            ->assertDontSee('Tolak Bukti Pembayaran');
    }

    public function test_admin_cannot_confirm_already_paid_order(): void
    {
        $order = $this->attachProof($this->makeOrder(['payment_status' => 'paid']));

        $this->actingAs($this->admin)
            ->patch(route('admin.orders.payment.confirm', $order))
            ->assertSessionHas('error');

        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_admin_can_reject_invalid_payment_proof_with_reason(): void
    {
        $order = $this->attachProof($this->makeOrder());

        $this->actingAs($this->admin)
            ->patch(route('admin.orders.payment.reject', $order), [
                'reason' => 'Nominal transfer tidak sesuai dengan total pesanan.',
            ])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('success');

        $order->refresh();

        $this->assertSame('failed', $order->payment_status);
        $this->assertSame('Nominal transfer tidak sesuai dengan total pesanan.', $order->payment_rejection_reason);
        $this->assertNotNull($order->payment_verified_at);
        $this->assertSame($this->admin->id, $order->payment_verified_by);
    }

    public function test_rejection_requires_a_reason(): void
    {
        $order = $this->attachProof($this->makeOrder());

        $this->actingAs($this->admin)
            ->patch(route('admin.orders.payment.reject', $order), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertSame('pending_verification', $order->fresh()->payment_status);
        $this->assertNull($order->fresh()->payment_rejection_reason);
    }

    public function test_admin_cannot_reject_already_paid_order(): void
    {
        $order = $this->attachProof($this->makeOrder(['payment_status' => 'paid']));

        $this->actingAs($this->admin)
            ->patch(route('admin.orders.payment.reject', $order), ['reason' => 'Terlambat ditolak.'])
            ->assertSessionHas('error');

        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_rejection_reason_is_visible_to_customer(): void
    {
        $customer = User::factory()->create();
        $order = $this->makeOrder([
            'user_id' => $customer->id,
            'payment_status' => 'failed',
            'payment_rejection_reason' => 'Bukti transfer tidak terbaca.',
            'payment_verified_at' => now(),
            'payment_verified_by' => $this->admin->id,
        ]);

        $this->actingAs($customer)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Bukti pembayaran ditolak')
            ->assertSee('Bukti transfer tidak terbaca.');
    }

    public function test_admin_can_mark_cod_payment_as_paid(): void
    {
        $order = $this->makeOrder([
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.orders.payment.cod-paid', $order))
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('success');

        $order->refresh();

        $this->assertSame('paid', $order->payment_status);
        $this->assertNotNull($order->payment_verified_at);
        $this->assertSame($this->admin->id, $order->payment_verified_by);
    }

    public function test_admin_cannot_mark_cancelled_cod_order_as_paid(): void
    {
        $order = $this->makeOrder([
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'status' => 'cancelled',
        ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.orders.payment.cod-paid', $order))
            ->assertSessionHas('error');

        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    public function test_cod_action_cannot_be_used_for_bank_transfer_order(): void
    {
        $order = $this->makeOrder([
            'payment_method' => 'bank_transfer',
            'payment_status' => 'unpaid',
        ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.orders.payment.cod-paid', $order))
            ->assertSessionHas('error');

        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    public function test_non_admin_cannot_access_payment_verification_actions(): void
    {
        $customer = User::factory()->create();
        $order = $this->attachProof($this->makeOrder());

        $this->actingAs($customer)
            ->patch(route('admin.orders.payment.confirm', $order))
            ->assertForbidden();

        $this->actingAs($customer)
            ->patch(route('admin.orders.payment.reject', $order), ['reason' => 'Mencoba menolak.'])
            ->assertForbidden();

        $this->actingAs($customer)
            ->get(route('admin.orders.payment-proof', $order))
            ->assertForbidden();

        $this->assertSame('pending_verification', $order->fresh()->payment_status);
    }

    public function test_guest_is_redirected_from_payment_verification_actions(): void
    {
        $order = $this->attachProof($this->makeOrder());

        $this->patch(route('admin.orders.payment.confirm', $order))->assertRedirect('/login');
        $this->get(route('admin.orders.payment-proof', $order))->assertRedirect('/login');
    }
}
