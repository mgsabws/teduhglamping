<?php

namespace Database\Seeders;

use App\Models\GlampingPackage;
use Illuminate\Database\Seeder;

class GlampingPackageSeeder extends Seeder
{
    public function run(): void
    {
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

        $packages = [
            [
                'code' => 'glamping_harian_6jam',
                'name' => 'Harian / 6 Jam',
                'duration_hours' => 6,
                'price' => 150000,
                'includes' => $includes,
                'facilities' => $facilities,
                'requirements' => $requirements,
                'notes' => $notes,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'code' => 'glamping_menginap_24jam',
                'name' => 'Menginap / 24 Jam',
                'duration_hours' => 24,
                'price' => 250000,
                'includes' => $includes,
                'facilities' => $facilities,
                'requirements' => $requirements,
                'notes' => $notes,
                'is_active' => true,
                'sort_order' => 2,
            ],
        ];

        foreach ($packages as $package) {
            GlampingPackage::updateOrCreate(
                ['code' => $package['code']],
                $package,
            );
        }

        GlampingPackage::query()
            ->whereNotIn('code', array_column($packages, 'code'))
            ->update(['is_active' => false]);
    }
}
