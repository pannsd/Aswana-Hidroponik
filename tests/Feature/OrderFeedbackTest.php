<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderFeedbackTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);
    }

    private function orderPayload(array $overrides = []): array
    {
        return array_merge([
            'nama_pesanan' => 'Order Resto Sehat Alami',
            'nama_penerima' => 'Ibu Ratna',
            'total_harga' => '375.000',
            'tanggal_pesanan' => '2026-12-24',
            'jam_pesanan' => '09:30',
            'items' => [
                ['nama_tanaman' => 'Selada', 'jumlah_ikat' => 4],
                ['nama_tanaman' => 'Pakcoy', 'jumlah_ikat' => 2],
            ],
        ], $overrides);
    }

    private function orderCode(Order $order): string
    {
        return '#ORD-' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);
    }

    private function createOrder(User $owner): Order
    {
        $order = Order::create([
            'user_id' => $owner->id,
            'nama_pesanan' => 'Order Catering #04',
            'nama_penerima' => 'Chef Anton',
            'total_harga' => 250000,
            'total_jenis' => 1,
            'total_ikat' => 3,
            'tanggal_pesanan' => '2026-12-24',
            'jam_pesanan' => '10:00',
            'status' => 'perlu_dipersiapkan',
        ]);

        $order->items()->create(['nama_tanaman' => 'Bayam', 'jumlah_ikat' => 3]);

        return $order;
    }

    public function test_input_pesanan_menampilkan_toast_sukses_dengan_kode_dan_aksi_detail(): void
    {
        $owner = $this->owner();

        $response = $this->actingAs($owner)
            ->post(route('pesanan.store'), $this->orderPayload());

        $order = Order::firstOrFail();
        $code = $this->orderCode($order);

        $response->assertRedirect(route('pesanan'))
            ->assertSessionHas('success', 'Pesanan berhasil disimpan')
            ->assertSessionHas('toast_detail', $code . ' • Ibu Ratna')
            ->assertSessionHas('toast_action_url', route('pesanan.show', $order))
            ->assertSessionHas('toast_action_label', 'Lihat Detail');

        $this->get(route('pesanan'))
            ->assertOk()
            ->assertSee('Pesanan berhasil disimpan')
            ->assertSee($code . ' • Ibu Ratna')
            ->assertSee('Lihat Detail')
            ->assertSee('id="appToast"', false);
    }

    public function test_validasi_gagal_menampilkan_toast_dan_ringkasan_error_di_form(): void
    {
        $owner = $this->owner();

        $response = $this->actingAs($owner)
            ->from(route('pesanan.create'))
            ->followingRedirects()
            ->post(route('pesanan.store'), $this->orderPayload(['nama_penerima' => '']));

        $response->assertOk()
            ->assertSee('Data belum bisa disimpan')
            ->assertSee('Nama penerima wajib diisi.')
            ->assertSee('ord-err-sticky')
            ->assertSee('id="appToast"', false);
    }

    public function test_edit_pesanan_menampilkan_toast_sukses(): void
    {
        $owner = $this->owner();
        $order = $this->createOrder($owner);

        $response = $this->actingAs($owner)
            ->patch(route('pesanan.update', $order), $this->orderPayload(['nama_penerima' => 'Chef Anton']));

        $response->assertRedirect(route('pesanan.show', $order))
            ->assertSessionHas('success', 'Perubahan pesanan tersimpan')
            ->assertSessionHas('toast_detail', $this->orderCode($order) . ' • Chef Anton');
    }

    public function test_batalkan_pesanan_menampilkan_toast_sukses(): void
    {
        $owner = $this->owner();
        $order = $this->createOrder($owner);

        $response = $this->actingAs($owner)
            ->delete(route('pesanan.destroy', $order));

        $response->assertRedirect(route('pesanan'))
            ->assertSessionHas('success', 'Pesanan dibatalkan')
            ->assertSessionHas('toast_detail', $this->orderCode($order) . ' • Chef Anton');

        $this->assertSame('dibatalkan', $order->fresh()->status);
    }

    public function test_ubah_status_menampilkan_toast_dengan_status_baru(): void
    {
        $owner = $this->owner();
        $order = $this->createOrder($owner);

        $response = $this->actingAs($owner)
            ->patch(route('pesanan.status', $order), ['status' => 'diproses']);

        $response->assertRedirect(route('pesanan'))
            ->assertSessionHas('success', 'Status pesanan diperbarui')
            ->assertSessionHas('toast_detail', $this->orderCode($order) . ' • Diproses');
    }

    public function test_detail_pesanan_tombol_batalkan_memakai_gaya_dan_state_loading(): void
    {
        $owner = $this->owner();
        $order = $this->createOrder($owner);

        $this->actingAs($owner)
            ->get(route('pesanan.show', $order))
            ->assertOk()
            ->assertSee('class="ord-detail-cancel"', false)
            ->assertSee('Membatalkan...', false)
            ->assertDontSee('onsubmit="return confirm', false);

        $order->update(['status' => 'dibatalkan']);

        $this->get(route('pesanan.show', $order))
            ->assertOk()
            ->assertDontSee('Batalkan Pesanan');
    }
}
