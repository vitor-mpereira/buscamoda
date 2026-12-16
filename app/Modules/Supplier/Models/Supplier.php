<?php

namespace App\Modules\Supplier\Models;

use App\Modules\Catalog\Models\Offer;
use Database\Factories\SupplierFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(SupplierFactory::class)]
class Supplier extends Model
{
    /** @use HasFactory<SupplierFactory> */
    use HasFactory;

    protected $fillable = ['name', 'slug', 'description', 'city', 'state', 'neighborhood', 'contact_type', 'official_contact'];

    protected $hidden = ['authorization_reference'];

    protected $attributes = ['status' => 'draft', 'authorization_status' => 'pending'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'authorized_at' => 'immutable_datetime',
            'authorization_expires_at' => 'immutable_datetime',
            'verified_at' => 'immutable_datetime',
        ];
    }

    /** @return HasMany<Offer, $this> */
    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }
}
