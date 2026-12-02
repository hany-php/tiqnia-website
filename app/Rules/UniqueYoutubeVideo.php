<?php

declare(strict_types=1);

namespace App\Rules;

use App\Services\Youtube\YoutubeVideoImporter;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class UniqueYoutubeVideo implements ValidationRule
{
    public function __construct(
        private readonly ?int $ignoreId = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            return;
        }

        $importer = app(YoutubeVideoImporter::class);
        $existing = $importer->findDuplicateVideo($value, $this->ignoreId);

        if ($existing !== null) {
            $fail($importer->duplicateVideoMessage($existing));
        }
    }
}
