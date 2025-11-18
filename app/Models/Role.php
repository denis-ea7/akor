<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    use HasFactory;

    public const SERVICE_ADMIN = 1;
    public const COMPANY_OWNER = 2;
    public const COMPANY_ADMIN = 3;
    public const COMPANY_USER = 4;

    protected $fillable = [
        'name',
        'slug',
    ];

    public function assignments(): HasMany
    {
        return $this->hasMany(UserCompanyRole::class);
    }
}
