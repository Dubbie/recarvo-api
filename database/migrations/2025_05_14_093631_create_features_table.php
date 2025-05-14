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
        Schema::create('features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feature_category_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->enum('value_type', ['boolean', 'select_single', 'select_multiple', 'text', 'number', 'date'])
                ->default('boolean');
            $table->boolean('is_required')->default(false);
            $table->enum('filter_type', ['toggle', 'dropdown', 'checkbox_group', 'radio_group', 'text_input', 'number_input', 'date_picker', 'range_slider'])
                ->nullable();
            $table->json('filter_options')->nullable(); // For range_slider (min, max, step), or other specific filter configs
            $table->integer('order')->default(0);
            $table->timestamps();

            $table->unique(['feature_category_id', 'name']); // Name unique within a category
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('features');
    }
};
