<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\SeoMetaBuilder;
use Illuminate\Http\Response;

final class RobotsController extends Controller
{
    public function __invoke(SeoMetaBuilder $seoMetaBuilder): Response
    {
        $origin = $seoMetaBuilder->resolveOrigin();

        $content = implode("\n", [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /livewire',
            'Disallow: /api',
            'Disallow: /analytics',
            'Disallow: /wishlist',
            'Disallow: /en/wishlist',
            'Disallow: /account',
            'Disallow: /en/account',
            '',
            'Sitemap: '.$origin.'/sitemap.xml',
            '',
        ]);

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
