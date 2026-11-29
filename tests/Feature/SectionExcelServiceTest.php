<?php

declare(strict_types=1);

use App\Models\Faq;
use App\Models\Page;
use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use App\Services\SectionExcelService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

function makeSectionExcelFile(array $headers, array $rows, string $name = 'section.xlsx'): UploadedFile
{
    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray([$headers, ...$rows], null, 'A1', true);

    $tmp = tempnam(sys_get_temp_dir(), 'tiqnia_sec_').'.xlsx';
    (new Xlsx($spreadsheet))->save($tmp);

    return new UploadedFile(
        $tmp,
        $name,
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        null,
        true,
    );
}

it('exports and imports Services with bilingual translations and SEO fields', function (): void {
    $this->seed(DatabaseSeeder::class);
    $excel = app(SectionExcelService::class);

    $response = $excel->export(SectionExcelService::SECTION_SERVICES);
    expect($response->getStatusCode())->toBe(200);

    ob_start();
    $response->sendContent();
    $binary = (string) ob_get_clean();

    $tmp = sys_get_temp_dir().'/services-export-'.uniqid().'.xlsx';
    file_put_contents($tmp, $binary);
    $rows = IOFactory::load($tmp)->getActiveSheet()->toArray(null, true, false, false);

    expect($rows[0])->toBe(SectionExcelService::HEADERS[SectionExcelService::SECTION_SERVICES])
        ->and(count($rows))->toBeGreaterThan(1);

    $importFile = makeSectionExcelFile(SectionExcelService::HEADERS[SectionExcelService::SECTION_SERVICES], [[
        'cameras',
        'كاميرات المراقبة الذكية',
        'Smart CCTV Systems',
        'مختصر عربي محدث',
        'Updated English summary',
        'وصف كامل عربي',
        'Full English description',
        'اطلب معاينة',
        'Request Survey',
        'كاميرات مراقبة في طهطا | تقنية',
        'CCTV Cameras in Sohag | Tiqnia',
        'تركيب كاميرات مراقبة أصلية في طهطا وسوهاج.',
        'Genuine CCTV camera installation in Tahta and Sohag.',
        10,
        1,
    ]]);

    $result = $excel->import(SectionExcelService::SECTION_SERVICES, $importFile);
    expect($result['updated'])->toBe(1)
        ->and($result['errors'])->toBe([]);

    $service = Service::query()->where('slug', 'cameras')->firstOrFail();
    expect($service->getTranslation('title', 'en', false))->toBe('Smart CCTV Systems')
        ->and($service->getTranslation('seo_title', 'en', false))->toBe('CCTV Cameras in Sohag | Tiqnia');
});

it('updates Page titles and bilingual SEO via Excel without modifying page builder sections', function (): void {
    $this->seed(DatabaseSeeder::class);
    $excel = app(SectionExcelService::class);

    $aboutBefore = Page::query()->where('slug', 'about')->firstOrFail();
    $sectionsBefore = $aboutBefore->getTranslation('sections', 'ar', false);

    $importFile = makeSectionExcelFile(SectionExcelService::HEADERS[SectionExcelService::SECTION_PAGES], [[
        'about',
        'عن شركة تقنية',
        'About Tiqnia Solutions',
        'عن تقنية للحلول التقنية | سوهاج',
        'About Tiqnia Technology Solutions | Egypt',
        'تعرف على فريق تقنية بطهطا وسوهاج.',
        'Learn about Tiqnia Technology Solutions in Tahta and Sohag.',
        1,
    ]]);

    $result = $excel->import(SectionExcelService::SECTION_PAGES, $importFile);
    expect($result['updated'])->toBe(1)
        ->and($result['errors'])->toBe([]);

    $aboutAfter = Page::query()->where('slug', 'about')->firstOrFail();
    expect($aboutAfter->getTranslation('title', 'en', false))->toBe('About Tiqnia Solutions')
        ->and($aboutAfter->getTranslation('seo_title', 'en', false))->toBe('About Tiqnia Technology Solutions | Egypt')
        ->and($aboutAfter->getTranslation('sections', 'ar', false))->toBe($sectionsBefore);
});

