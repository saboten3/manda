<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaProject extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'company_id',
        'title',
        'description',
        'industry_id',
        'area_id',
        'sales_amount',
        'profit_amount',
        'asking_price',
        'employee_count',
        'transfer_reason',
        'is_public',
        'status',
    ];

    protected $casts = [
        'sales_amount' => 'integer',
        'profit_amount' => 'integer',
        'asking_price' => 'integer',
        'employee_count' => 'integer',
        'is_public' => 'boolean',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class, 'project_id');
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class, 'project_id');
    }

    public function negotiations(): HasMany
    {
        return $this->hasMany(Negotiation::class, 'project_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ProjectDocument::class, 'project_id');
    }

    public function documentRequests(): HasMany
    {
        return $this->hasMany(DocumentRequest::class, 'project_id');
    }

    public function scopePublic(Builder $query): Builder
    {
        return $query->where('is_public', true)->where('status', self::STATUS_PUBLISHED);
    }
}
