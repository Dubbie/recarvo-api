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
        Schema::table('listings', function (Blueprint $table) {
            if (!Schema::hasColumn('listings', 'drive_type_id')) {
                $table->unsignedBigInteger('drive_type_id')->nullable()->after('engine_cubic_capacity');
            }
            $table->foreign('drive_type_id')
                ->references('id')
                ->on('drive_types')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->dropForeign(['drive_type_id']);
            $table->dropColumn('drive_type_id');
        });
    }
};
