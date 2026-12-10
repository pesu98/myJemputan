<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const REDUCTIONS = [
        'Jabatan Undang-Undang' => 1,
        'Unit Audit Dalam' => 1,
        'Jabatan Perancangan Pembangunan' => 2,
        'Jabatan Kejuruteraan' => 2,
        'Jabatan Bangunan' => 2,
    ];

    private const OLD_NAME = 'Encik Ungku Ahmd bin Haji Ungku Mohd Zakaria';
    private const CORRECT_NAME = 'Encik Ungku Ahmad bin Haji Ungku Mohd Zakaria';

    public function up(): void
    {
        DB::transaction(function () {
            foreach (self::REDUCTIONS as $name => $seats) {
                DB::table('departments')->where('name', $name)->decrement('quota', $seats);
            }
            DB::table('vip_guests')->where('name', self::OLD_NAME)->update(['name' => self::CORRECT_NAME]);
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            foreach (self::REDUCTIONS as $name => $seats) {
                DB::table('departments')->where('name', $name)->increment('quota', $seats);
            }
            DB::table('vip_guests')->where('name', self::CORRECT_NAME)->update(['name' => self::OLD_NAME]);
        });
    }
};
