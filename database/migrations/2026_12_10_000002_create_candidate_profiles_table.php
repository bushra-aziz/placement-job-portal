<?php

use App\Enums\EducationLevel;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidate_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('headline', 150);
            $table->text('summary')->nullable();
            $table->string('city', 100)->nullable();
            $table->unsignedTinyInteger('experience_years')->default(0);
            $table->enum('education_level', array_column(EducationLevel::cases(), 'value'))->nullable();
            $table->string('resume_path')->nullable();
            $table->boolean('is_public')->default(true);
            $table->timestamps();

            $table->index(['city', 'experience_years']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidate_profiles');
    }
};
