<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_enabled')->default(false);
            $table->string('provider', 20)->default('gemini'); // gemini, claude
            $table->text('gemini_api_key')->nullable();
            $table->string('gemini_model', 100)->nullable();
            $table->text('claude_api_key')->nullable();
            $table->string('claude_model', 100)->nullable();
            $table->unsignedInteger('max_output_tokens')->default(1024);
            $table->decimal('temperature', 3, 2)->default(0.3);
            $table->unsignedInteger('daily_limit_per_tenant')->default(100);
            $table->string('assistant_name', 60)->default('Asisten Lokara');
            $table->text('extra_instructions')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_settings');
    }
};
