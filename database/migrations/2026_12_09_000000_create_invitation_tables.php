<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedSmallInteger('quota');
            $table->char('token', 48)->unique();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('none');
            $table->foreignId('department_id')->nullable()->constrained();
        });
        Schema::create('staff', function (Blueprint $table) {
            $table->string('staff_no', 32)->primary();
            $table->foreignId('department_id')->constrained();
            $table->string('name');
            $table->string('email')->unique();
        });
        Schema::create('rsvps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained();
            $table->string('staff_no', 32)->unique();
            $table->string('name');
            $table->string('status', 24);
            $table->string('requested_status', 24);
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users');
            $table->timestamp('decided_at')->nullable();
            $table->index(['department_id', 'status']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rsvps');
        Schema::dropIfExists('staff');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
            $table->dropColumn('role');
        });
        Schema::dropIfExists('departments');
    }
};
