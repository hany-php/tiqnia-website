<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use Filament\Resources\Pages\CreateRecord;
use LaraZeus\SpatieTranslatable\Resources\Pages\CreateRecord\Concerns\Translatable;

// Target path in repo: app/Filament/Resources/ProductResource/Pages/CreateProduct.php
// NOTE: the Translatable page concern namespace was NOT verified against
// the existing CreateProject page — check it at build time (see README).

class CreateProduct extends CreateRecord
{
    use Translatable;

    protected static string $resource = ProductResource::class;
}
