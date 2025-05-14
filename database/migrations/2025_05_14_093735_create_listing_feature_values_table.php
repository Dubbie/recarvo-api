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
        Schema::create('listing_feature_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('feature_id')->constrained()->cascadeOnDelete();

            // Store the actual value based on feature's value_type
            $table->boolean('boolean_value')->nullable();
            $table->text('text_value')->nullable(); // For text, number, date (store date as Y-m-d string)
            $table->foreignId('selected_option_id')->nullable()
                ->constrained('feature_options')->nullOnDelete(); // For select_single

            $table->timestamps();
            $table->unique(['listing_id', 'feature_id']); // A listing can only have one value entry per feature
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('listing_feature_values');
    }
};
