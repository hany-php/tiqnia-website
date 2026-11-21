<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Service;
use App\Services\SiteShellData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class ServiceController extends Controller
{
    public function index(Request $request, SiteShellData $siteShellData): View
    {
        $locale = $this->resolveLocale();
        $shell = $siteShellData->build($locale, $request->getPathInfo());

        $services = Service::query()
            ->published()
            ->with('media')
            ->ordered()
            ->get();

        return view('services.index', [
            'shell' => $shell,
            'locale' => $locale,
            'services' => $services,
        ]);
    }

    public function show(Request $request, SiteShellData $siteShellData, string $slug): View
    {
        $locale = $this->resolveLocale();
        $shell = $siteShellData->build($locale, $request->getPathInfo());

        $service = Service::query()
            ->published()
            ->where('slug', $slug)
            ->with([
                'media',
                'faqs' => static fn ($query) => $query->published()->ordered(),
                'projects' => static fn ($query) => $query->published()->with(['category', 'media'])->ordered()->limit(3),
            ])
            ->firstOrFail();

        return view('services.show', [
            'shell' => $shell,
            'locale' => $locale,
            'service' => $service,
            'features' => $this->splitLines($service->getTranslation('features', $locale, true)),
            'benefits' => $this->splitLines($service->getTranslation('benefits', $locale, true)),
            'processSteps' => $this->splitLines($service->getTranslation('process_steps', $locale, true)),
            'contactUrl' => ($locale === 'en' ? '/en' : '').'/contact?service='.$service->slug,
        ]);
    }

    /**
     * @return list<string>
     */
    private function splitLines(mixed $value): array
    {
        if (! is_string($value) || trim($value) === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', trim($value));

        if (! is_array($lines)) {
            return [];
        }

        return array_values(array_filter(
            array_map(static fn (string $line): string => trim($line), $lines),
            static fn (string $line): bool => $line !== '',
        ));
    }
}
