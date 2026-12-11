<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('digest_settings', function (Blueprint $table) {
            $table->string('ai_chat')->default('chatgpt');
        });
    }

    public function down(): void
    {
        Schema::table('digest_settings', function (Blueprint $table) {
            $table->dropColumn('ai_chat');
        });
    }
};
