<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(config('country-utils.table', 'countries'), function (Blueprint $table) {
            $table->string('continent')->nullable()->after('currency_decimals')->index();
            $table->string('region')->nullable()->after('continent')->index();
        });
    }

    public function down(): void
    {
        Schema::table(config('country-utils.table', 'countries'), function (Blueprint $table) {
            $table->dropIndex(['continent']);
            $table->dropIndex(['region']);
            $table->dropColumn(['continent', 'region']);
        });
    }
};
