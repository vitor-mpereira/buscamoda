<?php

namespace App\Modules\Search\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @property string $id
 * @property string $status
 * @property string $model_key
 * @property string $model_version
 * @property string|null $temporary_object_key
 * @property string|null $vector
 * @property CarbonImmutable $expires_at
 * @property CarbonImmutable $created_at
 */
final class VisualSearch extends Model
{
    use HasUuids;

    protected $table = 'search_requests';

    protected $fillable = ['id', 'owner_hash', 'status', 'temporary_object_key', 'model_key', 'model_version', 'expires_at'];

    protected $hidden = ['owner_hash', 'temporary_object_key', 'vector'];

    public function newUniqueId(): string
    {
        return (string) Str::uuid();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['expires_at' => 'immutable_datetime'];
    }

    /** @param Builder<VisualSearch> $query */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereIn('status', ['pending', 'processing'])->where('expires_at', '>', now());
    }
}
