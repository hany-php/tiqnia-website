<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\TiqniaConfig;
use Illuminate\Support\Facades\App;

abstract class Controller
{
    protected function resolveLocale(): string
    {
        $detected = App::currentLocale();

        return in_array($detected, TiqniaConfig::locales(), true)
            ? $detected
            : TiqniaConfig::defaultLocale();
    }
}
