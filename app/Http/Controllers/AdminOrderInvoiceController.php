<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\SiteShellData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class AdminOrderInvoiceController extends Controller
{
    public function __invoke(Request $request, Order $order, SiteShellData $siteShellData): Response|View
    {
        abort_unless($request->user()?->can('view', $order) ?? false, 403);

        $order->load('items.serials');
        $locale = app()->getLocale() === 'en' ? 'en' : 'ar';
        $shell = $siteShellData->build($locale, $request->getPathInfo());

        return response()
            ->view('orders.invoice', [
                'order' => $order,
                'shell' => $shell,
                'locale' => $locale,
                'backUrl' => route('filament.admin.resources.orders.view', ['record' => $order]),
                'isAdminView' => true,
            ])
            ->header('Cache-Control', 'private, no-store');
    }
}
