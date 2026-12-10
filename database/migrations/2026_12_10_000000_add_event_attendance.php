<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rsvps', function (Blueprint $table) {
            $table->timestamp('checked_in_at')->nullable();
        });
        Schema::create('vip_guests', function (Blueprint $table) {
            $table->id();
            $table->char('token', 48)->unique();
            $table->string('name');
            $table->string('role');
            $table->string('attendance')->nullable();
            $table->timestamp('responded_at')->nullable();
        });
        $guests = [
            ['Yang Berhormat Dato’ Haji Hasrin Kamal bin Hashim', 'Timbalan Setiausaha Kerajaan Negeri Johor (Sukan, Belia dan Sukarelawan), Mantan Datuk Bandar MBIP'],
            ['YBhg. Datin Hajah Zarimah binti Sapie', 'Mantan Pengerusi PUSPANITA MBIP'],
            ['YBhg. Tuan Haji Fizwan bin Dato’ Haji Mohd Rashidi', 'Datuk Bandar MBIP'],
            ['YDH. Puan Hajah Nur Azmah binti Dato’ Haji Mohd Naim', 'Pengerusi PUSPANITA MBIP'],
            ['YBhg. Datuk Haji Mohammad Khairi bin A. Malik', 'Ketua Whip MBIP'],
            ['Tuan Haji Ezahar bin Haji Abu Sairin', 'Setiausaha MBIP'],
            ['Encik Shahrulizam bin Abdul Rashid', 'Timbalan Setiausaha MBIP'],
        ];
        foreach ($guests as [$name, $role]) {
            DB::table('vip_guests')->insert(compact('name', 'role') + ['token' => bin2hex(random_bytes(24))]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vip_guests');
        Schema::table('rsvps', fn (Blueprint $table) => $table->dropColumn('checked_in_at'));
    }
};
