<?php

/**
 * [PAGE-DESCRIPTION] Middleware Inertia.js untuk membagikan data global (auth user, flash, profil mitra, status alert pakan) ke seluruh halaman Vue 3.
 * [CTRL+F ANCHOR] MIDDLEWARE-INERTIA-SHARED-PROPS
 * [IMAGE-PLACEHOLDER] Menyediakan path aset resmi /images/logo/light-toggle.png, /images/logo/dark-toggle-v2.png, dan /images/partners/logo_goate.jpeg.
 */

namespace App\Http\Middleware;

use App\Models\RekapSusu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $latestFeedBags = null;
        if (Schema::hasTable('rekap_susu')) {
            $latestMilk = RekapSusu::orderByDesc('record_date')->first();
            $latestFeedBags = $latestMilk?->ampas_tahu_bags;
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user() ? [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                    'phone' => $request->user()->phone,
                    'role' => $request->user()->role,
                    'profile_photo_url' => $request->user()->profilePhotoUrl(),
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'farmMeta' => [
                'appName' => 'KambingKu',
                'tagline' => 'Digital Goat Farm Assistant',
                'partnerName' => 'Goate Farm',
                'partnerAlias' => 'Bianglala Farm',
                'partnerLocation' => 'Kota Cirebon, Jawa Barat',
                'ampasTahuBags' => $latestFeedBags,
                'isFeedCritical' => $latestFeedBags !== null && $latestFeedBags < 3,
                // [CTRL+F ANCHOR] SHARED-SUPPLIER-AMPASTAHU-WA
                'supplierAmpasTahuWa' => (string) config('kambingku.supplier_ampas_tahu_wa', '62895806523737'),
            ],
        ];
    }
}
