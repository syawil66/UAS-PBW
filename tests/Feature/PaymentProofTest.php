<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentProofTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    private function makeOrder(User $user, array $attributes = [], array $itemAttributes = []): Order
    {
        $order = Order::factory()->create(array_merge([
            'user_id' => $user->id,
            'payment_method' => 'bank_transfer',
            'payment_status' => 'unpaid',
            'status' => 'pending',
            'total_price' => 30000,
        ], $attributes));

        OrderItem::factory()->create(array_merge([
            'order_id' => $order->id,
            'product_id' => Product::factory()->create([
                'name' => 'Roti Uji',
                'price' => 15000,
            ])->id,
            'quantity' => 2,
            'price' => 15000,
        ], $itemAttributes));

        return $order;
    }

    private function uploadProof(User $user, Order $order, UploadedFile $file)
    {
        return $this->actingAs($user)->post(route('orders.payment-proof.upload', $order), [
            'proof' => $file,
        ]);
    }

    public function test_customer_can_upload_valid_transfer_proof(): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user);

        $response = $this->uploadProof($user, $order, UploadedFile::fake()->image('bukti.jpg', 800, 600));

        $response
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $order->refresh();

        $this->assertSame('pending_verification', $order->payment_status);
        $this->assertNotSame('paid', $order->payment_status);
        $this->assertNotNull($order->payment_proof_path);
        $this->assertNotNull($order->payment_proof_uploaded_at);
        $this->assertNull($order->payment_verified_at);
        $this->assertNull($order->payment_verified_by);
        $this->assertNull($order->payment_rejection_reason);

        Storage::disk('local')->assertExists($order->payment_proof_path);
        Storage::disk('public')->assertMissing($order->payment_proof_path);
    }

    public function test_uploading_proof_never_marks_order_as_paid(): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user);

        $this->uploadProof($user, $order, UploadedFile::fake()->image('bukti.png', 800, 600))
            ->assertRedirect();

        $this->assertSame('pending_verification', $order->fresh()->payment_status);
        $this->assertNotSame('paid', $order->fresh()->payment_status);
    }

    public function test_invalid_file_type_is_rejected(): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user);

        $response = $this->uploadProof($user, $order, UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'));

        $response->assertSessionHasErrors('proof');

        $order->refresh();
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertNull($order->payment_proof_path);
        $this->assertCount(0, Storage::disk('local')->allFiles('payment-proofs'));
    }

    public function test_spoofed_image_extension_is_rejected(): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user);

        // Ekstensi .jpg tetapi isi/MIME sebenarnya bukan gambar.
        $response = $this->uploadProof($user, $order, UploadedFile::fake()->create('bukti.jpg', 100, 'application/pdf'));

        $response->assertSessionHasErrors('proof');
        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    public function test_oversized_proof_is_rejected(): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user);

        $response = $this->uploadProof(
            $user,
            $order,
            UploadedFile::fake()->image('bukti.jpg')->size((int) config('payment.proof.max_kb') + 1),
        );

        $response->assertSessionHasErrors('proof');
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertNull($order->fresh()->payment_proof_path);
    }

    public function test_upload_requires_a_file(): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user);

        $this->actingAs($user)
            ->post(route('orders.payment-proof.upload', $order), [])
            ->assertSessionHasErrors('proof');

        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }

    public function test_customer_cannot_upload_proof_for_another_customers_order(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $order = $this->makeOrder($owner);

        $this->uploadProof($intruder, $order, UploadedFile::fake()->image('bukti.jpg'))
            ->assertNotFound();

        $order->refresh();
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertNull($order->payment_proof_path);
        $this->assertCount(0, Storage::disk('local')->allFiles('payment-proofs'));
    }

    public function test_customer_cannot_view_another_customers_payment_proof(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $order = $this->makeOrder($owner, ['payment_status' => 'pending_verification']);

        Storage::disk('local')->put('payment-proofs/proof.jpg', 'private-proof');
        $order->forceFill(['payment_proof_path' => 'payment-proofs/proof.jpg'])->save();

        $this->actingAs($intruder)
            ->get(route('orders.payment-proof.show', $order))
            ->assertNotFound();

        $this->actingAs($owner)
            ->get(route('orders.payment-proof.show', $order))
            ->assertOk();
    }

    public function test_guest_cannot_access_payment_proof_routes(): void
    {
        $owner = User::factory()->create();
        $order = $this->makeOrder($owner);

        $this->get(route('orders.payment-proof.show', $order))->assertRedirect('/login');
        $this->post(route('orders.payment-proof.upload', $order))->assertRedirect('/login');
    }

    public function test_customer_cannot_upload_proof_for_cod_order(): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user, ['payment_method' => 'cod']);

        $this->uploadProof($user, $order, UploadedFile::fake()->image('bukti.jpg'))
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('error');

        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertNull($order->fresh()->payment_proof_path);
    }

    public function test_customer_cannot_upload_duplicate_proof_while_pending_verification(): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user, ['payment_status' => 'pending_verification']);

        Storage::disk('local')->put('payment-proofs/old.jpg', 'old-proof');
        $order->forceFill(['payment_proof_path' => 'payment-proofs/old.jpg'])->save();

        $this->uploadProof($user, $order, UploadedFile::fake()->image('baru.jpg'))
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('error');

        $order->refresh();
        $this->assertSame('pending_verification', $order->payment_status);
        $this->assertSame('payment-proofs/old.jpg', $order->payment_proof_path);
        Storage::disk('local')->assertExists('payment-proofs/old.jpg');
    }

    public function test_customer_can_reupload_after_valid_rejection(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $order = $this->makeOrder($user, [
            'payment_status' => 'failed',
            'payment_verified_at' => now(),
            'payment_verified_by' => $admin->id,
            'payment_rejection_reason' => 'Nominal transfer tidak sesuai.',
        ]);

        Storage::disk('local')->put('payment-proofs/old.jpg', 'old-proof');
        $order->forceFill([
            'payment_proof_path' => 'payment-proofs/old.jpg',
            'payment_proof_uploaded_at' => now()->subDay(),
        ])->save();

        $this->uploadProof($user, $order, UploadedFile::fake()->image('koreksi.jpg'))
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('pending_verification', $order->payment_status);
        $this->assertNull($order->payment_verified_at);
        $this->assertNull($order->payment_verified_by);
        $this->assertNull($order->payment_rejection_reason);
        $this->assertNotSame('payment-proofs/old.jpg', $order->payment_proof_path);
        Storage::disk('local')->assertMissing('payment-proofs/old.jpg');
        Storage::disk('local')->assertExists($order->payment_proof_path);
    }

    public function test_cancelled_order_cannot_accept_payment_proof(): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user, ['status' => 'cancelled']);

        $this->uploadProof($user, $order, UploadedFile::fake()->image('bukti.jpg'))
            ->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('error');

        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertNull($order->fresh()->payment_proof_path);
    }

    public function test_cancelled_order_receipt_does_not_offer_payment_upload(): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user, ['status' => 'cancelled']);

        $this->actingAs($user)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Pesanan ini dibatalkan.')
            ->assertDontSee('Instruksi Transfer Bank')
            ->assertDontSee('Unggah Bukti Transfer');
    }

    public function test_receipt_displays_historical_prices_and_both_statuses(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'name' => 'Croissant Butter',
            'price' => 15000,
            'stock' => 10,
        ]);

        $order = Order::factory()->create([
            'user_id' => $user->id,
            'customer_name' => 'Siti',
            'customer_phone' => '081234567890',
            'customer_address' => 'Jl. Melati 5',
            'delivery_type' => 'deliver',
            'payment_method' => 'bank_transfer',
            'payment_status' => 'pending_verification',
            'status' => 'processing',
            'total_price' => 30000,
        ]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => 15000,
        ]);

        // Harga produk berubah setelah transaksi; harga historis tidak boleh ikut berubah.
        $product->update(['price' => 99000]);

        $this->actingAs($user)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Croissant Butter')
            ->assertSee('Rp15.000')
            ->assertSee('Rp30.000')
            ->assertDontSee('Rp99.000')
            ->assertSee('Siti')
            ->assertSee('081234567890')
            ->assertSee('Jl. Melati 5')
            ->assertSee('Transfer Bank')
            ->assertSee('Menunggu Verifikasi')
            ->assertSee('Diproses')
            ->assertSee($order->transactionNumber())
            ->assertSee('Cetak Bukti Transaksi');
    }

    public function test_receipt_displays_bank_instructions_and_exact_amount(): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user);

        $this->actingAs($user)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Instruksi Transfer Bank')
            ->assertSee(config('payment.bank.name'))
            ->assertSee(config('payment.bank.account_holder'))
            ->assertSee(config('payment.bank.account_number'))
            ->assertSee('Rp30.000')
            ->assertSee('Unggah Bukti Transfer');
    }

    public function test_receipt_displays_rejection_reason_and_allows_reupload(): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user, [
            'payment_status' => 'failed',
            'payment_rejection_reason' => 'Bukti transfer tidak terbaca.',
            'payment_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Bukti pembayaran ditolak')
            ->assertSee('Bukti transfer tidak terbaca.')
            ->assertSee('Unggah Ulang Bukti Transfer');
    }

    public function test_customer_cannot_update_payment_status_directly(): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder($user);

        // Tidak ada route update pesanan untuk pelanggan.
        $this->actingAs($user)
            ->post(route('orders.show', $order), ['payment_status' => 'paid'])
            ->assertStatus(405);

        $this->assertSame('unpaid', $order->fresh()->payment_status);
    }
}
