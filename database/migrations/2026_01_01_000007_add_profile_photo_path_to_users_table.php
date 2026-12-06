<?php

/**
 * [PAGE-DESCRIPTION] Migrasi tambahan kolom profile_photo_path pada tabel users untuk menyimpan path foto profil unggahan pengguna (public/storage/avatars).
 * [CTRL+F ANCHOR] MIGRATION-USERS-ADD-PROFILE-PHOTO-PATH
 * [IMAGE-PLACEHOLDER] Menyimpan path file avatar yang disajikan melalui symlink /storage/avatars/.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('profile_photo_path', 2048)->nullable()->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('profile_photo_path');
        });
    }
};
