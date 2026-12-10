<?php

use App\Enums\CompanySize;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('slug', 170)->unique();
            $table->string('industry', 100)->nullable();
            $table->enum('size', array_column(CompanySize::cases(), 'value'))->nullable();
            $table->string('website')->nullable();
            $table->string('city', 100)->nullable();
            $table->text('description')->nullable();
            $table->timestamp('verified_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
