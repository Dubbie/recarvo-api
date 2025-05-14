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
        Schema::create('listing_feature_selected_options', function (Blueprint $table) {
            $table->foreignId('listing_feature_value_id')->constrained()->onDelete('cascade')->name('lfso_lfv_id_fk');
            $table->foreignId('feature_option_id')->constrained()->onDelete('cascade')->name('lfso_fo_id_fk');

            $table->primary(
                ['listing_feature_value_id', 'feature_option_id'],
                'lfso_pk'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('listing_feature_selected_options');
    }
};
