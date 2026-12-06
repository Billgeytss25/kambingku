<?php

/**
 * [PAGE-DESCRIPTION] Feature Test otomatis Sprint 3 KambingKu — memverifikasi Rekapitulasi Susu 2 Sesi (Global & Per Ekor), Kalkulator Botol, Stok Ampas Tahu (<3 Karung), dan Integrasi Google Gemini API + Fallback Aman.
 * [CTRL+F ANCHOR] TEST-SPRINT-3-SUSU-GEMINI
 * [IMAGE-PLACEHOLDER] Tidak memuat file gambar; memverifikasi integritas alur data & AI Sprint 3.
 */

namespace Tests\Feature;

use App\Models\Kambing;
use App\Models\LogSusuIndividu;
use App\Models\RekapSusu;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SprintThreeMilkGeminiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_susu_page_renders_bento_summary_history_and_supplier_whatsapp(): void
    {
        $manager = User::where('email', 'dwi@kambingku.id')->firstOrFail();

        $this->actingAs($manager)
            ->get('/susu')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Susu/Index')
                ->where('summary.latestTotal', 35.5)
                ->where('summary.currentFeedBags', 2)
                ->where('summary.isFeedCritical', true)
                ->where('summary.targetLiters', 35)
                ->where('farmMeta.supplierAmpasTahuWa', '62895806523737')
                ->has('history', 14)
            );
    }

    public function test_saving_normal_global_milk_yield_does_not_trigger_gemini_drop_alert(): void
    {
        $manager = User::where('email', 'dwi@kambingku.id')->firstOrFail();
        $today = now()->format('Y-m-d');

        $this->actingAs($manager)
            ->post('/susu', [
                'recording_mode' => 'global',
                'record_date' => $today,
                'session_morning' => 20.5,
                'session_afternoon' => 15.5,
                'weather_condition' => 'Cerah',
                'feed_notes' => 'Pakan lancar',
            ])
            ->assertRedirect('/susu')
            ->assertSessionHas('success');

        $record = RekapSusu::where('record_date', $today)->firstOrFail();
        $this->assertEquals(36.0, (float) $record->total_liters);
        $this->assertNull($record->gemini_diagnosis);
    }

    public function test_milk_drop_over_10_liters_triggers_safe_fallback_when_gemini_key_empty(): void
    {
        config(['kambingku.gemini_api_key' => '']);

        $manager = User::where('email', 'dwi@kambingku.id')->firstOrFail();
        $today = now()->format('Y-m-d');

        $this->actingAs($manager)
            ->post('/susu', [
                'recording_mode' => 'global',
                'record_date' => $today,
                'session_morning' => 12.0,
                'session_afternoon' => 10.0,
                'weather_condition' => 'Panas Terik',
                'feed_notes' => 'Ampas tahu menipis sejak kemarin sore',
            ])
            ->assertRedirect('/susu')
            ->assertSessionHas('success');

        $record = RekapSusu::where('record_date', $today)->firstOrFail();
        $this->assertEquals(22.0, (float) $record->total_liters);
        $this->assertNotNull($record->gemini_diagnosis);
        $this->assertStringContainsString('0895806523737', $record->gemini_diagnosis);

        $this->actingAs($manager)
            ->get('/susu')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.latestDiagnosis.total_liters', 22)
            );
    }

    public function test_milk_drop_uses_live_gemini_api_when_api_key_configured(): void
    {
        config([
            'kambingku.gemini_api_key' => 'test-gemini-key',
            'kambingku.gemini_model' => 'gemini-2.5-flash',
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'Rekomendasi Gemini Live: Tambah ampas tahu segera dan cek ambing mastitis.'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $manager = User::where('email', 'dwi@kambingku.id')->firstOrFail();
        $today = now()->format('Y-m-d');

        $this->actingAs($manager)
            ->post('/susu', [
                'recording_mode' => 'global',
                'record_date' => $today,
                'session_morning' => 11.5,
                'session_afternoon' => 9.5,
                'weather_condition' => 'Hujan Deras',
            ])
            ->assertRedirect('/susu');

        $record = RekapSusu::where('record_date', $today)->firstOrFail();
        $this->assertSame(
            'Rekomendasi Gemini Live: Tambah ampas tahu segera dan cek ambing mastitis.',
            $record->gemini_diagnosis
        );
    }

    public function test_individual_lactating_female_milk_log_and_feed_stock_updates(): void
    {
        $manager = User::where('email', 'dwi@kambingku.id')->firstOrFail();
        $female = Kambing::where('gender', 'Betina')->where('status', 'Perah Aktif')->firstOrFail();
        $today = now()->format('Y-m-d');

        $this->actingAs($manager)
            ->post('/susu', [
                'recording_mode' => 'individual',
                'kambing_id' => $female->id,
                'record_date' => $today,
                'session_morning' => 1.2,
                'session_afternoon' => 0.9,
                'feed_notes' => 'Perahan lancar dan bersih',
            ])
            ->assertRedirect('/susu')
            ->assertSessionHas('success');

        $log = LogSusuIndividu::where('kambing_id', $female->id)->firstOrFail();
        $this->assertEquals(2.1, (float) $log->total_liters);

        // Restock +15 bags (2 -> 17, no longer critical)
        $this->actingAs($manager)
            ->post('/susu/pakan', [
                'action' => 'restock',
                'bags' => 15,
            ])
            ->assertRedirect('/susu')
            ->assertSessionHas('success');

        $todayRecap = RekapSusu::where('record_date', $today)->firstOrFail();
        $this->assertSame(17, (int) $todayRecap->ampas_tahu_bags);

        // Consume -15 bags (17 -> 2, critical again)
        $this->actingAs($manager)
            ->post('/susu/pakan', [
                'action' => 'consume',
                'bags' => 15,
            ])
            ->assertRedirect('/susu');

        $todayRecap->refresh();
        $this->assertSame(2, (int) $todayRecap->ampas_tahu_bags);
    }

    public function test_wib_timezone_friendly_future_date_error_and_edit_delete_milk_history(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));

        $manager = User::where('email', 'dwi@kambingku.id')->firstOrFail();

        // Future date must return friendly Indonesian error message
        $tomorrow = now()->addDay()->format('Y-m-d');
        $this->actingAs($manager)
            ->post('/susu', [
                'recording_mode' => 'global',
                'record_date' => $tomorrow,
                'session_morning' => 20.0,
                'session_afternoon' => 15.0,
            ])
            ->assertSessionHasErrors([
                'record_date' => 'Tanggal perahan tidak boleh di masa depan.',
            ]);

        // Edit existing history row via PATCH /susu/{id}
        $record = RekapSusu::orderByDesc('record_date')->firstOrFail();
        $this->actingAs($manager)
            ->patch('/susu/' . $record->id, [
                'session_morning' => 19.5,
                'session_afternoon' => 16.0,
                'feed_notes' => 'Koreksi hasil ukur sore',
            ])
            ->assertRedirect('/susu')
            ->assertSessionHas('success', 'Data perahan berhasil diperbarui.');

        $record->refresh();
        $this->assertEquals(19.5, (float) $record->session_morning);
        $this->assertEquals(16.0, (float) $record->session_afternoon);
        $this->assertEquals(35.5, (float) $record->total_liters);
        $this->assertSame('Koreksi hasil ukur sore', $record->feed_notes);

        // Delete row via DELETE /susu/{id}
        $this->actingAs($manager)
            ->delete('/susu/' . $record->id)
            ->assertRedirect('/susu')
            ->assertSessionHas('success', 'Data perahan berhasil dihapus.');

        $this->assertDatabaseMissing('rekap_susu', ['id' => $record->id]);
    }
}
