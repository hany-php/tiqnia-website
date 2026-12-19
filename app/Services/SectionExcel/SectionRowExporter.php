<?php

declare(strict_types=1);

namespace App\Services\SectionExcel;

use App\Models\Faq;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Service;
use App\Models\Testimonial;

/**
 * Serializes CMS domain models into ordered Excel/CSV export row entries.
 */
final class SectionRowExporter
{
    /** @return list<mixed> */
    public function serviceCells(Service $service): array
    {
        return [
            $service->slug,
            (string) $service->getTranslation('title', 'ar', false),
            (string) $service->getTranslation('title', 'en', false),
            (string) $service->getTranslation('short_description', 'ar', false),
            (string) $service->getTranslation('short_description', 'en', false),
            (string) $service->getTranslation('full_description', 'ar', false),
            (string) $service->getTranslation('full_description', 'en', false),
            (string) $service->getTranslation('cta_label', 'ar', false),
            (string) $service->getTranslation('cta_label', 'en', false),
            (string) $service->getTranslation('seo_title', 'ar', false),
            (string) $service->getTranslation('seo_title', 'en', false),
            (string) $service->getTranslation('seo_description', 'ar', false),
            (string) $service->getTranslation('seo_description', 'en', false),
            $service->sort_order,
            $service->is_published ? 1 : 0,
        ];
    }

    /** @return list<mixed> */
    public function projectCells(Project $project): array
    {
        return [
            $project->slug,
            $project->category !== null ? $project->category->slug : '',
            $project->service !== null ? $project->service->slug : '',
            (string) $project->getTranslation('title', 'ar', false),
            (string) $project->getTranslation('title', 'en', false),
            (string) $project->getTranslation('summary', 'ar', false),
            (string) $project->getTranslation('summary', 'en', false),
            (string) $project->getTranslation('challenge', 'ar', false),
            (string) $project->getTranslation('challenge', 'en', false),
            (string) $project->getTranslation('solution', 'ar', false),
            (string) $project->getTranslation('solution', 'en', false),
            (string) $project->getTranslation('location', 'ar', false),
            (string) $project->getTranslation('location', 'en', false),
            $project->completed_year ?? '',
            (string) $project->getTranslation('seo_title', 'ar', false),
            (string) $project->getTranslation('seo_title', 'en', false),
            (string) $project->getTranslation('seo_description', 'ar', false),
            (string) $project->getTranslation('seo_description', 'en', false),
            $project->is_sample ? 1 : 0,
            $project->is_featured ? 1 : 0,
            $project->sort_order,
            $project->is_published ? 1 : 0,
        ];
    }

    /** @return list<mixed> */
    public function projectCategoryCells(ProjectCategory $category): array
    {
        return [
            $category->slug,
            (string) $category->getTranslation('name', 'ar', false),
            (string) $category->getTranslation('name', 'en', false),
            $category->sort_order,
            $category->is_active ? 1 : 0,
        ];
    }

    /** @return list<mixed> */
    public function pageCells(Page $page): array
    {
        return [
            $page->slug,
            (string) $page->getTranslation('title', 'ar', false),
            (string) $page->getTranslation('title', 'en', false),
            (string) $page->getTranslation('seo_title', 'ar', false),
            (string) $page->getTranslation('seo_title', 'en', false),
            (string) $page->getTranslation('seo_description', 'ar', false),
            (string) $page->getTranslation('seo_description', 'en', false),
            $page->is_published ? 1 : 0,
        ];
    }

    /** @return list<mixed> */
    public function faqCells(Faq $faq): array
    {
        return [
            $faq->id,
            $faq->service !== null ? $faq->service->slug : '',
            (string) $faq->getTranslation('question', 'ar', false),
            (string) $faq->getTranslation('question', 'en', false),
            (string) $faq->getTranslation('answer', 'ar', false),
            (string) $faq->getTranslation('answer', 'en', false),
            $faq->sort_order,
            $faq->is_published ? 1 : 0,
        ];
    }

    /** @return list<mixed> */
    public function testimonialCells(Testimonial $item): array
    {
        return [
            $item->id,
            (string) $item->getTranslation('author_name', 'ar', false),
            (string) $item->getTranslation('author_name', 'en', false),
            (string) $item->getTranslation('author_role', 'ar', false),
            (string) $item->getTranslation('author_role', 'en', false),
            (string) $item->getTranslation('quote', 'ar', false),
            (string) $item->getTranslation('quote', 'en', false),
            $item->rating,
            $item->is_featured ? 1 : 0,
            $item->sort_order,
            $item->is_published ? 1 : 0,
        ];
    }

