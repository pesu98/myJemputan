<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vip_guests', function (Blueprint $table) {
            $table->char('short_code', 16)->virtualAs('substr(token, 1, 16)')->unique();
        });
    }

    public function down(): void
    {
        Schema::table('vip_guests', fn (Blueprint $table) => $table->dropUnique(['short_code']));
        Schema::table('vip_guests', fn (Blueprint $table) => $table->dropColumn('short_code'));
    }
};
