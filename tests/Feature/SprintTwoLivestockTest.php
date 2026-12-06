<?php

/**
 * [PAGE-DESCRIPTION] Feature Test otomatis Sprint 2 KambingKu — memverifikasi Katalog 100 Ekor (/ternak), Detail Profil Silsilah (/ternak/{id}), Mutasi Kelahiran (+1), Mutasi Kematian (+ Rekam Medis), dan Proteksi Sale Blocker 12 Indukan Bintang Emas (Aturan 1 MPD v2).
 * [CTRL+F ANCHOR] TEST-SPRINT-2-TERNAK-MUTASI
 * [IMAGE-PLACEHOLDER] Tidak memuat gambar langsung; memverifikasi integritas data dan rute Sprint 2.
 */

namespace Tests\Feature;

use App\Http\Controllers\MutasiController;
use App\Models\Kambing;
use App\Models\MutasiTernak;
use App\Models\RekamMedis;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SprintTwoLivestockTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_livestock_catalog_displays_100_goats_and_12_superior_breeders(): void
    {
        $manager = User::where('email', 'dwi@kambingku.id')->firstOrFail();

        $this->actingAs($manager)
            ->get('/ternak')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Ternak/Index')
                ->has('goats', 100)
                ->where('stats.active', 100)
                ->where('stats.superior', 12)
                ->where('stats.breeds.Saanen', 38)
                ->where('stats.breeds.Sapera', 34)
                ->where('stats.breeds.PE', 27)
                ->where('stats.breeds.Pigmi', 1)
            );
    }

    public function test_goat_detail_profile_returns_pedigree_medical_and_milk_history(): void
    {
        $owner = User::where('email', 'hesti@kambingku.id')->firstOrFail();

        $goatWithParents = Kambing::whereNotNull('dam_id')->whereNotNull('sire_id')->firstOrFail();
        $this->actingAs($owner)
            ->get('/ternak/' . $goatWithParents->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Ternak/Show')
                ->where('goat.id', $goatWithParents->id)
                ->where('pedigree.sire.id', $goatWithParents->sire_id)
                ->where('pedigree.dam.id', $goatWithParents->dam_id)
            );

        $dairyFemale = Kambing::where('gender', 'Betina')->where('status', 'Perah Aktif')->firstOrFail();
        $this->actingAs($owner)
            ->get('/ternak/' . $dairyFemale->id)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Ternak/Show')
                ->where('goat.is_productive_female', true)
                ->has('milkHistory', 7)
            );
    }

    public function test_owner_cannot_access_mutation_form_but_manager_can(): void
    {
        $owner = User::where('email', 'hesti@kambingku.id')->firstOrFail();
        $manager = User::where('email', 'dwi@kambingku.id')->firstOrFail();

        $this->actingAs($owner)
            ->get('/ternak/create')
            ->assertRedirect('/ternak')
            ->assertSessionHas('error');

        $this->actingAs($manager)
            ->get('/ternak/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Ternak/Create')
                ->where('nextTagNumber', 'KB-101')
                ->has('activeGoats', 100)
            );
    }

    public function test_birth_mutation_increments_population_and_links_pedigree(): void
    {
        $manager = User::where('email', 'dwi@kambingku.id')->firstOrFail();
        $dam = Kambing::where('gender', 'Betina')->firstOrFail();
        $sire = Kambing::where('gender', 'Jantan')->firstOrFail();

        $response = $this->actingAs($manager)->post('/ternak/mutasi', [
            'event_type' => 'kelahiran',
            'event_date' => now()->format('Y-m-d'),
            'tag_number' => 'KB-101',
            'name' => 'Cempe Harapan Saanen',
            'breed' => 'Saanen',
            'gender' => 'Betina',
            'dam_id' => $dam->id,
            'sire_id' => $sire->id,
            'notes' => 'Lahir sehat pagi hari bobot 3.2 kg.',
        ]);

        $newGoat = Kambing::where('tag_number', 'KB-101')->firstOrFail();
        $response->assertRedirect('/ternak/' . $newGoat->id)->assertSessionHas('success');

        $this->assertSame(101, Kambing::count());
        $this->assertSame($dam->id, $newGoat->dam_id);
        $this->assertSame($sire->id, $newGoat->sire_id);
        $this->assertDatabaseHas('mutasi_ternak', [
            'kambing_id' => $newGoat->id,
            'event_type' => 'kelahiran',
        ]);
    }

    public function test_death_mutation_marks_goat_inactive_and_logs_medical_record(): void
    {
        $manager = User::where('email', 'dwi@kambingku.id')->firstOrFail();
        $goat = Kambing::where('is_superior_breeding', false)
            ->where('status', 'Perah Aktif')
            ->firstOrFail();

        $this->actingAs($manager)
            ->post('/ternak/mutasi', [
                'event_type' => 'kematian',
                'kambing_id' => $goat->id,
                'event_date' => now()->format('Y-m-d'),
                'diagnosis_category' => 'kembung',
                'cause_of_death' => 'Kembung akut berat pada malam hari.',
                'notes' => 'Sudah ditangani darurat namun tidak tertolong.',
            ])
            ->assertRedirect('/ternak/' . $goat->id)
            ->assertSessionHas('success');

        $goat->refresh();
        $this->assertSame('Mati', $goat->status);
        $this->assertDatabaseHas('mutasi_ternak', [
            'kambing_id' => $goat->id,
            'event_type' => 'kematian',
        ]);
        $this->assertDatabaseHas('rekam_medis', [
            'kambing_id' => $goat->id,
            'diagnosis_category' => 'kembung',
            'clinical_symptoms' => 'Kembung akut berat pada malam hari.',
        ]);
    }

    public function test_sale_blocker_rejects_superior_gold_star_goat_and_allows_regular_goat(): void
    {
        $manager = User::where('email', 'dwi@kambingku.id')->firstOrFail();

        // 1. Superior Gold Star goat MUST be blocked (Aturan 1)
        $superiorGoat = Kambing::where('is_superior_breeding', true)->firstOrFail();
        $originalStatus = $superiorGoat->status;

        $this->actingAs($manager)
            ->post('/ternak/mutasi', [
                'event_type' => 'penjualan',
                'kambing_id' => $superiorGoat->id,
                'event_date' => now()->format('Y-m-d'),
                'price' => 8500000,
                'notes' => 'Percobaan jual indukan unggul',
            ])
            ->assertSessionHasErrors([
                'kambing_id' => MutasiController::SALE_BLOCKER_MESSAGE,
            ]);

        $superiorGoat->refresh();
        $this->assertSame($originalStatus, $superiorGoat->status);
        $this->assertSame(0, MutasiTernak::where('kambing_id', $superiorGoat->id)->where('event_type', 'penjualan')->count());

        // 2. Regular non-superior goat sale MUST succeed
        $regularGoat = Kambing::where('is_superior_breeding', false)
            ->whereNotIn('status', ['Mati', 'Terjual'])
            ->firstOrFail();

        $this->actingAs($manager)
            ->post('/ternak/mutasi', [
                'event_type' => 'penjualan',
                'kambing_id' => $regularGoat->id,
                'event_date' => now()->format('Y-m-d'),
                'price' => 3200000,
                'notes' => 'Terjual ke peternak mitra Kuningan.',
            ])
            ->assertRedirect('/ternak')
            ->assertSessionHas('success');

        $regularGoat->refresh();
        $this->assertSame('Terjual', $regularGoat->status);
        $this->assertDatabaseHas('mutasi_ternak', [
            'kambing_id' => $regularGoat->id,
            'event_type' => 'penjualan',
        ]);
    }

    public function test_updating_goat_status_and_unchecking_gold_star_unlocks_sale_blocker_and_syncs_quarantine_kpi(): void
    {
        $owner = User::where('email', 'hesti@kambingku.id')->firstOrFail();
        $manager = User::where('email', 'dwi@kambingku.id')->firstOrFail();

        $superiorGoat = Kambing::where('is_superior_breeding', true)
            ->where('status', 'Perah Aktif')
            ->firstOrFail();

        // 1. Update status to Karantina, set weight + barn location, and uncheck Bintang Emas (owner approval)
        $this->actingAs($owner)
            ->patch('/ternak/' . $superiorGoat->id, [
                'status' => 'Karantina',
                'is_superior_breeding' => false,
                'body_weight' => 44.5,
                'barn_location' => 'Blok Karantina B - 02',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $superiorGoat->refresh();
        $this->assertSame('Karantina', $superiorGoat->status);
        $this->assertFalse((bool) $superiorGoat->is_superior_breeding);
        $this->assertEquals(44.5, (float) $superiorGoat->body_weight);
        $this->assertSame('Blok Karantina B - 02', $superiorGoat->barn_location);

        // 2. Catalog KPI quarantine count automatically increments (2 -> 3) & superior decrements (12 -> 11)
        $this->actingAs($manager)
            ->get('/ternak')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.quarantine', 3)
                ->where('stats.superior', 11)
            );

        // 3. Sale Blocker is now UNLOCKED — manager can legitimately sell the goat
        $this->actingAs($manager)
            ->post('/ternak/mutasi', [
                'event_type' => 'penjualan',
                'kambing_id' => $superiorGoat->id,
                'event_date' => now()->format('Y-m-d'),
                'price' => 7500000,
                'notes' => 'Penjualan disetujui Bu Hesti setelah status Bintang Emas dilepas.',
            ])
            ->assertRedirect('/ternak')
            ->assertSessionHas('success');

        $superiorGoat->refresh();
        $this->assertSame('Terjual', $superiorGoat->status);
    }

    public function test_user_can_rename_and_permanently_delete_goat_for_typo_correction(): void
    {
        $manager = User::where('email', 'dwi@kambingku.id')->firstOrFail();
        $goat = Kambing::where('tag_number', 'KB-100')->firstOrFail();

        $this->actingAs($manager)
            ->patch('/ternak/' . $goat->id, [
                'name' => 'Mochi Pigmi Edukasi',
                'status' => 'Perah Aktif',
                'is_superior_breeding' => false,
                'body_weight' => 18.5,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kambing', [
            'id' => $goat->id,
            'name' => 'Mochi Pigmi Edukasi',
        ]);

        $this->actingAs($manager)
            ->delete('/ternak/' . $goat->id)
            ->assertRedirect('/ternak')
            ->assertSessionHas('success', 'Data ternak berhasil dihapus.');

        $this->assertDatabaseMissing('kambing', ['id' => $goat->id]);
        $this->assertSame(99, Kambing::count());
    }

    public function test_bulk_destroy_deletes_selected_goats_in_transaction_and_flashes_count(): void
    {
        $manager = User::where('email', 'dwi@kambingku.id')->firstOrFail();
        $ids = Kambing::whereIn('tag_number', ['KB-098', 'KB-099', 'KB-100'])->pluck('id')->all();

        $this->assertCount(3, $ids);

        $this->actingAs($manager)
            ->delete('/ternak/bulk', ['ids' => $ids])
            ->assertRedirect('/ternak')
            ->assertSessionHas('success', '3 data ternak berhasil dihapus.');

        foreach ($ids as $id) {
            $this->assertDatabaseMissing('kambing', ['id' => $id]);
        }
        $this->assertSame(97, Kambing::count());

        // Empty selection should fail validation
        $this->actingAs($manager)
            ->delete('/ternak/bulk', ['ids' => []])
            ->assertSessionHasErrors('ids');
    }

    public function test_active_population_matches_breed_badges_and_eartag_generator_stays_sequential(): void
    {
        $manager = User::where('email', 'dwi@kambingku.id')->firstOrFail();

        $this->assertSame(
            'Terkunci: Calon Parent Stock / Regenerasi Bibit Terpilih (Aset Inti Kandang Dilarang Dijual Tanpa Izin Pemilik)',
            MutasiController::SALE_BLOCKER_MESSAGE
        );

        // 1. Mark 1 Saanen as Mati & 1 Sapera as Terjual
        $saanen = Kambing::where('breed', 'Saanen')->where('is_superior_breeding', false)->firstOrFail();
        $sapera = Kambing::where('breed', 'Sapera')->where('is_superior_breeding', false)->firstOrFail();
        $saanen->update(['status' => 'Mati']);
        $sapera->update(['status' => 'Terjual']);

        $expectedActive = Kambing::whereNotIn('status', ['Mati', 'Terjual'])->count();
        $this->assertSame(98, $expectedActive);

        $this->actingAs($manager)
            ->get('/ternak')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.active', 98)
                ->where('stats.breeds.Saanen', 37)
                ->where('stats.breeds.Sapera', 33)
                ->where('stats.breeds.PE', 27)
                ->where('stats.breeds.Pigmi', 1)
            );

        // Highest registered tag is still KB-100 -> next tag must be KB-101 (never collides or drops to 99)
        $this->actingAs($manager)
            ->get('/ternak/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('lastRegisteredTag', 'KB-100')
                ->where('nextTagNumber', 'KB-101')
                ->has('activeGoats', 98)
            );

        // 2. Delete KB-100 (typo removal) -> highest registered tag becomes KB-099 -> next tag cleanly becomes KB-100
        Kambing::where('tag_number', 'KB-100')->delete();

        $this->actingAs($manager)
            ->get('/ternak/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('lastRegisteredTag', 'KB-099')
                ->where('nextTagNumber', 'KB-100')
            );
    }
}
