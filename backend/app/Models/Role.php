<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public const SLUG_ADMIN = 'admin';
    public const SLUG_SALES_STAFF = 'sales_staff';
    public const SLUG_BROKER = 'broker';
    public const SLUG_BUYER = 'buyer';
    public const SLUG_SELLER = 'seller';
    public const SLUG_MEMBER = 'member';

    public const STAFF_SLUGS = [self::SLUG_ADMIN, self::SLUG_SALES_STAFF, self::SLUG_BROKER];

    protected $fillable = ['slug', 'name'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
