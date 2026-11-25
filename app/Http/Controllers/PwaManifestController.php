<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\PwaManifestBuilder;
use App\Settings\PwaSettings;
use Illuminate\Http\Response;
use JsonException;

final class PwaManifestController extends Controller
{
    public function __construct(
        private readonly PwaSettings $pwaSettings,
        private readonly PwaManifestBuilder $manifestBuilder,
    ) {}

    /**
     * @throws JsonException
     */
    public function show(string $locale = 'ar'): Response
    {
        if (! $this->pwaSettings->enabled) {
            abort(404);
        }

        $manifest = $this->manifestBuilder->build($locale);

        return response(
            json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR),
            200,
            [
                'Content-Type' => 'application/manifest+json; charset=utf-8',
                'Cache-Control' => 'public, max-age=300',
            ],
        );
    }
}
