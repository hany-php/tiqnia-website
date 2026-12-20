<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Http\Requests\StoreProductReviewRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

final class ProductReviewController extends Controller
{
    public function store(StoreProductReviewRequest $request, string $slug): RedirectResponse
    {
        $product = Product::query()->published()->where('slug', $slug)->firstOrFail();
        $validated = $request->validated();

        $authCustomer = Auth::guard('customer')->user();
        $customer = $authCustomer instanceof Customer && $authCustomer->is_active ? $authCustomer : null;

        // Verified buyer status is strictly computed server-side from delivered orders.
        $isVerifiedBuyer = false;
        if ($customer !== null) {
            $isVerifiedBuyer = Order::query()
                ->where('customer_id', $customer->id)
                ->where('status', OrderStatus::Delivered->value)
                ->whereHas('items', static fn ($query) => $query->where('product_id', $product->id))
                ->exists();
        }

        $appKey = (string) config('app.key', '');
        $ip = (string) ($request->ip() ?? '');
        $ipHash = $ip !== '' ? hash_hmac('sha256', $ip, $appKey !== '' ? $appKey : 'tiqnia-reviews') : null;

        $title = isset($validated['title']) ? trim((string) $validated['title']) : '';

        ProductReview::query()->create([
            'product_id' => $product->id,
            'customer_id' => $customer?->id,
            'author_name' => trim((string) $validated['author_name']),
            'rating' => (int) $validated['rating'],
            'title' => $title !== '' ? $title : null,
            'body' => trim((string) $validated['body']),
            'is_verified_buyer' => $isVerifiedBuyer,
            'is_approved' => false,
            'ip_hash' => $ipHash,
        ]);

        return redirect()
            ->to($product->publicUrl($this->resolveLocale()).'#product-reviews')
            ->with('review_submitted', __('ui.review_submitted_notice'));
    }
}
