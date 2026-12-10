<?php

use App\Enums\OpportunityStatus;
use App\Enums\OpportunityType;
use App\Enums\WorkMode;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opportunities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('posted_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 150);
            $table->string('slug', 190)->unique();
            $table->text('description');
            $table->enum('type', array_column(OpportunityType::cases(), 'value'));
            $table->enum('work_mode', array_column(WorkMode::cases(), 'value'));
            $table->string('city', 100)->nullable();
            $table->unsignedInteger('salary_min')->nullable();
            $table->unsignedInteger('salary_max')->nullable();
            $table->char('currency', 3)->default('PKR');
            $table->enum('status', array_column(OpportunityStatus::cases(), 'value'))
                ->default(OpportunityStatus::Draft->value);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('closes_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Query-driven indexes (docs/ARCHITECTURE.md §4.4)
            $table->index(['status', 'published_at']);
            $table->index(['status', 'city', 'type', 'work_mode']);
            $table->index(['status', 'salary_max']);
            $table->index(['status', 'closes_at']);
            $table->index(['company_id', 'status']);
        });

        if (DB::getDriverName() === 'mysql') {
            Schema::table('opportunities', function (Blueprint $table) {
                $table->fullText(['title', 'description']);
            });
            DB::statement('ALTER TABLE opportunities ADD CONSTRAINT opportunities_salary_range_check
                CHECK (salary_min IS NULL OR salary_max IS NULL OR salary_max >= salary_min)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('opportunities');
    }
};
