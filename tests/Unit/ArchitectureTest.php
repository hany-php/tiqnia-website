<?php

declare(strict_types=1);

arch('app files declare strict types')
    ->expect('App')
    ->toUseStrictTypes();

arch('app code never calls env() directly')
    ->expect(['env'])
    ->not->toBeUsedIn('App');

arch('app code never leaves debug helpers behind')
    ->expect(['dd', 'dump', 'ray', 'var_dump'])
    ->not->toBeUsedIn('App');
