<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const NAMES = [
        'Khidmat Pengurusan' => 'Jabatan Khidmat Pengurusan',
        'Kewangan' => 'Jabatan Kewangan',
        'Penilaian Dan Pengurusan Harta' => 'Jabatan Penilaian Dan Pengurusan Harta',
        'Perancangan Pembangunan' => 'Jabatan Perancangan Pembangunan',
        'Kejuruteraan' => 'Jabatan Kejuruteraan',
        'Bangunan' => 'Jabatan Bangunan',
        'Kesihatan Awam' => 'Jabatan Kesihatan Awam',
        'Pelesenan' => 'Jabatan Pelesenan',
        'Penguatkuasaan' => 'Jabatan Penguatkuasaan',
        'Pembangunan Masyarakat' => 'Jabatan Pembangunan Masyarakat',
        'Landskap' => 'Jabatan Landskap',
        'Undang-Undang' => 'Jabatan Undang-Undang',
        'Korporat Dan Perhubungan Awam' => 'Jabatan Korporat Dan Perhubungan Awam',
        'Teknologi Maklumat' => 'Jabatan Teknologi Maklumat',
        'Audit Dalam' => 'Unit Audit Dalam',
        'Pengurusan Strategik' => 'Unit Pengurusan Strategik',
        'Integriti' => 'Unit Integriti',
        'Pusat Sehenti (Osc)' => 'Unit Pusat Sehenti (One Stop Centre)',
        'Pesuruhjaya Bangunan (Cob)' => 'Unit Pesuruhjaya Bangunan (Commissioner of Building)',
        'Bandar Pintar' => 'Unit Bandar Pintar',
    ];

    public function up(): void
    {
        $this->renameDepartments(self::NAMES);
    }

    public function down(): void
    {
        $this->renameDepartments(array_flip(self::NAMES));
    }

    private function renameDepartments(array $names): void
    {
        DB::transaction(function () use ($names) {
            foreach ($names as $from => $to) {
                DB::table('departments')->where('name', $from)->update(['name' => $to]);
            }
        });
    }
};
