<?php

use App\Enums\ApplicationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $statuses = array_column(ApplicationStatus::cases(), 'value');

        Schema::create('applications', function (Blueprint $table) use ($statuses) {
            $table->id();
            $table->foreignId('opportunity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('candidate_id')->constrained('candidate_profiles')->cascadeOnDelete();
            $table->text('cover_letter')->nullable();
            $table->string('resume_path')->nullable(); // snapshot of the CV at apply time
            $table->enum('status', $statuses)->default(ApplicationStatus::Submitted->value);
            $table->timestamp('withdrawn_at')->nullable();
            $table->timestamps();

            // A candidate can apply to an opportunity only once, even under concurrent requests.
            $table->unique(['opportunity_id', 'candidate_id']);
            $table->index(['opportunity_id', 'status', 'created_at']);
            $table->index(['candidate_id', 'created_at']);
        });

        // Append-only audit trail: no updated_at, never updated or deleted by app code.
        Schema::create('application_status_histories', function (Blueprint $table) use ($statuses) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->enum('from_status', $statuses)->nullable();
            $table->enum('to_status', $statuses);
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $table->text('note')->nullable();
            $table->boolean('is_internal')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['application_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_status_histories');
        Schema::dropIfExists('applications');
    }
};
