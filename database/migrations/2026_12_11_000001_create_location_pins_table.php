<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        // Barangays table — shared location database
        Schema::create('barangays', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('municipality');
            $table->string('province')->default('Pangasinan');
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['name', 'municipality']);
        });

        // Location pins table — persistent across sessions
        Schema::create('location_pins', function (Blueprint $table) {
            $table->id();
            $table->string('name');                       // barangay / location name
            $table->string('municipality');
            $table->string('province')->default('Pangasinan');
            $table->string('pin_type')->default('barangay'); // barangay | other
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('location_pins');
        Schema::dropIfExists('barangays');
    }
};