    /** @return list<mixed> */
    public function navigationItemCells(NavigationItem $item): array
    {
        return [
            $item->id,
            $item->location,
            (string) $item->getTranslation('label', 'ar', false),
            (string) $item->getTranslation('label', 'en', false),
            $item->url,
            $item->open_in_new_tab ? 1 : 0,
            $item->is_cta ? 1 : 0,
            $item->sort_order,
            $item->is_visible ? 1 : 0,
        ];
    }

    /**
     * @param  list<int>|null  $selectedIds
     * @return list<array{id: int, cells: list<mixed>}>
     */
    public function exportServicesEntries(?array $selectedIds): array
    {
        return Service::query()
            ->when($selectedIds !== null, static fn ($q) => $q->whereIn('id', $selectedIds))
            ->ordered()
            ->get()
            ->map(fn (Service $service): array => ['id' => $service->id, 'cells' => $this->serviceCells($service)])
            ->values()
            ->all();
    }

    /**
     * @param  list<int>|null  $selectedIds
     * @return list<array{id: int, cells: list<mixed>}>
     */
    public function exportProjectsEntries(?array $selectedIds): array
    {
        return Project::query()
            ->when($selectedIds !== null, static fn ($q) => $q->whereIn('id', $selectedIds))
            ->with(['category:id,slug', 'service:id,slug'])
            ->ordered()
            ->get()
            ->map(fn (Project $project): array => ['id' => $project->id, 'cells' => $this->projectCells($project)])
            ->values()
            ->all();
    }

    /**
     * @param  list<int>|null  $selectedIds
     * @return list<array{id: int, cells: list<mixed>}>
     */
    public function exportProjectCategoriesEntries(?array $selectedIds): array
    {
        return ProjectCategory::query()
            ->when($selectedIds !== null, static fn ($q) => $q->whereIn('id', $selectedIds))
            ->ordered()
            ->get()
            ->map(fn (ProjectCategory $category): array => ['id' => $category->id, 'cells' => $this->projectCategoryCells($category)])
            ->values()
            ->all();
    }

    /**
     * @param  list<int>|null  $selectedIds
     * @return list<array{id: int, cells: list<mixed>}>
     */
    public function exportPagesEntries(?array $selectedIds): array
    {
        return Page::query()
            ->when($selectedIds !== null, static fn ($q) => $q->whereIn('id', $selectedIds))
            ->orderBy('id')
            ->get()
            ->map(fn (Page $page): array => ['id' => $page->id, 'cells' => $this->pageCells($page)])
            ->values()
            ->all();
    }

    /**
     * @param  list<int>|null  $selectedIds
     * @return list<array{id: int, cells: list<mixed>}>
     */
    public function exportFaqsEntries(?array $selectedIds): array
    {
        return Faq::query()
            ->when($selectedIds !== null, static fn ($q) => $q->whereIn('id', $selectedIds))
            ->with('service:id,slug')
            ->ordered()
            ->get()
            ->map(fn (Faq $faq): array => ['id' => $faq->id, 'cells' => $this->faqCells($faq)])
            ->values()
            ->all();
    }

    /**
     * @param  list<int>|null  $selectedIds
     * @return list<array{id: int, cells: list<mixed>}>
     */
    public function exportTestimonialsEntries(?array $selectedIds): array
    {
        return Testimonial::query()
            ->when($selectedIds !== null, static fn ($q) => $q->whereIn('id', $selectedIds))
            ->ordered()
            ->get()
            ->map(fn (Testimonial $item): array => ['id' => $item->id, 'cells' => $this->testimonialCells($item)])
            ->values()
            ->all();
    }

    /**
     * @param  list<int>|null  $selectedIds
     * @return list<array{id: int, cells: list<mixed>}>
     */
    public function exportNavigationItemsEntries(?array $selectedIds): array
    {
        return NavigationItem::query()
            ->when($selectedIds !== null, static fn ($q) => $q->whereIn('id', $selectedIds))
            ->ordered()
            ->get()
            ->map(fn (NavigationItem $item): array => ['id' => $item->id, 'cells' => $this->navigationItemCells($item)])
            ->values()
            ->all();
    }
}
