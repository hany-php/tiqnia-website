<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectCategory;
use App\Services\SiteShellData;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class PortfolioController extends Controller
{
    public function index(Request $request, SiteShellData $siteShellData): View
    {
        $locale = $this->resolveLocale();
        $shell = $siteShellData->build($locale, $request->getPathInfo());

        $activeCategorySlug = '';
        $rawCategory = $request->query('category');

        if (is_string($rawCategory)) {
            $trimmed = strtolower(trim($rawCategory));

            if (preg_match('/^[a-z0-9-]+$/', $trimmed) === 1) {
                $activeCategorySlug = $trimmed;
            }
        }

        $categories = ProjectCategory::query()
            ->active()
            ->ordered()
            ->whereHas('projects', static fn (Builder $query): Builder => $query->published())
            ->get();

        $projectsQuery = Project::query()
            ->published()
            ->with(['category', 'service', 'media'])
            ->ordered();

        if ($activeCategorySlug !== '') {
            $projectsQuery->whereHas(
                'category',
                static fn (Builder $query): Builder => $query
                    ->where('slug', $activeCategorySlug)
                    ->where('is_active', true),
            );
        }

        $projects = $projectsQuery->get();

        return view('portfolio.index', [
            'shell' => $shell,
            'locale' => $locale,
            'categories' => $categories,
            'projects' => $projects,
            'activeCategorySlug' => $activeCategorySlug,
            'basePortfolioUrl' => $locale === 'en' ? '/en/portfolio' : '/portfolio',
        ]);
    }

    public function show(Request $request, SiteShellData $siteShellData, string $slug): View
    {
        $locale = $this->resolveLocale();
        $shell = $siteShellData->build($locale, $request->getPathInfo());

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

        return view('portfolio.show', [
            'shell' => $shell,
            'locale' => $locale,
            'project' => $project,
            'relatedProjects' => $relatedProjects,
            'basePortfolioUrl' => $locale === 'en' ? '/en/portfolio' : '/portfolio',
            'contactUrl' => ($locale === 'en' ? '/en' : '').'/contact'.($project->service !== null ? '?service='.$project->service->slug : ''),
        ]);
    }
}
