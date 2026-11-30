<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
public function up(): void
{
    Schema::create('schedules', function (Blueprint $table) {
        $table->id();
        $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
        $table->string('day_of_week'); // Monday, Tuesday, ..., Sunday
        $table->time('start_time');
        $table->time('end_time');
        $table->unsignedInteger('grace_period_minutes')->default(15);
        $table->timestamps();

        $table->unique(['employee_id', 'day_of_week']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
