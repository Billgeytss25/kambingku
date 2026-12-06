<?php

/**
 * [PAGE-DESCRIPTION] Feature Test otomatis Sprint 1 KambingKu — memverifikasi skema database MySQL, DatabaseSeeder 100 ekor, autentikasi Mas Dwi & Bu Hesti, KPI Dashboard, dan seluruh 8 rute halaman web.
 * [CTRL+F ANCHOR] TEST-SPRINT-1-FOUNDATION
 * [IMAGE-PLACEHOLDER] Juga memverifikasi keberadaan file aset statis resmi /images/logo/light-toggle.png, /images/logo/dark-toggle-v2.png, dan /images/partners/logo_goate.jpeg.
 */

namespace Tests\Feature;

use App\Models\JadwalRutin;
use App\Models\Kambing;
use App\Models\MutasiTernak;
use App\Models\RekamMedis;
use App\Models\RekapSusu;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SprintOneFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_official_static_image_assets_exist(): void
    {
        $this->assertFileExists(public_path('images/logo/light-toggle.png'));
        $this->assertFileExists(public_path('images/logo/dark-toggle-v2.png'));
        $this->assertFileExists(public_path('images/partners/logo_goate.jpeg'));
    }

    public function test_database_seeder_populates_exact_mpd_v2_dataset(): void
    {
        $this->assertSame(2, User::count());
        $this->assertDatabaseHas('users', ['email' => 'dwi@kambingku.id', 'role' => 'manager_kandang']);
        $this->assertDatabaseHas('users', ['email' => 'hesti@kambingku.id', 'role' => 'owner']);

        $this->assertSame(100, Kambing::count());
        $this->assertSame(38, Kambing::where('breed', 'Saanen')->count());
        $this->assertSame(34, Kambing::where('breed', 'Sapera')->count());
        $this->assertSame(27, Kambing::where('breed', 'PE')->count());
        $this->assertSame(1, Kambing::where('breed', 'Pigmi')->count());
        $this->assertSame(12, Kambing::where('is_superior_breeding', true)->count());

        $this->assertGreaterThanOrEqual(14, RekapSusu::count());
        $latestMilk = RekapSusu::orderByDesc('record_date')->first();
        $this->assertNotNull($latestMilk);
        $this->assertEquals(35.50, (float) $latestMilk->total_liters);
        $this->assertSame(2, (int) $latestMilk->ampas_tahu_bags);

        $this->assertGreaterThan(0, MutasiTernak::count());
        $this->assertSame(2, RekamMedis::where('healing_status', 'dalam_perawatan')->count());
        $this->assertGreaterThan(0, JadwalRutin::count());
    }

    public function test_guest_is_redirected_to_login_and_can_view_login_page(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/dashboard')->assertRedirect('/login');

        $this->get('/login')
            ->assertOk()
            ->assertSee('Auth\/Login', false);
    }

    public function test_mas_dwi_can_login_and_see_dashboard_kpis_and_all_8_routes(): void
    {
        // [CTRL+F ANCHOR] TEST-LOGIN-KAMBINGKU-2026
        $this->post('/login', [
            'email' => 'dwi@kambingku.id',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $response = $this->post('/login', [
            'email' => 'dwi@kambingku.id',
            'password' => 'kambingku2026',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $this->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('auth.user.name', 'Mas Dwi')
                ->where('kpi.activePopulation', 100)
                ->where('kpi.superiorCount', 12)
                ->where('kpi.milkTodayTotal', 35.5)
                ->where('kpi.sickCount', 2)
                ->where('kpi.ampasTahuBags', 2)
                ->where('kpi.isFeedCritical', true)
                ->where('farmMeta.supplierAmpasTahuWa', '62895806523737')
            );

        foreach (['/ternak', '/ternak/create', '/ternak/1', '/susu', '/kesehatan', '/jadwal'] as $route) {
            $this->get($route)->assertOk();
        }

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_bu_hesti_can_login_and_access_dashboard(): void
    {
        $this->post('/login', [
            'email' => 'hesti@kambingku.id',
            'password' => 'kambingku2026',
        ])->assertRedirect('/dashboard');

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Bu Hesti');
    }

    public function test_google_oauth_whitelist_authenticates_official_goate_farm_emails_only(): void
    {
        // [CTRL+F ANCHOR] TEST-GOOGLE-OAUTH-WHITELIST-GOATE-FARM
        $this->post('/login/google', [
            'google_email' => 'stranger@gmail.com',
        ])->assertSessionHasErrors('google_email');
        $this->assertGuest();

        $this->post('/login/google', [
            'google_email' => 'Farmbianglala@gmail.com',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs(User::where('email', 'dwi@kambingku.id')->firstOrFail());

        $this->post('/logout');
        $this->assertGuest();

        $this->post('/login/google', [
            'google_email' => 'hestymanwani@gmail.com',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs(User::where('email', 'hesti@kambingku.id')->firstOrFail());
    }

    public function test_user_can_view_and_update_profile_with_whatsapp_phone(): void
    {
        $user = User::where('email', 'dwi@kambingku.id')->firstOrFail();

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile/Edit')
                ->where('profile.name', 'Mas Dwi')
                ->where('profile.email', 'dwi@kambingku.id')
                ->where('profile.phone', '081234567890')
            );

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => 'Mas Dwi Saputra',
                'email' => 'dwi@kambingku.id',
                'phone' => '+6281234569999',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Mas Dwi Saputra',
            'phone' => '+6281234569999',
        ]);

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => 'Mas Dwi Saputra',
                'email' => 'dwi@kambingku.id',
                'phone' => 'invalid-phone@@@',
            ])
            ->assertSessionHasErrors('phone');
    }

    public function test_user_can_upload_profile_avatar_and_see_it_in_shared_auth_props(): void
    {
        Storage::fake('public');

        $user = User::where('email', 'dwi@kambingku.id')->firstOrFail();
        $pngBytes = file_get_contents(public_path('images/logo/light-toggle.png'));
        $validFile = UploadedFile::fake()->createWithContent('mas-dwi.png', $pngBytes);

        $this->actingAs($user)
            ->post('/profile', [
                'name' => 'Mas Dwi',
                'email' => 'dwi@kambingku.id',
                'phone' => '081234567890',
                'photo' => $validFile,
            ])
            ->assertRedirect('/profile')
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertNotNull($user->profile_photo_path);
        $this->assertStringStartsWith('avatars/', $user->profile_photo_path);
        Storage::disk('public')->assertExists($user->profile_photo_path);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.profile_photo_url', Storage::url($user->profile_photo_path))
            );

        // Invalid mime type should fail validation
        $badFile = UploadedFile::fake()->create('script.pdf', 100, 'application/pdf');
        $this->actingAs($user)
            ->post('/profile', [
                'name' => 'Mas Dwi',
                'email' => 'dwi@kambingku.id',
                'phone' => '081234567890',
                'photo' => $badFile,
            ])
            ->assertSessionHasErrors('photo');
    }
}
