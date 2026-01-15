<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('venues', function (Blueprint $table) {
            // Drop kolom lama (jika ada)
            $table->dropColumn('city');
        });

        Schema::table('venues', function (Blueprint $table) {
            // Tambah kolom wilayah baru
            $table->string('province_id')->nullable()->after('address');
            $table->string('province_name')->nullable()->after('province_id');
            $table->string('regency_id')->nullable()->after('province_name');
            $table->string('regency_name')->nullable()->after('regency_id');
            $table->string('district_id')->nullable()->after('regency_name');
            $table->string('district_name')->nullable()->after('district_id');
        });
    }

    public function down(): void
    {
        Schema::table('venues', function (Blueprint $table) {
            $table->dropColumn([
                'province_id', 'province_name',
                'regency_id', 'regency_name',
                'district_id', 'district_name',
            ]);
        });

        Schema::table('venues', function (Blueprint $table) {
            // Restore kolom lama
            $table->enum('city', ['medan', 'aceh', 'jakarta'])->after('address');
        });
    }
};
