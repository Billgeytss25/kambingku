<?php

/**
 * [PAGE-DESCRIPTION] Controller Halaman Profil Pengguna (/profile) untuk mengelola Nama, Email aktif, Nomor HP/WhatsApp darurat pakan, serta unggah Foto Profil avatar ke public/storage/avatars.
 * [CTRL+F ANCHOR] CONTROLLER-USER-PROFILE
 * [IMAGE-PLACEHOLDER] Foto profil disimpan ke disk public (avatars/) dan disajikan melalui /storage/avatars/ pada Sidebar, Navbar, dan halaman Profil.
 */

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('Profile/Edit', [
            'profile' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone ?? '',
                'role' => $user->role,
                'profile_photo_url' => $user->profilePhotoUrl(),
                'joined_at' => $user->created_at
                    ? Carbon::parse($user->created_at)->translatedFormat('d M Y')
                    : '-',
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone' => [
                'nullable',
                'string',
                'max:25',
                'regex:/^[0-9+\-\s()]{8,25}$/',
            ],
            'photo' => [
                'nullable',
                'image',
                'mimes:jpeg,png,jpg,webp',
                'max:2048',
            ],
            'remove_photo' => ['nullable', 'boolean'],
        ], [
            'phone.regex' => 'Format nomor HP/WhatsApp tidak valid. Gunakan angka 8–25 karakter (contoh: 081234567890 atau +6281234567890).',
            'photo.image' => 'Berkas foto profil harus berupa gambar yang valid.',
            'photo.mimes' => 'Format foto profil harus jpeg, png, jpg, atau webp.',
            'photo.max' => 'Ukuran foto profil maksimal 2 MB (2048 KB).',
        ]);

        if ($request->boolean('remove_photo') && ! $request->hasFile('photo')) {
            if ($user->profile_photo_path) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }
            $user->profile_photo_path = null;
        }

        if ($request->hasFile('photo')) {
            if ($user->profile_photo_path) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }
            $user->profile_photo_path = $request->file('photo')->store('avatars', 'public');
        }

        $user->fill([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'phone' => isset($validated['phone']) && trim((string) $validated['phone']) !== ''
                ? trim((string) $validated['phone'])
                : null,
        ]);

        $user->save();

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Profil pengguna & foto avatar berhasil diperbarui!');
    }
}
