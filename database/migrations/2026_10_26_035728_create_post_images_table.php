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
        Schema::create('post_images', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('post_id')->nullable()->constrained()->nullOnDelete();
            $table->string('mime_type', 32);
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->json('widths');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('post_images');
    }
};
