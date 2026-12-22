<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_phase_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_phase_id')->constrained()->cascadeOnDelete();
            $table->string('media_type', 20);
            $table->string('file_path');
            $table->string('original_name');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_phase_media');
    }
};