it('imports Projects with bilingual SEO, FAQs, and Testimonials independently and rejects mismatched section headers', function (): void {
    $this->seed(DatabaseSeeder::class);
    $excel = app(SectionExcelService::class);

    // Reject uploading Pages sheet into Services section
    $wrongFile = makeSectionExcelFile(SectionExcelService::HEADERS[SectionExcelService::SECTION_PAGES], [[
        'about', 'عن', 'About', '', '', '', '', 1,
    ]]);
    expect(fn () => $excel->import(SectionExcelService::SECTION_SERVICES, $wrongFile))
        ->toThrow(InvalidArgumentException::class);

    // Import bilingual Project SEO
    $project = Project::query()->firstOrFail();
    $projectFile = makeSectionExcelFile(SectionExcelService::HEADERS[SectionExcelService::SECTION_PROJECTS], [[
        $project->slug,
        $project->category?->slug ?? '',
        $project->service?->slug ?? '',
        'مشروع كاميرات طهطا',
        'Tahta CCTV Deployment',
        'ملخص عربي',
        'English summary',
        'التحدي',
        'Challenge',
        'الحل',
        'Solution',
        'طهطا، سوهاج',
        'Tahta, Sohag',
        2026,
        'مشروع كاميرات مراقبة بطهطا | تقنية',
        'Tahta CCTV Project | Tiqnia',
        'تفاصيل تركيب كاميرات مراقبة في طهطا.',
        'Full CCTV installation case study in Tahta, Sohag.',
        0,
        1,
        5,
        1,
    ]]);

    $projResult = $excel->import(SectionExcelService::SECTION_PROJECTS, $projectFile);
    expect($projResult['updated'])->toBe(1);

    $project->refresh();
    expect($project->getTranslation('seo_title', 'en', false))->toBe('Tahta CCTV Project | Tiqnia')
        ->and($project->is_sample)->toBeFalse();

    $this->get('/en/portfolio/'.$project->slug)
        ->assertOk()
        ->assertSee('<title>Tahta CCTV Project | Tiqnia</title>', false);

    // Import new FAQ & Testimonial
    $faqFile = makeSectionExcelFile(SectionExcelService::HEADERS[SectionExcelService::SECTION_FAQS], [[
        '', 'cameras', 'هل يوجد ضمان؟', 'Is there a warranty?', 'نعم ضمان سنة.', 'Yes, 1-year warranty.', 99, 1,
    ]]);
    expect($excel->import(SectionExcelService::SECTION_FAQS, $faqFile)['created'])->toBe(1);
    expect(Faq::query()->where('sort_order', 99)->exists())->toBeTrue();

    $testimonialFile = makeSectionExcelFile(SectionExcelService::HEADERS[SectionExcelService::SECTION_TESTIMONIALS], [[
        '', 'عميل طهطا', 'Tahta Client', 'مدير فرع', 'Branch Manager', 'خدمة ممتازة', 'Excellent service', 5, 1, 10, 1,
    ]]);
    expect($excel->import(SectionExcelService::SECTION_TESTIMONIALS, $testimonialFile)['created'])->toBe(1);
    expect(Testimonial::query()->where('sort_order', 10)->exists())->toBeTrue();
});

it('supports selective pre-export ID filtering and 2-step selective import review/confirm', function (): void {
    $this->seed(DatabaseSeeder::class);
    $excel = app(SectionExcelService::class);

    $firstService = Service::query()->ordered()->firstOrFail();

    // Selective export returns ONLY the chosen item
    $response = $excel->export(SectionExcelService::SECTION_SERVICES, [$firstService->id]);
    ob_start();
    $response->sendContent();
    $binary = (string) ob_get_clean();

    $tmp = sys_get_temp_dir().'/services-selective-'.uniqid().'.xlsx';
    file_put_contents($tmp, $binary);
    $rows = IOFactory::load($tmp)->getActiveSheet()->toArray(null, true, false, false);
    expect(count($rows))->toBe(2)
        ->and($rows[1][0])->toBe($firstService->slug);

    // 2-step selective import: upload 2 new FAQs, confirm ONLY row 2 (skip row 3)
    $faqFile = makeSectionExcelFile(SectionExcelService::HEADERS[SectionExcelService::SECTION_FAQS], [
        ['', 'cameras', 'سؤال محدد للتطبيق؟', 'Selected FAQ?', 'إجابة 1', 'Answer 1', 101, 1],
        ['', 'cameras', 'سؤال غير محدد للتخطي؟', 'Skipped FAQ?', 'إجابة 2', 'Answer 2', 102, 1],
    ]);

    $review = $excel->review(SectionExcelService::SECTION_FAQS, $faqFile);
    expect($review['newCount'])->toBe(2)
        ->and($review['errorCount'])->toBe(0);

    $result = $excel->confirm(SectionExcelService::SECTION_FAQS, $review['token'], [2]);
    expect($result['created'])->toBe(1)
        ->and($result['skipped'])->toBe(1)
        ->and(Faq::query()->where('sort_order', 101)->exists())->toBeTrue()
        ->and(Faq::query()->where('sort_order', 102)->exists())->toBeFalse();
});

