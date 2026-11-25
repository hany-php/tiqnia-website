<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\SiteShellData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

final class OfflineController extends Controller
{
    public function __construct(
        private readonly SiteShellData $siteShellData,
    ) {}

    public function __invoke(Request $request): View
    {
        $locale = app()->getLocale();
        $shell = $this->siteShellData->build($locale, '/'.$request->path());

        return view('offline', [
            'shell' => $shell,
            'title' => __('ui.pwa_offline_title').' | '.$shell->companyName,
            'description' => __('ui.pwa_offline_subtitle'),
        ]);
    }
}
