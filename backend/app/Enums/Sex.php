<?php

namespace App\Enums;

use App\Enums\Concerns\ProvidesOptions;

enum Sex: string
{
    use ProvidesOptions;

    case Male = 'male';
    case Female = 'female';
}
