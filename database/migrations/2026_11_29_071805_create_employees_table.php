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
    Schema::create('employees', function (Blueprint $table) {$table->id();
        $table->foreignId('user_id')->constrained()->onDelete('cascade');$table->string('full_name');
        $table->string('position');$table->string('contact_number')->nullable();
        $table->date('date_hired');$table->string('qr_code')->unique();      // Unique QR identifier
        $table->string('pin_code', 4)->unique();  // Unique 4-digit backup PIN$table->string('photo_path')->nullable(); // Optional ID photo
        $table->timestamps();$table->softDeletes();                    // Archive instead of delete
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
