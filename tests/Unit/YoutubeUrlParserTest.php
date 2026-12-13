<?php

declare(strict_types=1);

use App\Services\Youtube\YoutubeUrlParser;

it('extracts valid 11-character YouTube video IDs from all supported URL formats', function (string $input, string $expected): void {
    $parser = new YoutubeUrlParser;

    expect($parser->extractVideoId($input))->toBe($expected);
})->with([
    'standard watch' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
    'watch with timestamp and list' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=42s&list=PL123', 'dQw4w9WgXcQ'],
    'mobile watch' => ['https://m.youtube.com/watch?v=abc_DEF-123', 'abc_DEF-123'],
    'youtu.be short' => ['https://youtu.be/dQw4w9WgXcQ?si=tracking', 'dQw4w9WgXcQ'],
    'shorts' => ['https://www.youtube.com/shorts/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
    'embed' => ['https://www.youtube.com/embed/dQw4w9WgXcQ?autoplay=1', 'dQw4w9WgXcQ'],
    'nocookie embed' => ['https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
    'live' => ['https://www.youtube.com/live/dQw4w9WgXcQ?feature=share', 'dQw4w9WgXcQ'],
    'bare host without scheme' => ['youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
    'bare 11-char ID' => ['dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
]);

it('rejects malformed or non-YouTube video URLs', function (?string $input): void {
    $parser = new YoutubeUrlParser;

    expect($parser->extractVideoId($input))->toBeNull();
})->with([
    'empty' => [''],
    'null' => [null],
    'non youtube host' => ['https://evil.example/watch?v=dQw4w9WgXcQ'],
    'javascript scheme' => ['javascript:alert(1)'],
    'too short id' => ['https://youtu.be/short'],
    'too long id' => ['https://youtu.be/dQw4w9WgXcQextra'],
    'xss quotes' => ['https://youtu.be/dQw4w9WgXcQ"onclick="alert(1)'],
]);

it('parses all supported YouTube channel URL formats', function (string $input, array $expected): void {
    $parser = new YoutubeUrlParser;

    expect($parser->parseChannel($input))->toBe($expected);
})->with([
    'channel uc url' => ['https://www.youtube.com/channel/UC_x5XG1OV2P6uZZ5FSM9Ttw', ['type' => 'id', 'value' => 'UC_x5XG1OV2P6uZZ5FSM9Ttw']],
    'handle url' => ['https://www.youtube.com/@TiqniaTech', ['type' => 'handle', 'value' => '@TiqniaTech']],
    'handle url with subpage' => ['https://www.youtube.com/@TiqniaTech/videos', ['type' => 'handle', 'value' => '@TiqniaTech']],
    'bare handle' => ['@TiqniaTech', ['type' => 'handle', 'value' => '@TiqniaTech']],
    'bare channel id' => ['UC_x5XG1OV2P6uZZ5FSM9Ttw', ['type' => 'id', 'value' => 'UC_x5XG1OV2P6uZZ5FSM9Ttw']],
    'legacy /c/ url' => ['https://www.youtube.com/c/TiqniaEgypt', ['type' => 'custom', 'value' => 'TiqniaEgypt']],
    'legacy /user/ url' => ['https://www.youtube.com/user/TiqniaLegacy', ['type' => 'username', 'value' => 'TiqniaLegacy']],
    'legacy bare custom url' => ['https://www.youtube.com/TiqniaEgypt', ['type' => 'custom', 'value' => 'TiqniaEgypt']],
]);

it('rejects invalid or non-YouTube channel URLs and enforces thumbnail host allowlist', function (): void {
    $parser = new YoutubeUrlParser;

    expect($parser->parseChannel('https://evil.example/@Tiqnia'))->toBeNull()
        ->and($parser->parseChannel('https://www.youtube.com/watch?v=dQw4w9WgXcQ'))->toBeNull()
        ->and($parser->parseChannel('https://www.youtube.com/channel/NOT_A_UC_ID'))->toBeNull()
        ->and($parser->isAllowedImageUrl('https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg'))->toBeTrue()
        ->and($parser->isAllowedImageUrl('https://i1.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg'))->toBeTrue()
        ->and($parser->isAllowedImageUrl('https://i4.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg'))->toBeTrue()
        ->and($parser->isAllowedImageUrl('https://yt3.ggpht.com/ytc/avatar=s800'))->toBeTrue()
        ->and($parser->isAllowedImageUrl('http://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg'))->toBeFalse()
        ->and($parser->isAllowedImageUrl('https://169.254.169.254/latest/meta-data/'))->toBeFalse();
});
