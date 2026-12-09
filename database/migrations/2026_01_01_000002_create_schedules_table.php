<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('target_category', 30)->default('all'); // all, pos_bakum, outsourcing
            $table->string('check_in_time', 5)->default('08:00');   // HH:MM
            $table->string('check_out_time', 5)->default('16:00');  // HH:MM
            $table->unsignedSmallInteger('late_tolerance_minutes')->default(15);
            $table->json('work_days')->nullable(); // [1,2,3,4,5] ISO-8601 (1=Senin .. 7=Minggu)
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
