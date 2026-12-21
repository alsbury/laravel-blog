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
        Schema::create('post_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->uuid('agent_connection_id')->nullable();
            $table->string('source', 16);
            $table->foreignId('restored_from_revision_id')->nullable()->constrained('post_revisions')->nullOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->string('excerpt', 200)->nullable();
            $table->longText('body');
            $table->text('meta_description')->nullable();
            $table->string('canonical_url')->nullable();
            $table->foreignId('featured_image_id')->nullable()->constrained('post_images')->nullOnDelete();
            $table->string('featured_image_alt', 420)->nullable();
            $table->json('tags');
            $table->timestamp('created_at')->nullable();

            $table->index(['post_id', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('post_revisions');
    }
};
