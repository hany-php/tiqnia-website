<?php

declare(strict_types=1);

use App\Enums\BlockBackground;
use App\Enums\PageBlockType;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\ProductCategory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->fixEnglishPrivacyPage();
        $this->fixLowercaseShopNavigationLabels();
        $this->fixEnglishProductCategoryNames();
    }

    private function fixEnglishPrivacyPage(): void
    {
        if (! Schema::hasTable('pages')) {
            return;
        }

        $page = Page::query()->where('slug', 'privacy')->first();

        if (! $page instanceof Page) {
            return;
        }

        $enTitle = trim((string) $page->getTranslation('title', 'en', false));
        $enSections = $page->getTranslation('sections', 'en', false);

        $titleNeedsFix = $enTitle === '' || preg_match('/\p{Arabic}/u', $enTitle) === 1;
        $sectionsNeedFix = ! is_array($enSections) || $enSections === [];

        if (! $sectionsNeedFix) {
            $firstHeading = (string) ($enSections[0]['data']['heading'] ?? '');
            if ($firstHeading === '' || preg_match('/\p{Arabic}/u', $firstHeading) === 1) {
                $sectionsNeedFix = true;
            }
        }

        if (! $titleNeedsFix && ! $sectionsNeedFix) {
            return;
        }

        if ($titleNeedsFix) {
            $page->setTranslation('title', 'en', 'Privacy Policy');
            $page->setTranslation('seo_title', 'en', 'Privacy Policy & Data Protection | Tiqnia');
            $page->setTranslation(
                'seo_description',
                'en',
                'Tiqnia privacy policy explaining contact data collection, 24-month retention, and user rights under Egyptian Data Protection Law No. 151 of 2020.',
            );
        }

        if ($sectionsNeedFix) {
            $page->setTranslation('sections', 'en', $this->englishPrivacySections());
        }

        $page->save();
    }

    private function fixLowercaseShopNavigationLabels(): void
    {
        if (! Schema::hasTable('navigation_items')) {
            return;
        }

        NavigationItem::query()
            ->where('url', '/shop')
            ->get()
            ->each(static function (NavigationItem $item): void {
                $enLabel = trim((string) $item->getTranslation('label', 'en', false));

                if ($enLabel === 'shop') {
                    $item->setTranslation('label', 'en', 'Shop');
                    $item->save();
                }
            });
    }

    private function fixEnglishProductCategoryNames(): void
    {
        if (! Schema::hasTable('product_categories')) {
            return;
        }

        DB::table('product_categories')
            ->select(['id', 'slug', 'name'])
            ->get()
            ->each(static function (object $row): void {
                $name = json_decode((string) $row->name, true);
                if (! is_array($name)) {
                    $name = [];
                }
                $rawEn = trim((string) ($name['en'] ?? ''));
                $slug = (string) $row->slug;
                $looksRawSlug = $rawEn === ''
                    || strtolower($rawEn) === strtolower($slug)
                    || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)+$/', $rawEn) === 1
                    || preg_match('/\p{Arabic}/u', $rawEn) === 1;

                if (! $looksRawSlug) {
                    return;
                }

                $resolved = ProductCategory::humanizeEnglishName($slug, $rawEn);

                if ($resolved !== '' && $resolved !== $rawEn) {
                    $name['en'] = $resolved;
                    DB::table('product_categories')
                        ->where('id', $row->id)
                        ->update(['name' => json_encode($name, JSON_UNESCAPED_UNICODE)]);
                }
            });
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function englishPrivacySections(): array
    {
        return [
            [
                'type' => PageBlockType::Hero->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Default->value,
                    'anchor_id' => 'privacy-top',
                    'layout' => 'centered',
                    'badge' => 'Egyptian Data Protection Law No. 151 of 2020',
                    'heading' => 'Privacy Policy & Data Protection',
                    'highlight_text' => '',
                    'subheading' => 'Tiqnia Technology Solutions (Tahta, Sohag, Egypt) respects visitor privacy and collects only the minimum contact information needed to respond to your inquiry or quote request.',
                    'primary_cta_label' => 'Contact Us About Your Data',
                    'primary_cta_url' => '/en/contact',
                    'secondary_cta_label' => '',
                    'secondary_cta_url' => '',
                    'image' => null,
                ],
            ],
            [
                'type' => PageBlockType::FeaturesGrid->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Muted->value,
                    'anchor_id' => 'privacy-principles',
                    'heading' => 'Key Data Protection Commitments',
                    'subheading' => 'Clear disclosure of what we collect, why we process it, and how long we retain it.',
                    'columns' => 2,
                    'items' => [
                        [
                            'icon' => 'shield',
                            'title' => 'Data We Collect',
                            'description' => 'Our contact form collects your name, phone number, optional email, requested service, message details, and consent timestamp. We never collect national IDs, payment data, or third-party ad tracking pixels.',
                        ],
                        [
                            'icon' => 'verified',
                            'title' => 'Purpose & Legal Basis',
                            'description' => 'Your details are processed strictly to reply to your inquiry, schedule site surveys, and prepare quotations based on your explicit consent under Egyptian Law No. 151 of 2020.',
                        ],
                        [
                            'icon' => 'schedule',
                            'title' => 'Storage & 24-Month Retention',
                            'description' => 'Inquiries are stored securely over HTTPS and automatically pruned after a maximum retention period of 24 months unless you request earlier deletion.',
                        ],
                        [
                            'icon' => 'support_agent',
                            'title' => 'Transit Providers & Your Rights',
                            'description' => 'Email notifications are routed via our configured SMTP mail provider, and optional Cloudflare Turnstile may protect forms against spam. You may request access, correction, or deletion of your data anytime.',
                        ],
                    ],
                ],
            ],
            [
                'type' => PageBlockType::AboutSplit->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Default->value,
                    'anchor_id' => 'privacy-details',
                    'eyebrow' => 'Security & Zero Third-Party Sharing',
                    'heading' => 'Your Contact Information Is Never Sold or Shared for Marketing',
                    'body' => "Tiqnia never sells, rents, or shares your contact details with third-party advertisers or data brokers. Access to submitted inquiries is restricted to authorized Tiqnia staff handling your technical request.\n\nForms are protected with honeypot checks, IP rate limiting (without exposing raw IP addresses in the admin inbox), and HTTPS transport security.",
                    'image_position' => 'end',
                    'image' => null,
                    'highlights' => [
                        ['text' => 'Zero third-party ad tracking pixels'],
                        ['text' => 'Automated pruning after 24 months'],
                        ['text' => 'Prompt access, correction, and deletion rights'],
                        ['text' => 'Explicit consent required before form submission'],
                    ],
                ],
            ],
            [
                'type' => PageBlockType::CtaBanner->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::BrandGradient->value,
                    'anchor_id' => 'privacy-cta',
                    'heading' => 'Need to Access, Update, or Delete Your Inquiry Data?',
                    'body' => 'Reach out via phone, WhatsApp, or our contact page and our team will handle your request promptly.',
                    'cta_label' => 'Go to Contact Page',
                    'cta_url' => '/en/contact',
                    'show_phone_button' => true,
                    'show_whatsapp_button' => true,
                ],
            ],
        ];
    }
};
