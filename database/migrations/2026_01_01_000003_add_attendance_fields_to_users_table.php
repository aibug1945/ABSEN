<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('user')->after('password'); // admin, user
            $table->string('category', 30)->nullable()->after('role'); // pos_bakum, outsourcing
            $table->string('status', 20)->default('pending')->after('category'); // pending, approved, rejected
            $table->foreignId('schedule_id')->nullable()->after('status')->constrained('schedules')->nullOnDelete();
            $table->foreignId('location_id')->nullable()->after('schedule_id')->constrained('locations')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('location_id');
            $table->unsignedBigInteger('approved_by')->nullable()->after('approved_at');
            $table->string('rejection_reason')->nullable()->after('approved_by');

            $table->index(['role', 'status']);
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['schedule_id']);
            $table->dropForeign(['location_id']);
            $table->dropIndex(['role', 'status']);
            $table->dropIndex(['category']);
            $table->dropColumn([
                'role',
                'category',
                'status',
                'schedule_id',
                'location_id',
                'approved_at',
                'approved_by',
                'rejection_reason',
            ]);
        });
    }
};
