<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const NAMES = [
        'Sr. Nawal binti Mohd Khudzairi',
        'Ts. Haryanti binti Abdol Rahman',
        'Puan Zarina binti Haji Mohd Ali',
        'Encik Ungku Ahmd bin Haji Ungku Mohd Zakaria',
        'Ir. Ts. Rosaidi bin Ibrahim',
        'TPr. Ruzanna binti Mohamed',
    ];

    public function up(): void
    {
        $guests = [];
        foreach (self::NAMES as $name) {
            $guests[] = ['name' => $name, 'role' => '', 'token' => bin2hex(random_bytes(24))];
        }

        DB::table('vip_guests')->insert($guests);
    }

    public function down(): void
    {
        DB::table('vip_guests')->whereIn('name', self::NAMES)->where('role', '')->delete();
    }
};
