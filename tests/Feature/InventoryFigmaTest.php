<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\InventoryLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryFigmaTest extends TestCase
{
    use RefreshDatabase;

    private function item(array $overrides = []): InventoryItem
    {
        return InventoryItem::create(array_merge([
            'name' => 'Nutrisi AB Mix 5 Liter',
            'category' => 'nutrisi',
            'sku' => 'NUT-TEST',
            'unit' => 'liter',
            'stock' => 5,
            'min_stock' => 2,
        ], $overrides));
    }

    public function test_daftar_inventaris_menampilkan_kartu_sesuai_figma(): void
    {
        $item = $this->item();

        $this->actingAs(User::factory()->create(['role' => 'owner']))
            ->get('/inventory')
            ->assertOk()
            ->assertSee($item->name)
            ->assertSee('Nutrisi &amp; Instalasi', false)
            ->assertSee('Min. Stok')
            ->assertSee('Edit Stok');
    }

    public function test_input_pembelian_menambah_stok_dan_mencatat_barang_masuk(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'owner']))
            ->post(route('inventory.store'), [
                'name' => 'Nutrisi AB Mix 5 Liter',
                'category' => 'nutrisi',
                'quantity' => 2,
                'unit' => 'liter',
                'purchase_date' => '2026-12-06',
                'price' => 85000,
                'note' => 'Supplier A',
            ])
            ->assertRedirect(route('inventory.index'));

        $item = InventoryItem::where('name', 'Nutrisi AB Mix 5 Liter')->firstOrFail();

        $this->assertSame(2, $item->stock);
        $this->assertSame('nutrisi', $item->category);
        $this->assertDatabaseHas('inventory_logs', [
            'inventory_item_id' => $item->id,
            'type' => 'in',
            'quantity' => 2,
        ]);
    }

    public function test_edit_stok_tambah_menambah_stok_dan_mencatat_barang_masuk(): void
    {
        $item = $this->item();

        $this->actingAs(User::factory()->create(['role' => 'owner']))
            ->post(route('inventory.stok', $item), [
                'mode' => 'tambah',
                'quantity' => 4,
                'tanggal' => '2026-12-06',
                'note' => 'Pembelian rutin',
            ])
            ->assertRedirect(route('inventory.index'));

        $this->assertSame(9, $item->fresh()->stock);
        $this->assertDatabaseHas('inventory_logs', [
            'inventory_item_id' => $item->id,
            'type' => 'in',
            'quantity' => 4,
            'purchase_date' => '2026-12-06 00:00:00',
        ]);
    }

    public function test_edit_stok_kurangi_mencatat_pemakaian_dan_penggunaannya(): void
    {
        $item = $this->item();

        $this->actingAs(User::factory()->create(['role' => 'pekerja']))
            ->post(route('inventory.stok', $item), [
                'mode' => 'kurang',
                'quantity' => 2,
                'tanggal' => '2026-12-06',
                'used_for' => 'Meja 01 - Selada',
                'note' => 'Pemakaian rutin',
            ])
            ->assertRedirect(route('inventory.index'));

        $this->assertSame(3, $item->fresh()->stock);
        $this->assertDatabaseHas('inventory_logs', [
            'inventory_item_id' => $item->id,
            'type' => 'out',
            'quantity' => 2,
            'used_for' => 'Meja 01 - Selada',
        ]);
    }

    public function test_pemakaian_melebihi_stok_ditolak(): void
    {
        $item = $this->item();

        $this->actingAs(User::factory()->create())
            ->post(route('inventory.stok', $item), [
                'mode' => 'kurang',
                'quantity' => 99,
                'tanggal' => '2026-12-06',
                'used_for' => 'Meja 01 - Selada',
            ])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(5, $item->fresh()->stock);
    }

    public function test_laporan_mingguan_bisa_difilter_masuk_dan_keluar(): void
    {
        $item = $this->item();

        InventoryLog::create([
            'inventory_item_id' => $item->id,
            'type' => 'in',
            'quantity' => 10,
            'purchase_date' => '2026-12-05',
        ]);

        InventoryLog::create([
            'inventory_item_id' => $item->id,
            'type' => 'out',
            'quantity' => 4,
            'purchase_date' => '2026-12-05',
            'note' => 'Pemakaian',
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/inventory/laporan?aliran=masuk&dari=2026-12-01&sampai=2026-12-07')
            ->assertOk()
            ->assertSee('Barang Masuk')
            ->assertSee('Daftar Barang Masuk')
            ->assertSeeInOrder(['1', 'Item']);

        $this->actingAs($user)
            ->get('/inventory/laporan?aliran=keluar&dari=2026-12-01&sampai=2026-12-07')
            ->assertOk()
            ->assertSee('Barang Keluar')
            ->assertSee('Daftar Barang Keluar')
            ->assertSeeInOrder(['1', 'Item']);
    }

    public function test_pekerja_hanya_bisa_mengurangi_stok(): void
    {
        $item = $this->item();
        $pekerja = User::factory()->create(['role' => 'pekerja']);

        $this->actingAs($pekerja)
            ->get('/inventory')
            ->assertOk()
            ->assertSee('Edit Stok')
            ->assertDontSee('Tambah Barang');

        $this->actingAs($pekerja)
            ->get(route('inventory.stok.edit', ['inventory' => $item, 'mode' => 'tambah']))
            ->assertOk()
            ->assertSee('Kurangi (Pemakaian)')
            ->assertDontSee('Tambah Stok');

        $this->actingAs($pekerja)
            ->post(route('inventory.stok', $item), [
                'mode' => 'tambah',
                'quantity' => 5,
                'tanggal' => '2026-12-06',
            ])
            ->assertForbidden();

        $this->assertSame(5, $item->fresh()->stock);
    }

    public function test_pekerja_tidak_bisa_membuat_barang_atau_mencatat_barang_masuk(): void
    {
        $pekerja = User::factory()->create(['role' => 'pekerja']);

        $this->actingAs($pekerja)
            ->get(route('inventory.create'))
            ->assertForbidden();

        $this->actingAs($pekerja)
            ->post(route('inventory.store'), [
                'name' => 'Nutrisi Baru',
                'category' => 'nutrisi',
                'quantity' => 5,
                'unit' => 'liter',
                'purchase_date' => '2026-12-06',
            ])
            ->assertForbidden();

        $item = $this->item();

        $this->actingAs($pekerja)
            ->post(route('inventory.logs.store'), [
                'inventory_item_id' => $item->id,
                'type' => 'in',
                'quantity' => 5,
            ])
            ->assertForbidden();

        $this->assertSame(5, $item->fresh()->stock);
    }
}
