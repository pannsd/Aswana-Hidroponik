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

    private function benih(float $stock = 15, string $jalur = 'pindah'): Plant
    {
        $item = InventoryItem::create([
            'name' => 'Benih Uji',
            'category' => 'benih',
            'sku' => 'BENIH-UJI-' . uniqid(),
            'unit' => 'gram',
            'stock' => $stock,
            'min_stock' => 0,
        ]);

        return Plant::create([
            'nama' => 'Tanaman Uji ' . uniqid(),
            'jalur' => $jalur,
            'benih_item_id' => $item->id,
        ]);
    }

    private function meja(string $kode, string $zona = 'awal'): PlantingTable
    {
        return PlantingTable::create([
            'kode_meja' => $kode,
            'kapasitas_lubang' => 0,
            'jumlah_baris' => 8,
            'zona' => $zona,
        ]);
    }

    private function semaiLangsung(Plant $plant, int $butir = 100): SemaiEntry
    {
        $batch = PlantBatch::create([
            'nama' => 'Batch ' . uniqid(),
            'tanggal_semai' => now()->toDateString(),
        ]);

        return SemaiEntry::create([
            'plant_batch_id' => $batch->id,
            'plant_id' => $plant->id,
            'nama_tanaman' => $plant->nama,
            'jumlah_butir' => $butir,
            'gram_dipakai' => 0.25,
        ]);
    }

    public function test_meja_bisa_dibuat_diedit_dan_selalu_8_baris(): void
    {
        $user = $this->user();

        $this->actingAs($user)->post(route('meja.store'), [
            'kode_meja' => 'MEJA-99',
            'keterangan' => 'Meja pengujian',
            'zona' => 'pembesaran',
        ])->assertRedirect(route('meja.index'));

        $meja = PlantingTable::where('kode_meja', 'MEJA-99')->firstOrFail();
        $this->assertSame(8, (int) $meja->jumlah_baris);
        $this->assertSame(320, (int) $meja->kapasitas_lubang);
        $this->assertSame('pembesaran', $meja->zona);

        $this->actingAs($user)
            ->get(route('meja.index'))
            ->assertOk()
            ->assertSee('40 lubang')
            ->assertSee('320');

        $this->actingAs($user)->put(route('meja.update', $meja), [
            'kode_meja' => 'MEJA-99',
            'keterangan' => 'Keterangan diperbarui',
            'zona' => 'pembesaran',
        ])->assertRedirect(route('meja.index'));

        $this->assertSame('Keterangan diperbarui', $meja->fresh()->keterangan);
    }

    public function test_semai_memotong_stok_dan_stok_kurang_ditolak(): void
    {
        $user = $this->user();
        $plant = $this->benih(0.5);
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

        $this->assertEquals(0.25, $item->fresh()->stock);
        $this->assertDatabaseHas('inventory_logs', [
            'inventory_item_id' => $item->id,
            'type' => 'out',
            'quantity' => 0.25,
        ]);

        $this->actingAs($user)->post(route('semai.store', $batch), [
            'plant_id' => $plant->id,
            'jumlah_butir' => 20,
        ])->assertSessionHasNoErrors();
        $this->assertEquals(0, $item->fresh()->stock);
        $this->assertSame(2, SemaiEntry::count());

        $this->actingAs($user)
            ->from(route('tables.index'))
            ->post(route('semai.store', $batch), [
                'plant_id' => $plant->id,
                'jumlah_butir' => 5,
            ])
            ->assertRedirect(route('tables.index'))
            ->assertSessionHasErrors('gram_dipakai');

        $this->assertEquals(0, $item->fresh()->stock);
        $this->assertSame(2, SemaiEntry::count());
    }

    public function test_pemakaian_gram_bisa_diubah_dan_stok_disesuaikan(): void
    {
        $user = $this->user();
        $plant = $this->benih(1);
        $item = $plant->benihItem;

        $this->actingAs($user)->post(route('batches.store'), [
            'tanggal_semai' => now()->toDateString(),
            'nama' => 'Batch Gram',
            'items' => [[
                'plant_id' => $plant->id,
                'jumlah_butir' => 10,
                'gram_dipakai' => 0.5,
            ]],
        ])->assertRedirect(route('tables.index'));

        $batch = PlantBatch::where('nama', 'Batch Gram')->firstOrFail();
        $entry = SemaiEntry::firstOrFail();
        $this->assertEquals(0.5, $entry->gram_dipakai);
        $this->assertEquals(0.5, $item->fresh()->stock);
        $this->assertDatabaseHas('inventory_logs', [
            'inventory_item_id' => $item->id,
            'type' => 'out',
            'quantity' => 0.5,
        ]);

        $this->actingAs($user)->patch(route('semai.update', $entry), [
            'jumlah_butir' => 20,
            'gram_dipakai' => 0.5,
        ])->assertSessionHasNoErrors();
        $this->assertEquals(0.5, $item->fresh()->stock);
        $this->assertEquals(0.5, $entry->fresh()->gram_dipakai);

        $this->actingAs($user)->patch(route('semai.update', $entry), [
            'jumlah_butir' => 20,
            'gram_dipakai' => 0.8,
        ])->assertSessionHasNoErrors();
        $this->assertEquals(0.2, $item->fresh()->stock);
        $this->assertEquals(0.8, $entry->fresh()->gram_dipakai);
        $this->assertDatabaseHas('inventory_logs', [
            'inventory_item_id' => $item->id,
            'type' => 'out',
            'quantity' => 0.3,
        ]);

        $this->actingAs($user)->patch(route('semai.update', $entry), [
            'jumlah_butir' => 20,
            'gram_dipakai' => 0.6,
        ])->assertSessionHasNoErrors();
        $this->assertEquals(0.4, $item->fresh()->stock);
        $this->assertEquals(0.6, $entry->fresh()->gram_dipakai);

        $this->actingAs($user)
            ->from(route('tables.index'))
            ->patch(route('semai.update', $entry), [
                'jumlah_butir' => 20,
                'gram_dipakai' => 5,
            ])
            ->assertSessionHasErrors('gram_dipakai');
        $this->assertEquals(0.4, $item->fresh()->stock);
        $this->assertEquals(0.6, $entry->fresh()->gram_dipakai);

        $this->actingAs($user)->delete(route('semai.destroy', $entry))->assertSessionHasNoErrors();
        $this->assertEquals(1, $item->fresh()->stock);
        $this->assertSame(0, SemaiEntry::count());

        $this->actingAs($user)->post(route('batches.store'), [
            'tanggal_semai' => now()->toDateString(),
            'nama' => 'Batch Hapus',
            'items' => [[
                'plant_id' => $plant->id,
                'jumlah_butir' => 5,
                'gram_dipakai' => 0.4,
            ]],
        ])->assertRedirect(route('tables.index'));
        $batchHapus = PlantBatch::where('nama', 'Batch Hapus')->firstOrFail();
        $this->assertEquals(0.6, $item->fresh()->stock);

        $this->actingAs($user)->delete(route('batches.destroy', $batchHapus))->assertRedirect(route('tables.index'));
        $this->assertEquals(1, $item->fresh()->stock);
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
        $this->assertEquals(14.75, $plant->benihItem->fresh()->stock);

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
        $mejaAwal = $this->meja('MEJA-01', 'awal');
        $mejaBesar = $this->meja('MEJA-02', 'pembesaran');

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
        $this->assertEquals(19.75, $plant->benihItem->fresh()->stock);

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
        $this->assertEquals(19.75, $plant->benihItem->fresh()->stock);
    }

    public function test_zona_meja_membatasi_tanam_pindah_dan_ubah_zona(): void
    {
        $user = $this->user();
        $plant = $this->benih(20);
        $mint = $this->benih(10, 'langsung_1250');
        $mejaAwal = $this->meja('MEJA-01', 'awal');
        $mejaBesar = $this->meja('MEJA-02', 'pembesaran');

        $this->actingAs($user)->post(route('batches.store'), [
            'tanggal_semai' => now()->toDateString(),
            'nama' => 'Batch Zona',
            'items' => [
                ['plant_id' => $plant->id, 'jumlah_butir' => 10],
                ['plant_id' => $mint->id, 'jumlah_butir' => 5],
            ],
        ])->assertRedirect(route('tables.index'));

        $entryKangkung = SemaiEntry::where('plant_id', $plant->id)->firstOrFail();
        $entryMint = SemaiEntry::where('plant_id', $mint->id)->firstOrFail();

        $this->actingAs($user)
            ->from(route('tables.index'))
            ->post(route('semai.plant', $entryKangkung), [
                'planting_table_id' => $mejaBesar->id,
                'baris_dari' => 1,
                'baris_sampai' => 1,
                'jumlah_hidup' => 4,
            ])
            ->assertSessionHasErrors('planting_table_id');

        $this->actingAs($user)
            ->from(route('tables.index'))
            ->post(route('semai.plant', $entryMint), [
                'planting_table_id' => $mejaAwal->id,
                'baris_dari' => 1,
                'baris_sampai' => 1,
                'jumlah_hidup' => 4,
            ])
            ->assertSessionHasErrors('planting_table_id');

        $this->assertSame(0, BatchPlant::count());

        $this->actingAs($user)->post(route('semai.plant', $entryMint), [
            'planting_table_id' => $mejaBesar->id,
            'baris_dari' => 1,
            'baris_sampai' => 1,
            'jumlah_hidup' => 4,
        ])->assertSessionHasNoErrors();

        $this->actingAs($user)->post(route('semai.plant', $entryKangkung), [
            'planting_table_id' => $mejaAwal->id,
            'baris_dari' => 1,
            'baris_sampai' => 1,
            'jumlah_hidup' => 6,
        ])->assertSessionHasNoErrors();

        $awal = BatchPlant::where('semai_entry_id', $entryKangkung->id)->firstOrFail();
        $this->actingAs($user)
            ->from(route('tables.index'))
            ->post(route('tanaman.move', $awal), [
                'planting_table_id' => $mejaAwal->id,
                'baris_dari' => 2,
                'baris_sampai' => 2,
                'jumlah' => 2,
            ])
            ->assertSessionHasErrors('planting_table_id');

        $this->actingAs($user)
            ->from(route('meja.edit', $mejaAwal))
            ->put(route('meja.update', $mejaAwal), [
                'kode_meja' => 'MEJA-01',
                'zona' => 'pembesaran',
            ])
            ->assertSessionHasErrors('zona');
        $this->assertSame('awal', $mejaAwal->fresh()->zona);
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

    public function test_baris_terisi_dikunci_untuk_tanam_baru(): void
    {
        $user = $this->user();
        $plant = $this->benih(50);
        $meja = $this->meja('MEJA-01');
        $entry = $this->semaiLangsung($plant, 50);

        $this->actingAs($user)
            ->from(route('tables.index'))
            ->post(route('semai.plant', $entry), [
                'planting_table_id' => $meja->id,
                'baris_dari' => 2,
                'baris_sampai' => 3,
                'jumlah_hidup' => 20,
                'selesai' => 0,
            ])
            ->assertRedirect(route('tables.index'))
            ->assertSessionHasNoErrors();

        $this->actingAs($user)
            ->from(route('tables.index'))
            ->post(route('semai.plant', $entry), [
                'planting_table_id' => $meja->id,
                'baris_dari' => 3,
                'baris_sampai' => 4,
                'jumlah_hidup' => 10,
                'selesai' => 0,
            ])
            ->assertRedirect(route('tables.index'))
            ->assertSessionHasErrors('baris_dari');

        $entry->refresh();
        $this->assertSame(20, (int) $entry->jumlah_ditanam);
        $this->assertSame(0, (int) $entry->jumlah_gagal);
        $this->assertSame(30, $entry->sisa);
        $this->assertSame(1, BatchPlant::count());

        $this->actingAs($user)
            ->from(route('tables.index'))
            ->post(route('semai.plant', $entry), [
                'planting_table_id' => $meja->id,
                'baris_dari' => 4,
                'baris_sampai' => 4,
                'jumlah_hidup' => 10,
                'selesai' => 1,
            ])
            ->assertRedirect(route('tables.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, BatchPlant::count());
        $this->assertSame(0, $entry->fresh()->sisa);
        $this->assertDatabaseHas('batch_plants', [
            'planting_table_id' => $meja->id,
            'baris_dari' => 4,
            'baris_sampai' => 4,
            'jumlah_lubang' => 10,
        ]);
    }

    public function test_kapasitas_40_lubang_per_baris_membatasi_tanam(): void
    {
        $user = $this->user();
        $plant = $this->benih(50);
        $meja = $this->meja('MEJA-01');

        $entry1 = $this->semaiLangsung($plant, 50);
        $this->actingAs($user)
            ->from(route('tables.index'))
            ->post(route('semai.plant', $entry1), [
                'planting_table_id' => $meja->id,
                'baris_dari' => 1,
                'baris_sampai' => 1,
                'jumlah_hidup' => 41,
                'selesai' => 0,
            ])
            ->assertSessionHasErrors('jumlah_hidup');
        $this->assertSame(0, BatchPlant::count());
        $this->assertSame(50, $entry1->fresh()->sisa);

        $entry2 = $this->semaiLangsung($plant, 100);
        $this->actingAs($user)
            ->from(route('tables.index'))
            ->post(route('semai.plant', $entry2), [
                'planting_table_id' => $meja->id,
                'baris_dari' => 2,
                'baris_sampai' => 2,
                'jumlah_hidup' => 40,
                'selesai' => 0,
            ])
            ->assertSessionHasNoErrors();
        $this->assertSame(40, (int) BatchPlant::firstOrFail()->jumlah_lubang);

        $entry3 = $this->semaiLangsung($plant, 100);
        $this->actingAs($user)
            ->from(route('tables.index'))
            ->post(route('semai.plant', $entry3), [
                'planting_table_id' => $meja->id,
                'baris_dari' => 3,
                'baris_sampai' => 4,
                'jumlah_hidup' => 81,
                'selesai' => 0,
            ])
            ->assertSessionHasErrors('jumlah_hidup');
        $this->assertSame(1, BatchPlant::count());

        $this->actingAs($user)
            ->from(route('tables.index'))
            ->post(route('semai.plant', $entry3), [
                'planting_table_id' => $meja->id,
                'baris_dari' => 3,
                'baris_sampai' => 4,
                'jumlah_hidup' => 80,
                'selesai' => 0,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, BatchPlant::count());
        $this->assertDatabaseHas('batch_plants', [
            'planting_table_id' => $meja->id,
            'baris_dari' => 3,
            'baris_sampai' => 4,
            'jumlah_lubang' => 80,
        ]);
    }

    public function test_pindah_dan_edit_menolak_baris_terisi_dan_kelebihan_kapasitas(): void
    {
        $user = $this->user();
        $kangkung = $this->benih(50);
        $mint = $this->benih(50, 'langsung_1250');
        $mejaAwal = $this->meja('MEJA-01', 'awal');
        $mejaBesar = $this->meja('MEJA-02', 'pembesaran');

        $entryKangkung = $this->semaiLangsung($kangkung, 100);
        $entryMint = $this->semaiLangsung($mint, 100);

        $this->actingAs($user)
            ->post(route('semai.plant', $entryKangkung), [
                'planting_table_id' => $mejaAwal->id,
                'baris_dari' => 1,
                'baris_sampai' => 2,
                'jumlah_hidup' => 60,
                'selesai' => 0,
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($user)
            ->post(route('semai.plant', $entryMint), [
                'planting_table_id' => $mejaBesar->id,
                'baris_dari' => 2,
                'baris_sampai' => 2,
                'jumlah_hidup' => 10,
                'selesai' => 0,
            ])
            ->assertSessionHasNoErrors();

        $awal = BatchPlant::where('planting_table_id', $mejaAwal->id)->firstOrFail();
        $mintPlant = BatchPlant::where('planting_table_id', $mejaBesar->id)->firstOrFail();

        $this->actingAs($user)
            ->from(route('tables.index'))
            ->post(route('tanaman.move', $awal), [
                'planting_table_id' => $mejaBesar->id,
                'baris_dari' => 1,
                'baris_sampai' => 1,
                'jumlah' => 41,
            ])
            ->assertSessionHasErrors('jumlah');
        $this->assertSame(60, (int) $awal->fresh()->jumlah_lubang);

        $this->actingAs($user)
            ->from(route('tables.index'))
            ->post(route('tanaman.move', $awal), [
                'planting_table_id' => $mejaBesar->id,
                'baris_dari' => 2,
                'baris_sampai' => 2,
                'jumlah' => 40,
            ])
            ->assertSessionHasErrors('baris_dari');
        $this->assertSame(1, BatchPlant::where('zona', 'pembesaran')->count());

        $this->actingAs($user)
            ->post(route('tanaman.move', $awal), [
                'planting_table_id' => $mejaBesar->id,
                'baris_dari' => 1,
                'baris_sampai' => 1,
                'jumlah' => 40,
            ])
            ->assertSessionHasNoErrors();
        $this->assertSame(20, (int) $awal->fresh()->jumlah_lubang);

        $pindahan = BatchPlant::where('planting_table_id', $mejaBesar->id)
            ->where('baris_dari', 1)
            ->firstOrFail();

        $this->actingAs($user)
            ->from(route('tables.index'))
            ->post(route('tanaman.move', $awal), [
                'planting_table_id' => $mejaBesar->id,
                'baris_dari' => 1,
                'baris_sampai' => 1,
                'jumlah' => 20,
            ])
            ->assertSessionHasErrors('baris_dari');
        $this->assertSame(20, (int) $awal->fresh()->jumlah_lubang);

        $this->actingAs($user)
            ->post(route('tanaman.move', $awal), [
                'planting_table_id' => $mejaBesar->id,
                'baris_dari' => 3,
                'baris_sampai' => 3,
                'jumlah' => 20,
            ])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('batch_plants', ['id' => $awal->id]);

        $this->actingAs($user)
            ->from(route('tables.index'))
            ->patch(route('tanaman.update', $pindahan), [
                'planting_table_id' => $mejaBesar->id,
                'baris_dari' => 1,
                'baris_sampai' => 1,
                'jumlah_lubang' => 41,
            ])
            ->assertSessionHasErrors('jumlah_lubang');

        $this->actingAs($user)
            ->from(route('tables.index'))
            ->patch(route('tanaman.update', $pindahan), [
                'planting_table_id' => $mejaBesar->id,
                'baris_dari' => 2,
                'baris_sampai' => 2,
                'jumlah_lubang' => 40,
            ])
            ->assertSessionHasErrors('baris_dari');

        $this->actingAs($user)
            ->patch(route('tanaman.update', $pindahan), [
                'planting_table_id' => $mejaBesar->id,
                'baris_dari' => 1,
                'baris_sampai' => 1,
                'jumlah_lubang' => 40,
            ])
            ->assertSessionHasNoErrors();
        $this->assertSame(40, (int) $pindahan->fresh()->jumlah_lubang);

        $this->actingAs($user)
            ->patch(route('tanaman.update', $pindahan), [
                'planting_table_id' => $mejaBesar->id,
                'baris_dari' => 4,
                'baris_sampai' => 4,
                'jumlah_lubang' => 40,
            ])
            ->assertSessionHasNoErrors();
        $this->assertSame(4, (int) $pindahan->fresh()->baris_dari);

        $this->actingAs($user)
            ->post(route('tanaman.harvest', $mintPlant))
            ->assertSessionHasNoErrors();

        $this->actingAs($user)
            ->patch(route('tanaman.update', $pindahan), [
                'planting_table_id' => $mejaBesar->id,
                'baris_dari' => 2,
                'baris_sampai' => 2,
                'jumlah_lubang' => 40,
            ])
            ->assertSessionHasNoErrors();
        $this->assertSame(2, (int) $pindahan->fresh()->baris_dari);
    }
}
