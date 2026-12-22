<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_follow_ups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commission_id')->nullable()->constrained()->nullOnDelete();
            $table->string('commission_name');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('author_name');
            $table->string('title', 180);
            $table->text('report')->nullable();
            $table->text('observations')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_follow_ups');
    }
};
