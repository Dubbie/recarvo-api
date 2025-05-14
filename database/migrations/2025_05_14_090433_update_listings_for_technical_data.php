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
            // First Registration Date (replacing 'year')
            if (Schema::hasColumn('listings', 'year')) {
                $table->renameColumn('year', 'first_registration_year');
            } elseif (!Schema::hasColumn('listings', 'first_registration_year')) {
                $table->year('first_registration_year')->after('price_amount');
            }
            $table->unsignedTinyInteger('first_registration_month')->nullable()->after('first_registration_year');

            // Number of Owners
            $table->unsignedTinyInteger('number_of_owners')->nullable()->after('first_registration_month');

            // Power (kilowatts)
            $table->unsignedSmallInteger('kilowatts')->nullable()->after('horsepower');

            // Engine Displacement (cubic capacity)
            $table->unsignedInteger('engine_cubic_capacity')->nullable()->after('engine_displacement');

            // Vehicle Damaged
            $table->boolean('was_damaged')->nullable()->default(false)->after('contact_email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->dropColumn('was_damaged');
            $table->dropColumn('engine_cubic_capacity');
            $table->dropColumn('kilowatts');
            $table->dropColumn('number_of_owners');
            $table->dropColumn('first_registration_month');
            if (Schema::hasColumn('listings', 'first_registration_year') && !Schema::hasColumn('listings', 'year')) {
                $table->renameColumn('first_registration_year', 'year');
            } elseif (Schema::hasColumn('listings', 'first_registration_year')) {
                $table->dropColumn('first_registration_year');
            }
        });
    }
};