it('builds tabular export preview for products and detects unchanged vs modified field diffs on review', function (): void {
    $this->seed(DatabaseSeeder::class);
    $excel = app(SectionExcelService::class);

    $preview = $excel->exportPreview(SectionExcelService::SECTION_SERVICES);
    expect($preview['columns'])->toBe(SectionExcelService::HEADERS[SectionExcelService::SECTION_SERVICES])
        ->and(count($preview['rows']))->toBeGreaterThan(0);

    // Export Services and immediately review the unmodified file -> all rows must be classified as unchanged
    $exportRes = $excel->export(SectionExcelService::SECTION_SERVICES);
    ob_start();
    $exportRes->sendContent();
    $binary = (string) ob_get_clean();

    $tmp = sys_get_temp_dir().'/services-roundtrip-'.uniqid().'.xlsx';
    file_put_contents($tmp, $binary);
    $uploaded = new UploadedFile($tmp, 'services.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

    $review = $excel->review(SectionExcelService::SECTION_SERVICES, $uploaded);
    expect($review['unchangedCount'])->toBe($review['totalRows'])
        ->and($review['modifiedCount'])->toBe(0)
        ->and($review['errorCount'])->toBe(0);
});

it('supports column-selective export and partial-column re-import without touching omitted columns', function (): void {
    $this->seed(DatabaseSeeder::class);
    $excel = app(SectionExcelService::class);

    $about = Page::query()->where('slug', 'about')->firstOrFail();
    $originalArTitle = $about->getTranslation('title', 'ar', false);

    // Export ONLY column 0 (Slug, automatic) + column 2 (English Title) + column 4 (English SEO Title)
    $response = $excel->export(SectionExcelService::SECTION_PAGES, [$about->id], [2, 4]);
    ob_start();
    $response->sendContent();
    $binary = (string) ob_get_clean();

    $tmp = sys_get_temp_dir().'/pages-cols-'.uniqid().'.xlsx';
    file_put_contents($tmp, $binary);
    $rows = IOFactory::load($tmp)->getActiveSheet()->toArray(null, true, false, false);

    expect($rows[0])->toBe(['Slug', 'العنوان بالإنجليزية', 'عنوان SEO بالإنجليزية'])
        ->and(count($rows))->toBe(2);

    // Modify ONLY English SEO Title in this partial 3-column sheet and re-import
    $partialImport = makeSectionExcelFile($rows[0], [[
        'about',
        'About Tiqnia Updated',
        'About Tiqnia SEO Partial Update',
    ]]);

    $review = $excel->review(SectionExcelService::SECTION_PAGES, $partialImport);
    expect($review['modifiedCount'])->toBe(1)
        ->and($review['columns'])->toBe(['Slug', 'العنوان بالإنجليزية', 'عنوان SEO بالإنجليزية']);

    $excel->confirm(SectionExcelService::SECTION_PAGES, $review['token']);

    $about->refresh();
    expect($about->getTranslation('title', 'ar', false))->toBe($originalArTitle)
        ->and($about->getTranslation('title', 'en', false))->toBe('About Tiqnia Updated')
        ->and($about->getTranslation('seo_title', 'en', false))->toBe('About Tiqnia SEO Partial Update');
});
