<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(config('country-utils.table', 'countries'), function (Blueprint $table) {
            $table->unsignedTinyInteger('currency_decimals')->default(2)->after('currency_name');
        });
    }

    public function down(): void
    {
        Schema::table(config('country-utils.table', 'countries'), function (Blueprint $table) {
            $table->dropColumn('currency_decimals');
        });
    }
};
