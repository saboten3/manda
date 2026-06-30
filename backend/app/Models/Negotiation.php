<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Negotiation extends Model
{
    use HasFactory;

    public const STATUS_INITIAL = 'initial';
    public const STATUS_NDA = 'nda';
    public const STATUS_MEETING = 'meeting';
    public const STATUS_DUE_DILIGENCE = 'due_diligence';
    public const STATUS_AGREED = 'agreed';
    public const STATUS_LOST = 'lost';
    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [
        self::STATUS_INITIAL,
        self::STATUS_NDA,
        self::STATUS_MEETING,
        self::STATUS_DUE_DILIGENCE,
        self::STATUS_AGREED,
        self::STATUS_LOST,
        self::STATUS_CLOSED,
    ];

    protected $fillable = [
        'project_id',
        'buyer_user_id',
        'seller_company_id',
        'staff_user_id',
        'inquiry_id',
        'status',
        'note',
        'last_contacted_at',
    ];

    protected $casts = [
        'last_contacted_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(MaProject::class, 'project_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_user_id');
    }

    public function sellerCompany(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'seller_company_id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_user_id');
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }
}
