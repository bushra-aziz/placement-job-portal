<?php

namespace App\Models;

use App\Enums\OpportunityStatus;
use App\Enums\OpportunityType;
use App\Enums\WorkMode;
use Database\Factories\OpportunityFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Opportunity extends Model
{
    /** @use HasFactory<OpportunityFactory> */
    use HasFactory, SoftDeletes;

    /**
     * `company_id`, `posted_by`, `slug`, `status` and `published_at` are set by
     * OpportunityService so ownership and lifecycle cannot be forged by input.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'description',
        'type',
        'work_mode',
        'city',
        'salary_min',
        'salary_max',
        'currency',
        'closes_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => OpportunityType::class,
            'work_mode' => WorkMode::class,
            'status' => OpportunityStatus::class,
            'salary_min' => 'integer',
            'salary_max' => 'integer',
            'published_at' => 'datetime',
            'closes_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function poster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class)->withPivot('is_required');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /**
     * Published and not past its closing date: what candidates can see and apply to.
     *
     * @param  Builder<Opportunity>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', OpportunityStatus::Published)
            ->where(fn (Builder $q) => $q->whereNull('closes_at')->orWhere('closes_at', '>', now()));
    }

    /**
     * @param  Builder<Opportunity>  $query
     */
    public function scopeForCompany(Builder $query, Company|int $company): void
    {
        $query->where('company_id', $company instanceof Company ? $company->id : $company);
    }
}
