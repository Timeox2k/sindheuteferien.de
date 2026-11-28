<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Regional or school-type variants (e.g. SH islands, MV vocational schools) get a note
     * and are kept out of the statewide data; null means the regular statewide dates.
     */
    public function up(): void
    {
        Schema::table('school_holiday', function (Blueprint $table) {
            $table->string('exception_note')->nullable()->after('subdivisions');
        });
    }

    public function down(): void
    {
        Schema::table('school_holiday', function (Blueprint $table) {
            $table->dropColumn('exception_note');
        });
    }
};
