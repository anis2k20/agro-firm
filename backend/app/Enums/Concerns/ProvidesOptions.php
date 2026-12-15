<?php

namespace App\Enums\Concerns;

trait ProvidesOptions
{
    public function label(): string
    {
        return __('admin.enums.'.$this->value);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (static::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
