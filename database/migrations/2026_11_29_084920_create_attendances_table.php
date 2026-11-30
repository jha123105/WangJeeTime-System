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
    Schema::create('attendances', function (Blueprint $table) {
        $table->id();$table->foreignId('employee_id')->constrained()->cascadeOnDelete();
        $table->date('date');$table->dateTime('time_in')->nullable();
        $table->dateTime('time_out')->nullable();$table->string('status')->default('present'); // present, late, absent
        $table->string('method')->default('qr');      // qr, pin, manual$table->decimal('total_hours', 5, 2)->default(0);
        $table->string('notes')->nullable();$table->timestamps();

        $table->unique(['employee_id', 'date']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
