<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forum_drip_items', function (Blueprint $table) {
            $table->id();
            $table->string('curriculum')->default('hsc');
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('chapter_id')->nullable()->constrained('chapters')->nullOnDelete();
            $table->unsignedBigInteger('node_id')->nullable()->index();
            $table->text('body');
            $table->json('answers')->nullable();
            $table->timestamps();
        });

        Schema::create('forum_answer_drip_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('forum_post_id')->constrained('forum_posts')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('chat_drip_items', function (Blueprint $table) {
            $table->id();
            $table->text('content');
            $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_drip_items');
        Schema::dropIfExists('forum_answer_drip_items');
        Schema::dropIfExists('forum_drip_items');
    }
};
