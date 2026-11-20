<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('glamping_packages', function (Blueprint $table) {
            $table->json('includes')->nullable()->after('price');
            $table->json('facilities')->nullable()->after('includes');
            $table->text('requirements')->nullable()->after('facilities');
            $table->text('notes')->nullable()->after('requirements');
        });

        $includes = ['Welcome Drink', 'Breakfast 2 orang'];
        $facilities = [
            'Tenda',
            'Stop charger',
            'Double bed',
            'Selimut, bantal, lemari kecil',
            'Toilet duduk 2, jongkok 2 (diluar kamar)',
            'Gazebo',
            'Pembakaran',
            'Wifi',
            'Meja lipat 1',
            'Kursi lipat 2',
        ];
        $requirements = 'KTP / Surat Nikah / Passport';
        $notes = 'Hanya untuk pasangan resmi, untuk keluarga, liburan.';

        DB::table('glamping_packages')
            ->whereIn('code', ['glamping_harian_6jam', 'glamping_menginap_24jam'])
            ->update([
                'includes' => json_encode($includes, JSON_UNESCAPED_UNICODE),
                'facilities' => json_encode($facilities, JSON_UNESCAPED_UNICODE),
                'requirements' => $requirements,
                'notes' => $notes,
            ]);
    }

    public function down(): void
    {
        Schema::table('glamping_packages', function (Blueprint $table) {
            $table->dropColumn(['includes', 'facilities', 'requirements', 'notes']);
        });
    }
};
