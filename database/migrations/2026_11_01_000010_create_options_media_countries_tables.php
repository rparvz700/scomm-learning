<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Key/value site settings (loaded once and cached by App\Support\Options).
        if (! Schema::hasTable('options')) {
            Schema::create('options', function (Blueprint $table) {
                $table->id();
                $table->string('option_key', 50)->nullable()->unique();
                $table->text('option_value')->nullable();
            });
        }

        if (! Schema::hasTable('media')) {
            Schema::create('media', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('name')->nullable();
                $table->string('title')->nullable();
                $table->string('alt_text')->nullable();
                $table->string('slug')->nullable()->index();
                $table->string('slug_ext')->nullable();
                $table->string('file_size')->nullable();
                $table->string('mime_type')->nullable();
                $table->text('metadata')->nullable();
                $table->integer('sort_order')->default(0)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('countries')) {
            Schema::create('countries', function (Blueprint $table) {
                $table->id();
                $table->string('country_code', 3)->nullable();
                $table->string('currency_code', 9)->nullable();
                $table->string('currency_symbol', 3)->nullable();
                $table->integer('currency_decimals')->nullable();
                $table->string('iso2', 2)->nullable();
                $table->string('iso3', 3)->nullable();
                $table->char('continent_code', 2)->nullable();
                $table->string('name')->nullable();
                $table->string('calling_code', 3)->nullable();
                $table->string('flag', 6)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('countries');
        Schema::dropIfExists('media');
        Schema::dropIfExists('options');
    }
};
