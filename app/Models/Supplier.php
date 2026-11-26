<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'phone', 'address', 'notes', 'is_active'])]
class Supplier extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function payables(): HasMany
    {
        return $this->hasMany(Payable::class);
    }

    public function scopeSearch(Builder $query, ?string $keyword): void
    {
        if (! $keyword) {
            return;
        }

        $query->where(function (Builder $query) use ($keyword) {
            $query->whereLike('name', "%{$keyword}%")
                ->orWhereLike('phone', "%{$keyword}%");
        });
    }
}
