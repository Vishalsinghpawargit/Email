<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outlook_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('microsoft_id');
            $table->string('email');
            $table->string('name')->nullable();
            $table->string('avatar')->nullable();
            $table->text('access_token');
            $table->text('refresh_token')->nullable();
            $table->timestamp('token_expires_at');
            $table->boolean('is_connected')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'email']);
            $table->index('microsoft_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outlook_accounts');
    }
};
