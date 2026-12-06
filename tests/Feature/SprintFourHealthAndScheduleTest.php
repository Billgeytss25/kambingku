<?php

/**
 * [PAGE-DESCRIPTION] Feature Test otomatis Sprint 4 KambingKu — memverifikasi Rekam Medis (/kesehatan), sinkronisasi otomatis Karantina & Dashboard KPI, Kalender & Checklist Rutin (/jadwal), serta Otomasi 3 Agenda Siklus Koloni Kawin (~150 Hari).
 * [CTRL+F ANCHOR] TEST-SPRINT-4-KESEHATAN-JADWAL
 * [IMAGE-PLACEHOLDER] Tidak memuat file gambar; memverifikasi integritas penuh fitur Sprint 4 & sinkronisasi Dashboard.
 */

namespace Tests\Feature;

use App\Models\JadwalRutin;
use App\Models\Kambing;
use App\Models\RekamMedis;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SprintFourHealthAndScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_kesehatan_page_and_medical_quarantine_sync_with_dashboard_kpi(): void
    {
        $manager = User::where('email', 'dwi@kambingku.id')->firstOrFail();

        $this->actingAs($manager)
            ->get('/kesehatan')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Kesehatan/Index')
                ->where('defaultOfficer', 'Dwi Sis Setya')
                ->where('stats.activeCases', 2)
                ->where('stats.quarantined', 2)
            );

        $healthyGoat = Kambing::where('gender', 'Betina')
            ->where('status', 'Perah Aktif')
            ->firstOrFail();

        // 1. Store new quarantined medical case
        $this->actingAs($manager)
            ->post('/kesehatan', [
                'kambing_id' => $healthyGoat->id,
                'diagnosis_category' => 'kembung',
                'record_date' => now()->format('Y-m-d'),
                'clinical_symptoms' => 'Perut sisi kiri membesar berisi gas rumput muda.',
                'treatment_notes' => 'Pemasangan selang uap & minyak nabati hangat.',
                'medicine_dosage' => 'Bloat-X 25 ml',
                'medical_officer' => 'Dwi Sis Setya',
                'is_quarantined' => true,
            ])
            ->assertRedirect('/kesehatan')
            ->assertSessionHas('success');

        $healthyGoat->refresh();
        $this->assertSame('Karantina', $healthyGoat->status);

        // Dashboard KPI "Ternak Sakit" automatically reflects 2 -> 3
        $this->actingAs($manager)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('kpi.sickCount', 3)
                ->where('kpi.quarantinedCount', 3)
            );

        // 2. Mark case as Sembuh -> goat returns to Perah Aktif & Dashboard KPI returns to 2
        $newRecord = RekamMedis::where('kambing_id', $healthyGoat->id)->latest('id')->firstOrFail();
        $this->actingAs($manager)
            ->patch('/kesehatan/' . $newRecord->id, [
                'diagnosis_category' => 'kembung',
                'clinical_symptoms' => 'Perut sisi kiri membesar berisi gas rumput muda.',
                'treatment_notes' => 'Sudah kempis dan nafsu makan normal kembali.',
                'medicine_dosage' => 'Bloat-X 25 ml + Vit B-Kompleks',
                'medical_officer' => 'Dwi Sis Setya',
                'is_quarantined' => false,
                'healing_status' => 'sembuh',
            ])
            ->assertRedirect('/kesehatan')
            ->assertSessionHas('success');

        $healthyGoat->refresh();
        $this->assertSame('Perah Aktif', $healthyGoat->status);

        $this->actingAs($manager)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('kpi.sickCount', 2)
                ->where('kpi.quarantinedCount', 2)
            );

        // 3. Delete medical record cleanly
        $this->actingAs($manager)
            ->delete('/kesehatan/' . $newRecord->id)
            ->assertRedirect('/kesehatan')
            ->assertSessionHas('success', 'Data rekam medis berhasil dihapus.');

        $this->assertDatabaseMissing('rekam_medis', ['id' => $newRecord->id]);
    }

    public function test_jadwal_page_checklist_toggle_custom_agenda_and_delete(): void
    {
        $manager = User::where('email', 'dwi@kambingku.id')->firstOrFail();

        $this->actingAs($manager)
            ->get('/jadwal')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Jadwal/Index')
                ->has('routineTemplates', 4)
            );

        $today = now()->format('Y-m-d');
        $this->actingAs($manager)
            ->post('/jadwal', [
                'activity_name' => 'Kunjungan Dokter Hewan Dinas Peternakan Cirebon',
                'category' => 'kustom',
                'target_date' => $today,
                'recurrence' => 'insidental',
                'notes' => 'Cek kesehatan rutin blok Saanen.',
            ])
            ->assertRedirect('/jadwal')
            ->assertSessionHas('success');

        $schedule = JadwalRutin::where('activity_name', 'Kunjungan Dokter Hewan Dinas Peternakan Cirebon')->firstOrFail();
        $this->assertFalse((bool) $schedule->is_completed);

        // Toggle completion checkbox
        $this->actingAs($manager)
            ->patch('/jadwal/' . $schedule->id . '/toggle')
            ->assertRedirect()
            ->assertSessionHas('success');

        $schedule->refresh();
        $this->assertTrue((bool) $schedule->is_completed);

        // Delete schedule
        $this->actingAs($manager)
            ->delete('/jadwal/' . $schedule->id)
            ->assertRedirect('/jadwal')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('jadwal_rutin', ['id' => $schedule->id]);
    }

    public function test_newborn_birth_mutation_auto_generates_3_breeding_cycle_reminders(): void
    {
        $manager = User::where('email', 'dwi@kambingku.id')->firstOrFail();
        $birthDate = Carbon::now()->format('Y-m-d');

        $this->actingAs($manager)
            ->post('/ternak/mutasi', [
                'event_type' => 'kelahiran',
                'event_date' => $birthDate,
                'tag_number' => 'KB-105',
                'name' => 'Cempe Koloni Saanen',
                'breed' => 'Saanen',
                'gender' => 'Betina',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $newborn = Kambing::where('tag_number', 'KB-105')->firstOrFail();
        $autoSchedules = JadwalRutin::where('kambing_id', $newborn->id)
            ->where('category', 'koloni_kawin')
            ->orderBy('target_date')
            ->get();

        $this->assertCount(3, $autoSchedules);
        $this->assertStringContainsString('Pemisahan Pejantan Pemacek', $autoSchedules[0]->activity_name);
        $this->assertSame(Carbon::parse($birthDate)->addDays(18)->format('Y-m-d'), Carbon::parse($autoSchedules[0]->target_date)->format('Y-m-d'));

        $this->assertStringContainsString('Penyapihan Anakan', $autoSchedules[1]->activity_name);
        $this->assertSame(Carbon::parse($birthDate)->addDays(60)->format('Y-m-d'), Carbon::parse($autoSchedules[1]->target_date)->format('Y-m-d'));

        $this->assertStringContainsString('Pemisahan Koloni Jantan & Betina Muda', $autoSchedules[2]->activity_name);
        $this->assertSame(Carbon::parse($birthDate)->addDays(75)->format('Y-m-d'), Carbon::parse($autoSchedules[2]->target_date)->format('Y-m-d'));
    }
}
