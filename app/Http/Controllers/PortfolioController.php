<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectCategory;
use App\Services\JsonLdBuilder;
use App\Services\SeoMetaBuilder;
use App\Services\SiteShellData;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

final class PortfolioController extends Controller
{
    public function index(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
    ): View {
        $locale = $this->resolveLocale();
        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();
        $version = SiteShellData::contentVersion();

        $activeCategorySlug = '';
        $rawCategory = $request->query('category');

        if (is_string($rawCategory)) {
            $trimmed = strtolower(trim($rawCategory));

            if (preg_match('/^[a-z0-9-]+$/', $trimmed) === 1) {
                $activeCategorySlug = $trimmed;
            }
        }

        /**
         * @var array{
         *     categories: list<array{slug: string, name: string}>,
         *     projects: list<array{slug: string, title: string, summary: string, cover: ?string, url: string, categorySlug: ?string, categoryName: string, location: string, completedYear: ?int, isSample: bool}>
         * } $catalog
         */
        $catalog = Cache::remember(
            'tiqnia.portfolio_catalog_dto.v'.$version.'.'.$locale,
            now()->addMinutes(30),
            static fn (): array => [
                'categories' => ProjectCategory::query()
                    ->active()
                    ->ordered()
                    ->whereHas('projects', static fn (Builder $query): Builder => $query->published())
                    ->get()
                    ->map(static fn (ProjectCategory $category): array => [
                        'slug' => $category->slug,
                        'name' => (string) $category->getTranslation('name', $locale, true),
                    ])
                    ->values()
                    ->all(),
                'projects' => Project::query()
                    ->published()
                    ->with(['category', 'media'])
                    ->ordered()
                    ->get()
                    ->map(static fn (Project $project): array => [
                        'slug' => $project->slug,
                        'title' => (string) $project->getTranslation('title', $locale, true),
                        'summary' => (string) $project->getTranslation('summary', $locale, true),
                        'cover' => $project->coverUrl('card'),
                        'url' => $project->publicUrl($locale),
                        'categorySlug' => $project->category?->is_active ? $project->category->slug : null,
                        'categoryName' => (string) ($project->category?->getTranslation('name', $locale, true) ?? ''),
                        'location' => (string) $project->getTranslation('location', $locale, true),
                        'completedYear' => $project->completed_year,
                        'isSample' => $project->is_sample,
                    ])
                    ->values()
                    ->all(),
            ],
        );

        $categories = $catalog['categories'];
        $projects = $activeCategorySlug !== ''
            ? array_values(array_filter(
                $catalog['projects'],
                static fn (array $project): bool => $project['categorySlug'] === $activeCategorySlug,
            ))
            : $catalog['projects'];

        $portfolioPath = $locale === 'en' ? '/en/portfolio' : '/portfolio';
        $homeUrl = $origin.($locale === 'en' ? '/en' : '/');

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $portfolioPath,
            baseUrl: $origin,
            pageTitle: (string) __('ui.portfolio_page_title', locale: $locale),
            description: (string) __('ui.portfolio_page_subtitle', locale: $locale),
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
                $jsonLdBuilder->breadcrumbList([
                    ['name' => (string) __('ui.breadcrumb_home', locale: $locale), 'url' => $homeUrl],
                    ['name' => (string) __('ui.portfolio_heading', locale: $locale), 'url' => $origin.$portfolioPath],
                ]),
            ],
        );

        return view('portfolio.index', [
            'shell' => $shell,
            'locale' => $locale,
            'categories' => $categories,
            'projects' => $projects,
            'activeCategorySlug' => $activeCategorySlug,
            'basePortfolioUrl' => $portfolioPath,
            'seo' => $seo,
        ]);
    }

    public function show(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        string $slug,
    ): View {
        $locale = $this->resolveLocale();
        $version = SiteShellData::contentVersion();

        /** @var list<string> $validSlugs */
        $validSlugs = Cache::remember(
            'tiqnia.project_slugs.v'.$version,
            now()->addMinutes(30),
            static fn (): array => Project::query()
                ->published()
                ->pluck('slug')
                ->values()
                ->all(),
        );

        if (! in_array($slug, $validSlugs, true)) {
            abort(404);
        }

        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();

        /**
         * @var array{
         *     project: array{
         *         slug: string,
         *         title: string,
         *         summary: string,
         *         challenge: string,
         *         solution: string,
         *         results: string,
         *         location: string,
         *         completedYear: ?int,
         *         isSample: bool,
         *         categorySlug: ?string,
         *         categoryName: string,
         *         serviceSlug: ?string,
         *         serviceTitle: ?string,
         *         serviceUrl: ?string,
         *         heroImage: ?string,
         *         galleryUrls: list<string>,
         *         publicUrl: string
         *     },
         *     relatedProjects: list<array{title: string, summary: string, cover: ?string, url: string}>
         * } $detail
         */
        $detail = Cache::remember(
            'tiqnia.project_show_dto.v'.$version.'.'.$slug.'.'.$locale,
            now()->addMinutes(30),
            static function () use ($slug, $locale): array {
                $project = Project::query()
                    ->published()
                    ->where('slug', $slug)
                    ->with(['category', 'service', 'media'])
                    ->firstOrFail();

                $relatedProjects = Project::query()
                    ->published()
                    ->where('id', '!=', $project->id)
                    ->where('project_category_id', $project->project_category_id)
                    ->with(['category', 'media'])
                    ->ordered()
                    ->limit(3)
                    ->get();

                return [
                    'project' => [
                        'slug' => $project->slug,
                        'title' => (string) $project->getTranslation('title', $locale, true),
                        'summary' => (string) $project->getTranslation('summary', $locale, true),
                        'challenge' => (string) $project->getTranslation('challenge', $locale, true),
                        'solution' => (string) $project->getTranslation('solution', $locale, true),
                        'results' => (string) $project->getTranslation('results', $locale, true),
                        'location' => (string) $project->getTranslation('location', $locale, true),
                        'completedYear' => $project->completed_year,
                        'isSample' => $project->is_sample,
                        'categorySlug' => $project->category?->slug,
                        'categoryName' => (string) ($project->category?->getTranslation('name', $locale, true) ?? ''),
                        'serviceSlug' => $project->service?->slug,
                        'serviceTitle' => $project->service !== null ? (string) $project->service->getTranslation('title', $locale, true) : null,
                        'serviceUrl' => $project->service?->publicUrl($locale),
                        'heroImage' => $project->coverUrl('hero'),
                        'galleryUrls' => $project->galleryUrls('hero'),
                        'publicUrl' => $project->publicUrl($locale),
                    ],
                    'relatedProjects' => $relatedProjects->map(static fn (Project $related): array => [
                        'title' => (string) $related->getTranslation('title', $locale, true),
                        'summary' => (string) $related->getTranslation('summary', $locale, true),
                        'cover' => $related->coverUrl('card'),
                        'url' => $related->publicUrl($locale),
                    ])->values()->all(),
                ];
            },
        );

        $projectData = $detail['project'];
        $portfolioPath = $locale === 'en' ? '/en/portfolio' : '/portfolio';
        $homeUrl = $origin.($locale === 'en' ? '/en' : '/');

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $projectData['publicUrl'],
            baseUrl: $origin,
            pageTitle: $projectData['title'],
            description: $projectData['summary'] !== '' ? $projectData['summary'] : $shell->tagline,
            ogImagePath: $projectData['heroImage'],
            ogImageAlt: $projectData['title'],
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
                $jsonLdBuilder->breadcrumbList([
                    ['name' => (string) __('ui.breadcrumb_home', locale: $locale), 'url' => $homeUrl],
                    ['name' => (string) __('ui.portfolio_heading', locale: $locale), 'url' => $origin.$portfolioPath],
                    ['name' => $projectData['title'], 'url' => $origin.$projectData['publicUrl']],
                ]),
            ],
        );

        return view('portfolio.show', [
            'shell' => $shell,
            'locale' => $locale,
            'project' => $projectData,
            'relatedProjects' => $detail['relatedProjects'],
            'basePortfolioUrl' => $portfolioPath,
            'contactUrl' => ($locale === 'en' ? '/en' : '').'/contact'.($projectData['serviceSlug'] !== null ? '?service='.$projectData['serviceSlug'] : ''),
            'seo' => $seo,
        ]);
    }
}
