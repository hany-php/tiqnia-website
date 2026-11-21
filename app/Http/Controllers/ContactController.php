<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreInquiryRequest;
use App\Models\Faq;
use App\Models\Service;
use App\Services\InquirySubmissionService;
use App\Services\SiteShellData;
use App\Support\TiqniaConfig;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ContactController extends Controller
{
    public function show(Request $request, SiteShellData $siteShellData): View
    {
        $locale = $this->resolveLocale();
        $shell = $siteShellData->build($locale, $request->getPathInfo());

        $services = Service::query()
            ->published()
            ->ordered()
            ->get();

        $allowedSlugs = $services->pluck('slug')->all();
        $allowedSlugs[] = 'consultation';
        $allowedSlugs[] = 'other';

        $selectedService = 'consultation';
        $requestedService = $request->query('service');

        if (is_string($requestedService)) {
            $cleaned = strtolower(trim($requestedService));

            if (preg_match('/^[a-z0-9-]+$/', $cleaned) === 1 && in_array($cleaned, $allowedSlugs, true)) {
                $selectedService = $cleaned;
            }
        }

        $faqs = Faq::query()
            ->published()
            ->ordered()
            ->limit(8)
            ->get();

        return view('contact.show', [
            'shell' => $shell,
            'locale' => $locale,
            'services' => $services,
            'selectedService' => $selectedService,
            'faqs' => $faqs,
            'formAction' => $locale === 'en' ? '/en/contact' : '/contact',
            'turnstileSiteKey' => TiqniaConfig::turnstileSiteKey(),
        ]);
    }

    public function store(StoreInquiryRequest $request, InquirySubmissionService $submissionService): RedirectResponse
    {
        $locale = $this->resolveLocale();
        $validated = $request->validated();

        $submissionService->submit([
            'name' => trim((string) $validated['name']),
            'phone' => trim((string) $validated['phone']),
            'email' => isset($validated['email']) && is_string($validated['email']) && trim($validated['email']) !== ''
                ? trim($validated['email'])
                : null,
            'service_slug' => isset($validated['service_slug']) && is_string($validated['service_slug']) && trim($validated['service_slug']) !== ''
                ? trim($validated['service_slug'])
                : 'consultation',
            'message' => trim((string) $validated['message']),
            'locale' => $locale,
        ]);

        return redirect()
            ->back()
            ->with('contact_success', __('ui.contact_success_message'));
    }
}
