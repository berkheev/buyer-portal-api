<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Плательщик — юрлицо покупателя.
 *
 * @property int $id
 * @property string $name
 * @property string $inn
 * @property string|null $kpp
 * @property string $address
 * @property string $email
 * @property bool $is_fictional
 * @property string|null $note
 */
class Payer extends Model
{
    protected $fillable = [
        'name',
        'inn',
        'kpp',
        'address',
        'email',
        'is_fictional',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'is_fictional' => 'boolean',
        ];
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
