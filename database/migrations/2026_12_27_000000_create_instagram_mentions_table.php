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
        Schema::create('instagram_mentions', function (Blueprint $table) {
            $table->id();
            $table->string('ig_account_id')->nullable();
            $table->string('media_id')->nullable();
            $table->string('comment_id')->nullable();
            $table->unsignedBigInteger('event_time')->nullable();
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('instagram_mentions');
    }
};
