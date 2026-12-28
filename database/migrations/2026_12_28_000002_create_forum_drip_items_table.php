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
            $table->unsignedBigInteger('node_id')->nullable()->index();
            $table->text('body');
            $table->json('answers');
            $table->string('status')->default('pending')->index();
            $table->foreignId('forum_post_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forum_drip_items');
    }
};
