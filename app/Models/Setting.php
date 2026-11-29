<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = static::query()->where('key', $key)->value('value');

        return $value === null || $value === '' ? $default : $value;
    }

    public static function put(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function companyName(): string
    {
        return (string) static::get('company_name', config('estoque.company_name'));
    }

    public static function maxOperatorDiscountPercent(): int
    {
        return (int) static::get('max_discount_operator_percent', config('estoque.max_discount_operator_percent'));
    }
}
