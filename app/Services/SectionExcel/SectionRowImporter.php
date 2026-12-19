<?php

declare(strict_types=1);

namespace App\Services\SectionExcel;

use App\Enums\NavigationLocation;
use App\Models\Faq;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Service;
use App\Models\Testimonial;
use App\Services\SafeUrlValidator;
use Illuminate\Support\Str;

/**
 * Validates and persists individual Excel/CSV row payloads for each CMS section.
 */
final class SectionRowImporter
{
    public function __construct(
        private readonly SafeUrlValidator $urlValidator,
    ) {}

    /**
     * @param  array<int, mixed>  $row
     * @param  list<string>  $errors
     */
    public function importServiceRow(array $row, int $rowNumber, array &$errors): string
    {
        $slug = strtolower(trim((string) ($row[0] ?? '')));

        if ($slug === '' || preg_match('/^[a-z0-9-]+$/', $slug) !== 1) {
            $errors[] = "Row {$rowNumber}: Invalid or empty service slug.";

            return 'skipped';
        }

        $service = Service::query()->where('slug', $slug)->first();
        $isNew = $service === null;

        if ($isNew && trim((string) ($row[1] ?? '')) === '') {
            $errors[] = "Row {$rowNumber}: Missing Arabic title.";

            return 'skipped';
        }

        $service ??= new Service(['slug' => $slug, 'icon' => 'build']);

        $this->setBi($service, 'title', $row[1] ?? null, $row[2] ?? null);
        $this->setBi($service, 'short_description', $row[3] ?? null, $row[4] ?? null);
        $this->setBi($service, 'full_description', $row[5] ?? null, $row[6] ?? null);
        $this->setBi($service, 'cta_label', $row[7] ?? null, $row[8] ?? null);
        $this->setBi($service, 'seo_title', $row[9] ?? null, $row[10] ?? null);
        $this->setBi($service, 'seo_description', $row[11] ?? null, $row[12] ?? null);

        if (array_key_exists(13, $row)) {
            $service->sort_order = $this->toInt($row[13], $service->sort_order ?? 0);
        }
        if (array_key_exists(14, $row)) {
            $service->is_published = $this->toBool($row[14], $service->is_published ?? true);
        }
        $service->save();

        return $isNew ? 'created' : 'updated';
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  list<string>  $errors
     */
    public function importProjectRow(array $row, int $rowNumber, array &$errors): string
    {
        $slug = strtolower(trim((string) ($row[0] ?? '')));

        if ($slug === '' || preg_match('/^[a-z0-9-]+$/', $slug) !== 1) {
            $errors[] = "Row {$rowNumber}: Invalid or empty project slug.";

            return 'skipped';
        }

        $project = Project::query()->where('slug', $slug)->first();
        $isNew = $project === null;

        if ($isNew && trim((string) ($row[3] ?? '')) === '') {
            $errors[] = "Row {$rowNumber}: Missing Arabic project title.";

            return 'skipped';
        }

        $project ??= new Project(['slug' => $slug]);

        if (array_key_exists(1, $row)) {
            $categorySlug = strtolower(trim((string) ($row[1] ?? '')));
            $categoryId = $categorySlug !== '' ? ProjectCategory::query()->where('slug', $categorySlug)->value('id') : null;
            if (is_int($categoryId)) {
                $project->project_category_id = $categoryId;
            }
        }
        if (array_key_exists(2, $row)) {
            $serviceSlug = strtolower(trim((string) ($row[2] ?? '')));
            $serviceId = $serviceSlug !== '' ? Service::query()->where('slug', $serviceSlug)->value('id') : null;
            if (is_int($serviceId)) {
                $project->service_id = $serviceId;
            }
        }

        $this->setBi($project, 'title', $row[3] ?? null, $row[4] ?? null);
        $this->setBi($project, 'summary', $row[5] ?? null, $row[6] ?? null);
        $this->setBi($project, 'challenge', $row[7] ?? null, $row[8] ?? null);
        $this->setBi($project, 'solution', $row[9] ?? null, $row[10] ?? null);
        $this->setBi($project, 'location', $row[11] ?? null, $row[12] ?? null);
        $this->setBi($project, 'seo_title', $row[14] ?? null, $row[15] ?? null);
        $this->setBi($project, 'seo_description', $row[16] ?? null, $row[17] ?? null);

        if (array_key_exists(13, $row)) {
            $year = trim((string) ($row[13] ?? ''));
            if ($year !== '' && is_numeric($year)) {
                $project->completed_year = (int) $year;
            }
        }
        if (array_key_exists(18, $row)) {
            $project->is_sample = $this->toBool($row[18], $project->is_sample ?? false);
        }
        if (array_key_exists(19, $row)) {
            $project->is_featured = $this->toBool($row[19], $project->is_featured ?? false);
        }
        if (array_key_exists(20, $row)) {
            $project->sort_order = $this->toInt($row[20], $project->sort_order ?? 0);
        }
        if (array_key_exists(21, $row)) {
            $project->is_published = $this->toBool($row[21], $project->is_published ?? true);
        }
        $project->save();

        return $isNew ? 'created' : 'updated';
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  list<string>  $errors
     */
    public function importProjectCategoryRow(array $row, int $rowNumber, array &$errors): string
    {
        $slug = strtolower(trim((string) ($row[0] ?? '')));
        $nameAr = trim((string) ($row[1] ?? ''));

        if ($slug === '') {
            $slug = Str::slug(trim((string) ($row[2] ?? '')) ?: $nameAr) ?: 'cat-'.$rowNumber;
        }

        if (preg_match('/^[a-z0-9-]+$/', $slug) !== 1) {
            $errors[] = "Row {$rowNumber}: Invalid slug '{$slug}'.";

            return 'skipped';
        }

        $category = ProjectCategory::query()->where('slug', $slug)->first();
        $isNew = $category === null;

        if ($isNew && $nameAr === '') {
            $errors[] = "Row {$rowNumber}: Missing Arabic category name.";

            return 'skipped';
        }

        $category ??= new ProjectCategory(['slug' => $slug]);

        $this->setBi($category, 'name', $row[1] ?? null, $row[2] ?? null);
        if (array_key_exists(3, $row)) {
            $category->sort_order = $this->toInt($row[3], $category->sort_order ?? 0);
        }
        if (array_key_exists(4, $row)) {
            $category->is_active = $this->toBool($row[4], $category->is_active ?? true);
        }
        $category->save();

        return $isNew ? 'created' : 'updated';
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  list<string>  $errors
     */
    public function importPageRow(array $row, int $rowNumber, array &$errors): string
    {
        $slug = strtolower(trim((string) ($row[0] ?? '')));

        if ($slug === '' || preg_match('/^[a-z0-9-]+$/', $slug) !== 1) {
            $errors[] = "Row {$rowNumber}: Invalid or empty page slug.";

            return 'skipped';
        }

        $page = Page::query()->where('slug', $slug)->first();

        if ($page === null) {
            $errors[] = "Row {$rowNumber}: Page '{$slug}' does not exist.";

            return 'skipped';
        }

        $this->setBi($page, 'title', $row[1] ?? null, $row[2] ?? null);
        $this->setBi($page, 'seo_title', $row[3] ?? null, $row[4] ?? null);
        $this->setBi($page, 'seo_description', $row[5] ?? null, $row[6] ?? null);

        if (array_key_exists(7, $row) && ! $page->is_homepage) {
            $page->is_published = $this->toBool($row[7], $page->is_published);
        }

        $page->save();

        return 'updated';
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  list<string>  $errors
     */
    public function importFaqRow(array $row, int $rowNumber, array &$errors): string
    {
        $idRaw = trim((string) ($row[0] ?? ''));
        $faq = ($idRaw !== '' && is_numeric($idRaw)) ? Faq::query()->find((int) $idRaw) : null;
        $isNew = $faq === null;

        if ($isNew && (trim((string) ($row[2] ?? '')) === '' || trim((string) ($row[4] ?? '')) === '')) {
            $errors[] = "Row {$rowNumber}: Missing Arabic question or answer.";

            return 'skipped';
        }

        $faq ??= new Faq;

        if (array_key_exists(1, $row)) {
            $serviceSlug = strtolower(trim((string) ($row[1] ?? '')));
            $serviceId = $serviceSlug !== '' ? Service::query()->where('slug', $serviceSlug)->value('id') : null;
            $faq->service_id = is_int($serviceId) ? $serviceId : null;
        }

        $this->setBi($faq, 'question', $row[2] ?? null, $row[3] ?? null);
        $this->setBi($faq, 'answer', $row[4] ?? null, $row[5] ?? null);
        if (array_key_exists(6, $row)) {
            $faq->sort_order = $this->toInt($row[6], $faq->sort_order ?? 0);
        }
        if (array_key_exists(7, $row)) {
            $faq->is_published = $this->toBool($row[7], $faq->is_published ?? true);
        }
        $faq->save();

        return $isNew ? 'created' : 'updated';
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  list<string>  $errors
     */
    public function importTestimonialRow(array $row, int $rowNumber, array &$errors): string
    {
        $idRaw = trim((string) ($row[0] ?? ''));
        $item = ($idRaw !== '' && is_numeric($idRaw)) ? Testimonial::query()->find((int) $idRaw) : null;
        $isNew = $item === null;

        if ($isNew && (trim((string) ($row[1] ?? '')) === '' || trim((string) ($row[5] ?? '')) === '')) {
            $errors[] = "Row {$rowNumber}: Missing Arabic author name or quote.";

            return 'skipped';
        }

        $item ??= new Testimonial;

        $this->setBi($item, 'author_name', $row[1] ?? null, $row[2] ?? null);
        $this->setBi($item, 'author_role', $row[3] ?? null, $row[4] ?? null);
        $this->setBi($item, 'quote', $row[5] ?? null, $row[6] ?? null);

        if (array_key_exists(7, $row)) {
            $rating = $this->toInt($row[7], $item->rating ?? 5);
            $item->rating = max(1, min(5, $rating));
        }
        if (array_key_exists(8, $row)) {
            $item->is_featured = $this->toBool($row[8], $item->is_featured ?? false);
        }
        if (array_key_exists(9, $row)) {
            $item->sort_order = $this->toInt($row[9], $item->sort_order ?? 0);
        }
        if (array_key_exists(10, $row)) {
            $item->is_published = $this->toBool($row[10], $item->is_published ?? true);
        }
        $item->save();

        return $isNew ? 'created' : 'updated';
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  list<string>  $errors
     */
    public function importNavigationItemRow(array $row, int $rowNumber, array &$errors): string
    {
        $idRaw = trim((string) ($row[0] ?? ''));
        $item = ($idRaw !== '' && is_numeric($idRaw)) ? NavigationItem::query()->find((int) $idRaw) : null;
        $isNew = $item === null;

        $locationRaw = array_key_exists(1, $row) ? strtolower(trim((string) ($row[1] ?? ''))) : null;
        $url = array_key_exists(4, $row) ? trim((string) ($row[4] ?? '')) : null;

        if ($locationRaw !== null && $locationRaw !== '') {
            $location = NavigationLocation::tryFrom($locationRaw);
            if ($location === null) {
                $errors[] = "Row {$rowNumber}: Invalid navigation location '{$locationRaw}'.";

                return 'skipped';
            }
        } elseif ($isNew) {
            $errors[] = "Row {$rowNumber}: Missing navigation location.";

            return 'skipped';
        }

        if ($url !== null && $url !== '' && ! $this->urlValidator->isSafeNavigationUrl($url)) {
            $errors[] = "Row {$rowNumber}: Unsafe URL '{$url}'.";

            return 'skipped';
        }

        if ($isNew && (trim((string) ($row[2] ?? '')) === '' || $url === null || $url === '')) {
            $errors[] = "Row {$rowNumber}: Missing Arabic label or URL.";

            return 'skipped';
        }

        $item ??= new NavigationItem;

        if ($locationRaw !== null && $locationRaw !== '') {
            $item->location = $locationRaw;
        }
        $this->setBi($item, 'label', $row[2] ?? null, $row[3] ?? null);
        if ($url !== null && $url !== '') {
            $item->url = $url;
        }
        if (array_key_exists(5, $row)) {
            $item->open_in_new_tab = $this->toBool($row[5], $item->open_in_new_tab ?? false);
        }
        if (array_key_exists(6, $row)) {
            $item->is_cta = $this->toBool($row[6], $item->is_cta ?? false);
        }
        if (array_key_exists(7, $row)) {
            $item->sort_order = $this->toInt($row[7], $item->sort_order ?? 0);
        }
        if (array_key_exists(8, $row)) {
            $item->is_visible = $this->toBool($row[8], $item->is_visible ?? true);
        }
        $item->save();

        return $isNew ? 'created' : 'updated';
    }

    public function setBi(object $model, string $attribute, mixed $ar, mixed $en): void
    {
        $arVal = trim((string) ($ar ?? ''));
        $enVal = trim((string) ($en ?? ''));

        if ($arVal !== '' && method_exists($model, 'setTranslation')) {
            $model->setTranslation($attribute, 'ar', $arVal);
        }

        if ($enVal !== '' && method_exists($model, 'setTranslation')) {
            $model->setTranslation($attribute, 'en', $enVal);
        }
    }

    /**
     * @param  array<int, mixed>  $row
     */
    public function isEmptyRow(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    public function toInt(mixed $value, int $default): int
    {
        $trimmed = trim((string) ($value ?? ''));

        return ($trimmed !== '' && is_numeric($trimmed)) ? (int) $trimmed : $default;
    }

    public function toBool(mixed $value, bool $default): bool
    {
        $trimmed = strtolower(trim((string) ($value ?? '')));

        if ($trimmed === '') {
            return $default;
        }

        return in_array($trimmed, ['1', 'true', 'yes', 'نعم'], true);
    }
}
