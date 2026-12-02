<?php

declare(strict_types=1);

namespace App\Rules;

use App\Models\YoutubeChannel;
use App\Services\Youtube\YoutubeUrlParser;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class UniqueYoutubeChannel implements ValidationRule
{
    public function __construct(
        private readonly ?int $ignoreId = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            return;
        }

        $parser = app(YoutubeUrlParser::class);
        $parsed = $parser->parseChannel($value);

        if ($parsed === null) {
            $fail(__('ui.youtube_error_invalid_url'));

            return;
        }

        if ($parsed['type'] === 'id') {
            $ignoreId = $this->ignoreId;
            $existing = YoutubeChannel::query()
                ->where('youtube_channel_id', $parsed['value'])
                ->when($ignoreId !== null, static fn ($q) => $q->where('id', '!=', $ignoreId))
                ->first();

            if ($existing !== null) {
                $fail(__('ui.admin_channel_duplicate_error', [
                    'channel' => $existing->localizedTitle(app()->getLocale()),
                ]));
            }
        }
    }
}
