<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    public const TYPE_PAID = 'Paid Holiday';

    public const TYPE_UNPAID = 'Unpaid Holiday';

    public const TYPE_SPECIAL = 'Special Holiday';

    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_PRESET = 'asean_preset';

    protected $fillable = [
        'name',
        'holiday_date',
        'holiday_type',
        'country_code',
        'source',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'holiday_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function isPaid(): bool
    {
        return in_array($this->holiday_type, [self::TYPE_PAID, self::TYPE_SPECIAL], true);
    }
}
