<?php

namespace Tests\Feature;

use App\Models\BatchPlant;
use App\Models\InventoryItem;
use App\Models\Plant;
use App\Models\PlantBatch;
use App\Models\PlantingTable;
use App\Models\SemaiEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlantingModuleTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create(['role' => 'owner']);
    }

    private function benih(int $stock = 15, string $jalur = 'pindah'): Plant
    {
        $item = InventoryItem::create([
            'name' => 'Benih Uji',
            'category' => 'benih',
            'sku' => 'BENIH-UJI-' . uniqid(),
            'unit' => 'butir',
            'stock' => $stock,
            'min_stock' => 0,
        ]);

        return Plant::create([
            'nama' => 'Tanaman Uji ' . uniqid(),
            'jalur' => $jalur,
            'benih_item_id' => $item->id,
        ]);
    }

    private function meja(string $kode): PlantingTable
    {
        return PlantingTable::create([
            'kode_meja' => $kode,
            'kapasitas_lubang' => 0,
            'jumlah_baris' => 8,
        ]);
    }

    public function test_meja_bisa_dibuat_diedit_dan_selalu_8_baris(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post(route('meja.store'), [
            'kode_meja' => 'MEJA-99',
            'keterangan' => 'Meja pengujian',
        ])->assertRedirect(route('meja.index'));

        $meja = PlantingTable::where('kode_meja', 'MEJA-99')->firstOrFail();
        $this->assertSame(8, (int) $meja->jumlah_baris);

        $this->actingAs($user)->put(route('meja.update', $meja), [
            'kode_meja' => 'MEJA-99',
            'keterangan' => 'Keterangan diperbarui',
        ])->assertRedirect(route('meja.index'));

        $this->assertSame('Keterangan diperbarui', $meja->fresh()->keterangan);
    }

    public function test_semai_memotong_stok_dan_stok_kurang_ditolak(): void
    {
        $user = $this->user();
        $plant = $this->benih(15);
        $item = $plant->benihItem;

        $this->actingAs($user)->post(route('batches.store'), [
            'tanggal_semai' => now()->toDateString(),
            'nama' => 'Batch Uji',
            'items' => [[
                'plant_id' => $plant->id,
                'jumlah_butir' => 10,
                'tempat_semai' => 'Tray A',
            ]],
        ])->assertRedirect(route('tables.index'));

        $batch = PlantBatch::where('nama', 'Batch Uji')->firstOrFail();
        $this->assertSame(5, (int) $item->fresh()->stock);
        $this->assertDatabaseHas('inventory_logs', [
            'inventory_item_id' => $item->id,
            'type' => 'out',
            'quantity' => 10,
        ]);

        $this->actingAs($user)
            ->from(route('tables.index'))
            ->post(route('semai.store', $batch), [
                'plant_id' => $plant->id,
                'jumlah_butir' => 20,
            ])
            ->assertRedirect(route('tables.index'))
            ->assertSessionHasErrors('jumlah_butir');

        $this->assertSame(5, (int) $item->fresh()->stock);
        $this->assertSame(1, SemaiEntry::count());
    }

    public function test_tanam_tidak_memotong_stok_dan_gagal_semai_tidak_kembali(): void
    {
        $user = $this->user();
        $plant = $this->benih(15);
        $meja = $this->meja('MEJA-01');

        $this->actingAs($user)->post(route('batches.store'), [
            'tanggal_semai' => now()->toDateString(),
            'nama' => 'Batch Tanam',
            'items' => [[
                'plant_id' => $plant->id,
                'jumlah_butir' => 10,
            ]],
        ])->assertRedirect(route('tables.index'));

        $entry = SemaiEntry::firstOrFail();

        $this->actingAs($user)->post(route('semai.plant', $entry), [
            'planting_table_id' => $meja->id,
            'baris_dari' => 1,
            'baris_sampai' => 2,
            'jumlah_hidup' => 4,
            'selesai' => 1,
        ])->assertRedirect();

        $entry->refresh();
        $this->assertSame(4, (int) $entry->jumlah_ditanam);
        $this->assertSame(6, (int) $entry->jumlah_gagal);
        $this->assertSame(0, $entry->sisa);
        $this->assertSame(5, (int) $plant->benihItem->fresh()->stock);

        $this->assertDatabaseHas('batch_plants', [
            'semai_entry_id' => $entry->id,
            'planting_table_id' => $meja->id,
            'zona' => 'awal',
            'baris_dari' => 1,
            'baris_sampai' => 2,
            'jumlah_lubang' => 4,
        ]);
    }

    public function test_pindah_sebagian_dan_panen_tidak_menyentuh_stok(): void
    {
        $user = $this->user();
        $plant = $this->benih(20);
        $mejaAwal = $this->meja('MEJA-01');
        $mejaBesar = $this->meja('MEJA-02');

        $this->actingAs($user)->post(route('batches.store'), [
            'tanggal_semai' => now()->toDateString(),
            'nama' => 'Batch Pindah',
            'items' => [[
                'plant_id' => $plant->id,
                'jumlah_butir' => 10,
            ]],
        ])->assertRedirect(route('tables.index'));

        $entry = SemaiEntry::firstOrFail();

        $this->actingAs($user)->post(route('semai.plant', $entry), [
            'planting_table_id' => $mejaAwal->id,
            'baris_dari' => 1,
            'baris_sampai' => 1,
            'jumlah_hidup' => 6,
        ])->assertRedirect();

        $awal = BatchPlant::firstOrFail();
        $this->assertSame(6, (int) $awal->jumlah_lubang);
        $this->assertSame(10, (int) $plant->benihItem->fresh()->stock);

        $this->actingAs($user)->post(route('tanaman.move', $awal), [
            'planting_table_id' => $mejaBesar->id,
            'baris_dari' => 2,
            'baris_sampai' => 2,
            'jumlah' => 2,
        ])->assertRedirect();

        $this->assertSame(4, (int) $awal->fresh()->jumlah_lubang);

        $baru = BatchPlant::where('zona', 'pembesaran')->firstOrFail();
        $this->assertSame(2, (int) $baru->jumlah_lubang);
        $this->assertSame($mejaBesar->id, $baru->planting_table_id);
        $this->assertDatabaseHas('plant_activities', [
            'plant_batch_id' => $awal->plant_batch_id,
            'tipe' => 'pindah',
            'jumlah' => 2,
        ]);

        $this->actingAs($user)->post(route('tanaman.harvest', $baru))->assertRedirect();
        $baru->refresh();
        $this->assertSame('panen', $baru->status);
        $this->assertNotNull($baru->tanggal_panen);
        $this->assertSame(10, (int) $plant->benihItem->fresh()->stock);
    }

    public function test_meja_dengan_tanaman_aktif_tidak_bisa_dihapus(): void
    {
        $user = $this->user();
        $plant = $this->benih(10);
        $meja = $this->meja('MEJA-01');

        $this->actingAs($user)->post(route('batches.store'), [
            'tanggal_semai' => now()->toDateString(),
            'items' => [[
                'plant_id' => $plant->id,
                'jumlah_butir' => 5,
            ]],
        ])->assertRedirect(route('tables.index'));

        $entry = SemaiEntry::firstOrFail();
        $this->actingAs($user)->post(route('semai.plant', $entry), [
            'planting_table_id' => $meja->id,
            'baris_dari' => 1,
            'baris_sampai' => 1,
            'jumlah_hidup' => 5,
        ])->assertRedirect();

        $this->actingAs($user)
            ->delete(route('meja.destroy', $meja))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('planting_tables', ['id' => $meja->id]);
    }
}
