<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->string('media_path')->nullable();
            $table->string('media_type', 20)->nullable();
            $table->string('media_name')->nullable();
            $table->string('media_url', 2048)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->dropColumn(['media_path', 'media_type', 'media_name', 'media_url']);
        });
    }
};
