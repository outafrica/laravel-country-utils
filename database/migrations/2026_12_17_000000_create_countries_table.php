<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('country-utils.table', 'countries'), function (Blueprint $table) {
            $table->id();
            $table->char('iso2', 2)->unique();
            $table->char('iso3', 3)->unique();
            $table->string('name')->unique();
            $table->string('phone_code');
            $table->string('calling_code')->index();
            $table->char('currency_code', 3)->index();
            $table->string('currency_name');
            $table->string('flag');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('country-utils.table', 'countries'));
    }
};
