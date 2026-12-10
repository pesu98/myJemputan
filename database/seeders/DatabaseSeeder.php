<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $rows = json_decode(file_get_contents(database_path('data/department-quotas.json')), true, flags: JSON_THROW_ON_ERROR);
        $expected = config('invitation.quota_total');
        $total = array_sum($rows);
        if (count($rows) !== 23 || $total !== $expected) {
            $this->command?->warn("Semak peruntukan kuota. Jumlah tempat: $total. Jumlah ditetapkan: $expected.");
        }

        DB::transaction(function () use ($rows) {
            foreach ($rows as $name => $quota) {
                DB::table('departments')->insertOrIgnore([
                    'name' => $name,
                    'quota' => $quota,
                    'token' => bin2hex(random_bytes(24)),
                ]);
            }
        });
    }
}
