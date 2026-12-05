<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_menu_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('menu_key', 80);
            $table->unsignedInteger('visit_count')->default(1);
            $table->timestamp('last_visited_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'menu_key'], 'user_menu_visits_user_key_unique');
            $table->index(['user_id', 'visit_count', 'last_visited_at'], 'user_menu_visits_ranking_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_menu_visits');
    }
};
