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
        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('title');
            $table->string('car_version')->nullable();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_amount');
            $table->char('currency_code', 3)->default('HUF'); //ISO 4217 currency code
            $table->year('year');
            $table->unsignedInteger('mileage');
            $table->string('vin')->unique()->nullable();
            $table->string('engine_displacement')->nullable();
            $table->unsignedSmallInteger('horsepower')->nullable();
            $table->unsignedTinyInteger('number_of_doors')->nullable();
            $table->unsignedTinyInteger('number_of_seats')->nullable();
            $table->unsignedTinyInteger('gear_count')->nullable(); // Specific for manual, or if auto specifies it

            $table->string('location_city');
            $table->string('location_region')->nullable();
            $table->char('location_country_code', 2)->default('HU'); // Example default

            $table->string('status')->default('draft'); // 'available', 'pending', 'sold', 'draft', 'expired'
            $table->boolean('is_new')->default(false);
            $table->string('contact_phone')->nullable();
            $table->string('contact_email')->nullable();

            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('car_model_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('fuel_type_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('transmission_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('body_type_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('exterior_color_id')->nullable()->constrained('colors')->nullOnDelete();
            $table->foreignId('interior_color_id')->nullable()->constrained('colors')->nullOnDelete();

            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('listings');
    }
};
