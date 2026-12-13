<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\BlockBackground;
use App\Enums\PageBlockType;
use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    public function run(): void
    {
        Page::query()->updateOrCreate(
            ['slug' => 'home'],
            [
                'title' => [
                    'ar' => 'الرئيسية',
                    'en' => 'Home',
                ],
                'seo_title' => [
                    'ar' => 'تقنية — شريكك الموثوق في الحلول التقنية المتكاملة بطهطا وسوهاج',
                    'en' => 'Tiqnia — Integrated Technology Solutions in Tahta & Sohag',
                ],
                'seo_description' => [
                    'ar' => 'توريد وصيانة أجهزة الكمبيوتر، تركيب كاميرات المراقبة، أنظمة إنذار الحريق، تطوير البرمجيات والمواقع، والتسويق الرقمي في طهطا وسوهاج.',
                    'en' => 'IT hardware sales & maintenance, CCTV surveillance, fire alarm systems, custom software & web development, and digital marketing in Tahta, Sohag.',
                ],
                'is_system' => true,
                'is_homepage' => ! Page::query()->where('is_homepage', true)->where('slug', '!=', 'home')->exists(),
                'is_published' => true,
                'published_at' => now(),
                'sections' => [
                    'ar' => $this->homeSectionsAr(),
                    'en' => $this->homeSectionsEn(),
                ],
            ],
        );

        Page::query()->updateOrCreate(
            ['slug' => 'about'],
            [
                'title' => [
                    'ar' => 'من نحن',
                    'en' => 'About Us',
                ],
                'seo_title' => [
                    'ar' => 'من نحن — شركة تقنية للحلول التقنية المتكاملة',
                    'en' => 'About Tiqnia — Integrated Technology Solutions',
                ],
                'seo_description' => [
                    'ar' => 'تعرّف على شركة تقنية بطهطا وسوهاج وفريقنا المتخصص في الأنظمة الأمنية وتجهيزات الأعمال والبرمجيات.',
                    'en' => 'Learn about Tiqnia in Tahta, Sohag and our engineering team specializing in security systems, IT infrastructure, and custom software.',
                ],
                'is_system' => true,
                'is_published' => true,
                'published_at' => now(),
                'sections' => [
                    'ar' => $this->aboutSectionsAr(),
                    'en' => $this->aboutSectionsEn(),
                ],
            ],
        );

        Page::query()->updateOrCreate(
            ['slug' => 'privacy'],
            [
                'title' => [
                    'ar' => 'سياسة الخصوصية',
                    'en' => 'Privacy Policy',
                ],
                'seo_title' => [
                    'ar' => 'سياسة الخصوصية وحماية البيانات | تقنية',
                    'en' => 'Privacy Policy & Data Protection | Tiqnia',
                ],
                'seo_description' => [
                    'ar' => 'سياسة الخصوصية لشركة تقنية بطهطا وسوهاج وفق قانون حماية البيانات الشخصية المصري رقم 151 لسنة 2020 لطلبات التواصل وطلبات المتجر.',
                    'en' => 'Tiqnia privacy policy explaining contact inquiry and store order data collection, retention periods, and user rights under Egyptian Data Protection Law No. 151 of 2020.',
                ],
                'is_system' => true,
                'is_published' => true,
                'published_at' => now(),
                'sections' => [
                    'ar' => $this->privacySectionsAr(),
                    'en' => $this->privacySectionsEn(),
                ],
            ],
        );

        Page::query()->updateOrCreate(
            ['slug' => 'return-policy'],
            self::returnPolicyPageAttributes(),
        );
    }

    /**
     * Shared default attributes for the bilingual Return, Exchange & Warranty
     * Policy CMS page (used by PageSeeder and the safe production migration).
     *
     * @return array<string, mixed>
     */
    public static function returnPolicyPageAttributes(): array
    {
        return [
            'title' => [
                'ar' => 'سياسة الاسترجاع والاستبدال والضمان',
                'en' => 'Return, Exchange & Warranty Policy',
            ],
            'seo_title' => [
                'ar' => 'سياسة الاسترجاع والاستبدال والضمان | متجر تقنية',
                'en' => 'Return, Exchange & Warranty Policy | Tiqnia Store',
            ],
            'seo_description' => [
                'ar' => 'شروط الاسترجاع والاستبدال خلال 14 يوماً والضمان المعتمد على الأجهزة وكاميرات المراقبة من متجر تقنية بطهطا وسوهاج وفق قانون حماية المستهلك المصري 181 لسنة 2018.',
                'en' => '14-day return and exchange terms, 30-day defect replacement, and official hardware warranty for Tiqnia Store (Tahta, Sohag) under Egyptian Consumer Protection Law No. 181 of 2018.',
            ],
            'is_system' => true,
            'is_published' => true,
            'published_at' => now(),
            'sections' => [
                'ar' => self::returnPolicySectionsAr(),
                'en' => self::returnPolicySectionsEn(),
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function homeSectionsAr(): array
    {
        return [
            [
                'type' => PageBlockType::Hero->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Default->value,
                    'anchor_id' => 'top',
                    'layout' => 'split',
                    'badge' => 'حلول تقنية وأمنية متكاملة في طهطا وسوهاج',
                    'heading' => 'شريكك التقني الموثوق لتجهيز وحماية وتطوير أعمالك',
                    'highlight_text' => 'أجهزة • كاميرات مراقبة • إنذار حريق • برمجيات • تسويق رقمي',
                    'subheading' => 'نوفّر للشركات والمحال والمنازل في سوهاج منظومة متكاملة تجمع بين التوريد الأصلي، التركيب الهندسي الدقيق، وخدمة ما بعد البيع السريعة.',
                    'primary_cta_label' => 'اطلب معاينة أو عرض سعر',
                    'primary_cta_url' => '/#contact',
                    'secondary_cta_label' => 'تعرّف على خدماتنا',
                    'secondary_cta_url' => '/#services',
                    'image' => null,
                ],
            ],
            [
                'type' => PageBlockType::StatsBand->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Muted->value,
                    'anchor_id' => 'stats',
                    'heading' => 'أرقام تعكس التزامنا بالجودة والدعم الميداني',
                    'stats' => [
                        ['value' => '5', 'suffix' => '+', 'label' => 'مسارات تقنية متكاملة'],
                        ['value' => '100', 'suffix' => '%', 'label' => 'معاينة وتخطيط قبل التنفيذ'],
                        ['value' => '6', 'suffix' => ' أيام', 'label' => 'دعم فني أسبوعي مستمر'],
                        ['value' => '24', 'suffix' => ' ساعة', 'label' => 'استجابة سريعة لطلبات الصيانة'],
                    ],
                    'partner_logos' => [
                        ['name' => 'Hikvision'],
                        ['name' => 'Dahua'],
                        ['name' => 'HP & Dell'],
                        ['name' => 'Cisco & TP-Link'],
                    ],
                ],
            ],
            [
                'type' => PageBlockType::ServicesGrid->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Default->value,
                    'anchor_id' => 'services',
                    'heading' => 'خدماتنا التقنية الخمس',
                    'subheading' => 'حلول مصممة لتغطية كافة احتياجات منشأتك التقنية والأمنية والرقمية من مصدر واحد موثوق.',
                    'display_mode' => 'all',
                    'show_cta' => true,
                    'items' => [
                        [
                            'icon' => 'computer',
                            'title' => 'توريد وصيانة أجهزة الكمبيوتر',
                            'description' => 'تجهيز المكاتب والشركات بأجهزة الكمبيوتر، اللابتوب، الطابعات، والشبكات الداخلية مع عقود صيانة دورية.',
                            'url' => '/#contact',
                        ],
                        [
                            'icon' => 'videocam',
                            'title' => 'أنظمة كاميرات المراقبة (CCTV)',
                            'description' => 'توريد وتركيب كاميرات مراقبة عالية الدقة (IP & Analog) مع ربط المتابعة الحية عبر الموبايل من أي مكان.',
                            'url' => '/#contact',
                        ],
                        [
                            'icon' => 'local_fire_department',
                            'title' => 'أنظمة إنذار الحريق والحماية',
                            'description' => 'تصميم وتركيب لوحات وحساسات إنذار الحريق المعتمدة لحماية المنشآت التجارية والصناعية والطبية.',
                            'url' => '/#contact',
                        ],
                        [
                            'icon' => 'code',
                            'title' => 'تطوير البرمجيات والمواقع',
                            'description' => 'تصميم مواقع الشركات والمتاجر وأنظمة الإدارة المحاسبية والمخزنية المخصصة لطبيعة عملك.',
                            'url' => '/#contact',
                        ],
                        [
                            'icon' => 'campaign',
                            'title' => 'التسويق الرقمي وإدارة المنصات',
                            'description' => 'إدارة صفحات التواصل الاجتماعي، تصميم الهوية البصرية، وإطلاق الحملات الإعلانية الموجهة لزيادة مبيعاتك.',
                            'url' => '/#contact',
                        ],
                    ],
                ],
            ],
            [
                'type' => PageBlockType::ProcessSteps->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Muted->value,
                    'anchor_id' => 'process',
                    'heading' => 'كيف نعمل معك في 4 خطوات واضحة',
                    'subheading' => 'منهجية عمل منظمة تضمن لك الحصول على الحل الأنسب لميزانيتك بدون مفاجآت.',
                    'steps' => [
                        [
                            'step_number' => '01',
                            'title' => 'المعاينة ودراسة الاحتياج',
                            'description' => 'فهم متطلبات موقعك أو مشروعك وتحديد المواصفات الفنية الدقيقة.',
                        ],
                        [
                            'step_number' => '02',
                            'title' => 'عرض سعر فني ومالي شفاف',
                            'description' => 'تقديم مقايسة واضحة بالموديلات والضمانات والجدول الزمني للتنفيذ.',
                        ],
                        [
                            'step_number' => '03',
                            'title' => 'التركيب أو التطوير والاختبار',
                            'description' => 'تنفيذ احترافي بأيدي فنيين ومهندسين متخصصين مع اختبار شامل لكل نقطة.',
                        ],
                        [
                            'step_number' => '04',
                            'title' => 'التسليم والضمان والدعم',
                            'description' => 'تدريب فريقك على الاستخدام وتوفير دعم فني سريع وصيانة دورية.',
                        ],
                    ],
                ],
            ],
            [
                'type' => PageBlockType::FeaturedPortfolio->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Default->value,
                    'anchor_id' => 'portfolio',
                    'heading' => 'نماذج من حلولنا وأعمالنا',
                    'subheading' => 'أمثلة عملية لتجهيزات الأنظمة الأمنية والشبكات والحلول البرمجية التي ننفذها لعملائنا.',
                    'limit' => 3,
                    'show_sample_notice' => true,
                    'items' => [
                        [
                            'title' => 'تأمين منشأة تجارية بشبكة مراقبة IP متكاملة',
                            'category' => 'كاميرات مراقبة',
                            'summary' => 'تغطية المداخل والمخازن وصالة العرض بكاميرات ليلية عالية الوضوح مع تسجيل مستمر وربط بالموبايل.',
                            'is_sample' => true,
                        ],
                        [
                            'title' => 'تجهيز شبكة وأجهزة مركز طبي وإداري',
                            'category' => 'تجهيزات وشبكات',
                            'summary' => 'توريد أجهزة العمل، إعداد الشبكة الداخلية، وتأمين النسخ الاحتياطي للبيانات.',
                            'is_sample' => true,
                        ],
                        [
                            'title' => 'منصة ويب تعريفية ونظام إدارة طلبات العملاء',
                            'category' => 'برمجيات ومواقع',
                            'summary' => 'موقع سريع ثنائي اللغة متوافق مع الموبايل ومحركات البحث مع لوحة إدارة متكاملة.',
                            'is_sample' => true,
                        ],
                    ],
                ],
            ],
            [
                'type' => PageBlockType::FaqAccordion->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Muted->value,
                    'anchor_id' => 'faq',
                    'heading' => 'الأسئلة الشائعة',
                    'subheading' => 'إجابات سريعة على أكثر الاستفسارات التي تردنا من عملائنا في طهطا وسوهاج.',
                    'limit' => 6,
                    'items' => [
                        [
                            'question' => 'هل توفرون معاينة ميدانية في طهطا ومراكز سوهاج قبل التركيب؟',
                            'answer' => 'نعم، نقوم بمعاينة الموقع في طهطا وسوهاج والمراكز المجاورة لتحديد عدد الكاميرات أو نقاط الشبكة والإنذار بدقة قبل تقديم عرض السعر النهائي.',
                        ],
                        [
                            'question' => 'هل تشمل الأنظمة والأجهزة ضماناً ودعماً فنياً بعد التركيب؟',
                            'answer' => 'جميع الأجهزة والكاميرات واللوحات التي نوردها أصلية ومشمولة بضمان معتمد، مع توفر فريقنا للدعم الفني والصيانة.',
                        ],
                        [
                            'question' => 'هل يمكنني متابعة كاميرات المراقبة من الموبايل أثناء السفر؟',
                            'answer' => 'بالتأكيد، نقوم بضبط تطبيق المتابعة الآمن على هاتفك وأجهزة الكمبيوتر لتتمكن من المشاهدة الحية ومراجعة التسجيلات من أي مكان.',
                        ],
                    ],
                ],
            ],
            [
                'type' => PageBlockType::MapContact->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Default->value,
                    'anchor_id' => 'contact',
                    'heading' => 'تواصل معنا مباشرة',
                    'subheading' => 'يسعدنا استقبال استفساراتكم وطلبات المعاينة عبر الهاتف أو واتساب أو زيارة مقرنا في طهطا.',
                    'show_map' => true,
                    'show_hours' => true,
                    'show_contact_form' => true,
                ],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function homeSectionsEn(): array
    {
        return [
            [
                'type' => PageBlockType::Hero->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Default->value,
                    'anchor_id' => 'top',
                    'layout' => 'split',
                    'badge' => 'Integrated IT & Security Solutions in Tahta & Sohag',
                    'heading' => 'Your Trusted Technology Partner to Equip, Protect & Grow Your Business',
                    'highlight_text' => 'IT Hardware • CCTV • Fire Alarms • Custom Software • Digital Media',
                    'subheading' => 'We deliver genuine hardware supply, precision engineering installation, and responsive local support for businesses and homes across Sohag.',
                    'primary_cta_label' => 'Request a Quote or Site Visit',
                    'primary_cta_url' => '/en/#contact',
                    'secondary_cta_label' => 'Explore Our Services',
                    'secondary_cta_url' => '/en/#services',
                    'image' => null,
                ],
            ],
            [
                'type' => PageBlockType::StatsBand->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Muted->value,
                    'anchor_id' => 'stats',
                    'heading' => 'Numbers Reflecting Our Commitment to Quality & Field Support',
                    'stats' => [
                        ['value' => '5', 'suffix' => '+', 'label' => 'Specialized Tech Tracks'],
                        ['value' => '100', 'suffix' => '%', 'label' => 'Site Assessment Before Build'],
                        ['value' => '6', 'suffix' => ' Days', 'label' => 'Weekly Technical Support'],
                        ['value' => '24', 'suffix' => 'h', 'label' => 'Fast Maintenance Response'],
                    ],
                    'partner_logos' => [
                        ['name' => 'Hikvision'],
                        ['name' => 'Dahua'],
                        ['name' => 'HP & Dell'],
                        ['name' => 'Cisco & TP-Link'],
                    ],
                ],
            ],
            [
                'type' => PageBlockType::ServicesGrid->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Default->value,
                    'anchor_id' => 'services',
                    'heading' => 'Our 5 Core Technology Services',
                    'subheading' => 'End-to-end infrastructure, security, and software solutions delivered by one accountable team.',
                    'display_mode' => 'all',
                    'show_cta' => true,
                    'items' => [
                        [
                            'icon' => 'computer',
                            'title' => 'IT Hardware Supply & Maintenance',
                            'description' => 'Workstations, laptops, printers, and structured local networks backed by preventive maintenance.',
                            'url' => '/en/#contact',
                        ],
                        [
                            'icon' => 'videocam',
                            'title' => 'CCTV Surveillance Systems',
                            'description' => 'High-definition IP and analog camera networks with encrypted mobile remote viewing.',
                            'url' => '/en/#contact',
                        ],
                        [
                            'icon' => 'local_fire_department',
                            'title' => 'Fire Alarm & Safety Systems',
                            'description' => 'Certified fire detection panels and sensors protecting commercial, medical, and industrial sites.',
                            'url' => '/en/#contact',
                        ],
                        [
                            'icon' => 'code',
                            'title' => 'Custom Software & Web Development',
                            'description' => 'Fast bilingual websites and tailored business management software built for your workflow.',
                            'url' => '/en/#contact',
                        ],
                        [
                            'icon' => 'campaign',
                            'title' => 'Digital Marketing & Social Media',
                            'description' => 'Brand identity, social channel management, and targeted campaigns that drive measurable leads.',
                            'url' => '/en/#contact',
                        ],
                    ],
                ],
            ],
            [
                'type' => PageBlockType::ProcessSteps->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Muted->value,
                    'anchor_id' => 'process',
                    'heading' => 'How We Work in 4 Clear Steps',
                    'subheading' => 'A structured engineering workflow that delivers the right solution on budget.',
                    'steps' => [
                        [
                            'step_number' => '01',
                            'title' => 'Site Survey & Needs Analysis',
                            'description' => 'We inspect your premises or project goals and define exact technical specs.',
                        ],
                        [
                            'step_number' => '02',
                            'title' => 'Transparent Technical Quote',
                            'description' => 'Clear breakdown of equipment models, warranties, and delivery timeline.',
                        ],
                        [
                            'step_number' => '03',
                            'title' => 'Installation, Build & Testing',
                            'description' => 'Clean execution by qualified engineers with full point-by-point verification.',
                        ],
                        [
                            'step_number' => '04',
                            'title' => 'Handover, Warranty & Support',
                            'description' => 'Team training, warranty activation, and responsive after-sales support.',
                        ],
                    ],
                ],
            ],
            [
                'type' => PageBlockType::FeaturedPortfolio->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Default->value,
                    'anchor_id' => 'portfolio',
                    'heading' => 'Featured Solutions & Work',
                    'subheading' => 'Representative security, infrastructure, and software deployments delivered by Tiqnia.',
                    'limit' => 3,
                    'show_sample_notice' => true,
                    'items' => [
                        [
                            'title' => 'Commercial Facility IP CCTV Security Network',
                            'category' => 'CCTV Security',
                            'summary' => 'Full perimeter, warehouse, and showroom HD night-vision coverage with mobile monitoring.',
                            'is_sample' => true,
                        ],
                        [
                            'title' => 'Medical Center Workstations & Local Network Setup',
                            'category' => 'Hardware & Networks',
                            'summary' => 'Workstation supply, structured cabling, and automated local backup configuration.',
                            'is_sample' => true,
                        ],
                        [
                            'title' => 'Bilingual Corporate Web Platform & Lead CMS',
                            'category' => 'Software & Web',
                            'summary' => 'Mobile-first bilingual web application with custom page builder and lead management.',
                            'is_sample' => true,
                        ],
                    ],
                ],
            ],
            [
                'type' => PageBlockType::FaqAccordion->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Muted->value,
                    'anchor_id' => 'faq',
                    'heading' => 'Frequently Asked Questions',
                    'subheading' => 'Quick answers to common questions from clients in Tahta and Sohag.',
                    'limit' => 6,
                    'items' => [
                        [
                            'question' => 'Do you provide on-site inspections in Tahta and Sohag before installation?',
                            'answer' => 'Yes, our technicians conduct on-site assessments across Tahta, Sohag, and neighboring districts to determine exact camera, network, and sensor placement.',
                        ],
                        [
                            'question' => 'Are your devices and installations covered by warranty and technical support?',
                            'answer' => 'All supplied equipment is genuine and backed by official warranty alongside our local maintenance and support team.',
                        ],
                        [
                            'question' => 'Can I monitor my CCTV cameras remotely from my phone?',
                            'answer' => 'Absolutely. We configure secure mobile and desktop viewing apps so you can watch live feeds and playback recordings from anywhere.',
                        ],
                    ],
                ],
            ],
            [
                'type' => PageBlockType::MapContact->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Default->value,
                    'anchor_id' => 'contact',
                    'heading' => 'Contact Us Directly',
                    'subheading' => 'Reach our team by phone or WhatsApp or visit our office in Tahta, Sohag.',
                    'show_map' => true,
                    'show_hours' => true,
                    'show_contact_form' => true,
                ],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function aboutSectionsAr(): array
    {
        return [
            [
                'type' => PageBlockType::Hero->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Muted->value,
                    'anchor_id' => 'about-hero',
                    'layout' => 'centered',
                    'badge' => 'عن شركة تقنية — طهطا، سوهاج',
                    'heading' => 'نبني البنية التقنية والأمنية التي تعتمد عليها أعمالك بثقة',
                    'highlight_text' => '',
                    'subheading' => 'انطلقت تقنية من مدينة طهطا بمحافظة سوهاج لتكون الشريك التقني المتكامل للشركات والمؤسسات والأفراد في صعيد مصر.',
                    'primary_cta_label' => 'تحدث مع فريقنا',
                    'primary_cta_url' => '/#contact',
                    'secondary_cta_label' => 'استعرض خدماتنا',
                    'secondary_cta_url' => '/#services',
                    'image' => null,
                ],
            ],
            [
                'type' => PageBlockType::AboutSplit->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Default->value,
                    'anchor_id' => 'story',
                    'eyebrow' => 'قصتنا ورسالتنا',
                    'heading' => 'خبرة ميدانية تجمع بين الهندسة الدقيقة والدعم المحلي السريع',
                    'body' => "تأسست شركة تقنية لتسد فجوة حقيقية في السوق المحلي: الحاجة إلى جهة واحدة محترفة تتولى توريد الأجهزة الأصلية، وتركيب أنظمة المراقبة والإنذار وفق المعايير الهندسية، وتطوير البرمجيات والمواقع الحديثة، مع التزام حقيقي بخدمة ما بعد البيع.\n\nنؤمن بأن نجاح أي نظام تقني لا ينتهي عند التركيب أو التسليم، بل يبدأ من جودة التخطيط المسبق وسرعة الاستجابة للدعم الفني.",
                    'image_position' => 'end',
                    'image' => null,
                    'highlights' => [
                        ['text' => 'أجهزة ومكونات أصلية بضمان معتمد'],
                        ['text' => 'معاينة وتخطيط هندسي قبل التنفيذ'],
                        ['text' => 'دعم فني محلي سريع في طهطا وسوهاج'],
                        ['text' => 'حلول برمجية ومواقع مصممة خصيصاً لعملك'],
                    ],
                ],
            ],
            [
                'type' => PageBlockType::FeaturesGrid->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Muted->value,
                    'anchor_id' => 'values',
                    'heading' => 'لماذا يختار العملاء شركة تقنية؟',
                    'subheading' => 'ركائز أساسية نلتزم بها في كل مشروع صغير أو كبير.',
                    'columns' => 3,
                    'items' => [
                        [
                            'icon' => 'verified',
                            'title' => 'الشفافية والمواصفات الدقيقة',
                            'description' => 'نوضح للعميل تفاصيل الموديلات والفروق الفنية بكل أمانة لاختيار الأنسب لميزانيته.',
                        ],
                        [
                            'icon' => 'shield',
                            'title' => 'الأمان والاعتمادية',
                            'description' => 'نلتزم بأفضل ممارسات التأمين في تركيب الشبكات وكاميرات المراقبة وأنظمة الحريق وتطوير المواقع.',
                        ],
                        [
                            'icon' => 'support_agent',
                            'title' => 'دعم فني لا يتوقف عند التسليم',
                            'description' => 'فريقنا متواجد في طهطا وسوهاج لتقديم الصيانة الدورية والدعم الطارئ وقت الحاجة.',
                        ],
                    ],
                ],
            ],
            [
                'type' => PageBlockType::CtaBanner->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Default->value,
                    'anchor_id' => 'about-cta',
                    'heading' => 'هل تخطط لتجهيز أو تطوير مقر عملك؟',
                    'body' => 'تواصل معنا اليوم لحجز معاينة أو استشارة فنية مع مهندسي تقنية.',
                    'cta_label' => 'تواصل معنا الآن',
                    'cta_url' => '/#contact',
                    'show_phone_button' => true,
                    'show_whatsapp_button' => true,
                ],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function aboutSectionsEn(): array
    {
        return [
            [
                'type' => PageBlockType::Hero->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Muted->value,
                    'anchor_id' => 'about-hero',
                    'layout' => 'centered',
                    'badge' => 'About Tiqnia — Tahta, Sohag',
                    'heading' => 'Building the Technology & Security Infrastructure Your Business Relies On',
                    'highlight_text' => '',
                    'subheading' => 'Founded in Tahta, Sohag, Tiqnia serves organizations and homeowners across Upper Egypt with integrated hardware, security, and software solutions.',
                    'primary_cta_label' => 'Talk to Our Team',
                    'primary_cta_url' => '/en/#contact',
                    'secondary_cta_label' => 'View Our Services',
                    'secondary_cta_url' => '/en/#services',
                    'image' => null,
                ],
            ],
            [
                'type' => PageBlockType::AboutSplit->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Default->value,
                    'anchor_id' => 'story',
                    'eyebrow' => 'Our Story & Mission',
                    'heading' => 'Field Engineering Expertise Combined with Responsive Local Support',
                    'body' => "Tiqnia was established to bridge a critical gap in the local market: providing a single accountable partner capable of supplying genuine IT hardware, installing certified CCTV and fire alarm systems, and building modern web software with dependable after-sales care.\n\nWe believe any technology deployment succeeds only when backed by thorough planning and fast local technical support.",
                    'image_position' => 'end',
                    'image' => null,
                    'highlights' => [
                        ['text' => 'Genuine hardware and certified components'],
                        ['text' => 'Thorough site survey before installation'],
                        ['text' => 'Responsive on-site support across Tahta & Sohag'],
                        ['text' => 'Tailored web and business software solutions'],
                    ],
                ],
            ],
            [
                'type' => PageBlockType::FeaturesGrid->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Muted->value,
                    'anchor_id' => 'values',
                    'heading' => 'Why Clients Choose Tiqnia',
                    'subheading' => 'Core principles guiding every project we deliver.',
                    'columns' => 3,
                    'items' => [
                        [
                            'icon' => 'verified',
                            'title' => 'Transparent Specifications',
                            'description' => 'We explain exact equipment models and technical trade-offs clearly so you invest wisely.',
                        ],
                        [
                            'icon' => 'shield',
                            'title' => 'Security & Reliability',
                            'description' => 'Every CCTV, fire alarm, network, and web deployment follows strict security best practices.',
                        ],
                        [
                            'icon' => 'support_agent',
                            'title' => 'Continuous After-Sales Care',
                            'description' => 'Our local team in Tahta and Sohag stays available for preventive maintenance and urgent support.',
                        ],
                    ],
                ],
            ],
            [
                'type' => PageBlockType::CtaBanner->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Default->value,
                    'anchor_id' => 'about-cta',
                    'heading' => 'Planning to Equip or Upgrade Your Workplace?',
                    'body' => 'Contact our engineers today to schedule a site assessment or request a tailored quote.',
                    'cta_label' => 'Contact Us Now',
                    'cta_url' => '/en/#contact',
                    'show_phone_button' => true,
                    'show_whatsapp_button' => true,
                ],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function privacySectionsAr(): array
    {
        return [
            [
                'type' => PageBlockType::Hero->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Default->value,
                    'anchor_id' => 'privacy-top',
                    'layout' => 'centered',
                    'badge' => 'قانون حماية البيانات الشخصية رقم 151 لسنة 2020',
                    'heading' => 'سياسة الخصوصية وحماية البيانات',
                    'highlight_text' => '',
                    'subheading' => 'تلتزم شركة تقنية للحلول التقنية المتكاملة (طهطا، سوهاج، مصر) بحماية خصوصية زوار موقعها وعدم جمع أي بيانات شخصية إلا بالحد الأدنى اللازم للرد على طلبات التواصل وعروض الأسعار.',
                    'primary_cta_label' => 'تواصل معنا لطلب تعديل أو حذف بياناتك',
                    'primary_cta_url' => '/contact',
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
                    'heading' => 'ملخص التزاماتنا تجاه بياناتك',
                    'subheading' => 'شفافية كاملة حول كيفية جمع بيانات التواصل وحفظها والاحتفاظ بها.',
                    'columns' => 2,
                    'items' => [
                        [
                            'icon' => 'shield',
                            'title' => 'البيانات التي نجمعها',
                            'description' => 'يجمع نموذج التواصل الاسم، رقم الهاتف، البريد الإلكتروني (اختياري)، الخدمة المطلوبة، وتفاصيل الطلب. كما تجمع طلبات المتجر الاسم، الهاتف، البريد الإلكتروني (اختياري)، وطريقة الاستلام أو عنوان التوصيل بطهطا مع توقيت الموافقة. لا نجمع بيانات بطاقات بنكية (الدفع عند الاستلام فقط) أو أرقام هوية أو ملفات تتبع إعلانية.',
                        ],
                        [
                            'icon' => 'verified',
                            'title' => 'الغرض والأساس القانوني',
                            'description' => 'تُستخدم البيانات حصراً للرد على استفسارك وتنسيق المعاينات وعروض الأسعار وتجهيز وتسليم طلبات المتجر ومتابعة الضمان بناءً على موافقتك الصريحة وفق قانون حماية البيانات الشخصية المصري رقم 151 لسنة 2020.',
                        ],
                        [
                            'icon' => 'schedule',
                            'title' => 'الحفظ ومدد الاحتفاظ (24 شهراً للاستفسارات / 36 شهراً للطلبات)',
                            'description' => 'تُحفظ البيانات عبر اتصال مشفّر HTTPS؛ تُحذف استفسارات التواصل تلقائياً بعد 24 شهراً بحد أقصى، وتُخفى بيانات الاتصال الشخصية للطلبات المكتملة أو الملغاة بعد 36 شهراً مع الاحتفاظ بالمرجع المحاسبي فقط، ما لم تطلب الحذف قبل ذلك.',
                        ],
                        [
                            'icon' => 'support_agent',
                            'title' => 'الأطراف التقنية وحقوقك',
                            'description' => 'تُرسل إشعارات الطلبات عبر مزود البريد المعتمد لدينا وقد نفعّل حماية Cloudflare Turnstile ضد الرسائل المزعجة. يحق لك طلب الاطلاع على بياناتك أو تصحيحها أو حذفها في أي وقت.',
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
                    'eyebrow' => 'ضوابط الأمان وعدم المشاركة',
                    'heading' => 'عدم بيع أو مشاركة البيانات مع أي جهات تسويقية',
                    'body' => "لا تقوم شركة تقنية ببيع أو تأجير أو مشاركة بيانات التواصل الخاصة بك مع أي طرف ثالث لأغراض تسويقية. تقتصر إتاحة الطلبات على إدارة تقنية وفريق الدعم الفني المختص بمتابعة طلبك.\n\nتُقيّد محاولات الإرسال غير المصرح بها عبر حماية Honeypot ومحدد معدل الطلبات وتشفير النقل HTTPS، ولا تُعرض عناوين IP داخل صندوق الطلبات.",
                    'image_position' => 'end',
                    'image' => null,
                    'highlights' => [
                        ['text' => 'صفر إعلانات أو بيكسلات تتبع خارجية'],
                        ['text' => 'حذف تلقائي للطلبات الأقدم من 24 شهراً'],
                        ['text' => 'الاستجابة الفورية لطلبات الحذف والتصحيح'],
                        ['text' => 'موافقة صريحة إلزامية قبل إرسال أي نموذج'],
                    ],
                ],
            ],
            [
                'type' => PageBlockType::CtaBanner->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::BrandGradient->value,
                    'anchor_id' => 'privacy-cta',
                    'heading' => 'هل لديك استفسار حول بياناتك أو ترغب في حذف طلب سابق؟',
                    'body' => 'تواصل معنا مباشرة عبر الهاتف أو واتساب أو نموذج التواصل وسيتم تنفيذ طلبك فوراً.',
                    'cta_label' => 'الانتقال لصفحة التواصل',
                    'cta_url' => '/contact',
                    'show_phone_button' => true,
                    'show_whatsapp_button' => true,
                ],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function privacySectionsEn(): array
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
                            'description' => 'Our contact form collects your name, phone number, optional email, requested service, and message. Store orders collect your name, phone number, optional email, fulfilment choice, and Tahta delivery address (if delivery is selected) alongside your consent timestamp. We never collect national IDs, payment card numbers (cash on delivery only), or third-party ad tracking pixels.',
                        ],
                        [
                            'icon' => 'verified',
                            'title' => 'Purpose & Legal Basis',
                            'description' => 'Your details are processed strictly to reply to inquiries, schedule site surveys, fulfil store orders, and support hardware warranties based on your explicit consent under Egyptian Law No. 151 of 2020.',
                        ],
                        [
                            'icon' => 'schedule',
                            'title' => 'Storage & Retention (24 Months Inquiries / 36 Months Orders)',
                            'description' => 'Records are stored securely over HTTPS. Contact inquiries are automatically pruned after 24 months, and personal contact fields on closed store orders are anonymized after 36 months (retaining only non-personal accounting totals) unless you request earlier deletion.',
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

    /**
     * @return list<array<string, mixed>>
     */
    private static function returnPolicySectionsAr(): array
    {
        return [
            [
                'type' => PageBlockType::Hero->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Default->value,
                    'anchor_id' => 'return-policy-top',
                    'layout' => 'centered',
                    'badge' => 'قانون حماية المستهلك المصري رقم 181 لسنة 2018',
                    'heading' => 'سياسة الاسترجاع والاستبدال والضمان',
                    'highlight_text' => '',
                    'subheading' => 'تضمن شركة تقنية (طهطا، سوهاج) حقك الكامل في المعاينة عند الاستلام، والاسترجاع أو الاستبدال، والضمان المعتمد على جميع الأجهزة والأنظمة الأصلية.',
                    'primary_cta_label' => 'تصفح منتجات المتجر',
                    'primary_cta_url' => '/shop',
                    'secondary_cta_label' => 'تواصل مع خدمة العملاء',
                    'secondary_cta_url' => '/contact',
                    'image' => null,
                ],
            ],
            [
                'type' => PageBlockType::FeaturesGrid->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Muted->value,
                    'anchor_id' => 'return-rules',
                    'heading' => 'ضوابط الاسترجاع والاستبدال والضمان',
                    'subheading' => 'شروط واضحة وعادلة لحماية مشترياتك من متجر تقنية.',
                    'columns' => 2,
                    'items' => [
                        [
                            'icon' => 'assignment_return',
                            'title' => 'الاسترجاع أو الاستبدال خلال 14 يوماً',
                            'description' => 'يحق للعميل استرجاع أو استبدال المنتج خلال 14 يوماً من تاريخ الاستلام بشرط أن يكون بحالته الأصلية غير مستخدم، وبكامل عبوته وملحقاته وفاتورة الشراء.',
                        ],
                        [
                            'icon' => 'verified',
                            'title' => 'عيوب الصناعة خلال 30 يوماً',
                            'description' => 'في حال وجود عيب صناعة مؤكد خلال 30 يوماً من تاريخ الشراء، يتم الاستبدال الفوري أو استرداد كامل القيمة دون أي مصاريف إضافية وفق القانون.',
                        ],
                        [
                            'icon' => 'build_circle',
                            'title' => 'الضمان المعتمد والدعم المحلي',
                            'description' => 'تخضع الأجهزة وكاميرات المراقبة ومستلزمات الكمبيوتر لضمان الوكيل المعتمد أو ضمان تقنية الموضح بالفاتورة، مع استقبال طلبات الصيانة مباشرة بمقرنا في طهطا.',
                        ],
                        [
                            'icon' => 'local_shipping',
                            'title' => 'المعاينة عند الاستلام والاستثناءات',
                            'description' => 'يمكنك معاينة الطلب عند الاستلام من المقر أو عند التوصيل داخل طهطا قبل السداد النقدي. لا يشمل الاسترجاع البرمجيات المفعّلة، الكابلات المقصوصة حسب الطلب، أو الأعطال الناتجة عن سوء الاستخدام أو الكسر.',
                        ],
                    ],
                ],
            ],
            [
                'type' => PageBlockType::AboutSplit->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Default->value,
                    'anchor_id' => 'return-steps',
                    'eyebrow' => 'خطوات سريعة وواضحة',
                    'heading' => 'كيف تطلب الاسترجاع أو خدمة الضمان؟',
                    'body' => "تواصل معنا عبر الهاتف أو واتساب مع ذكر رقم الطلب المرجعي (مثل TQ-XXXXXX) أو إحضار الفاتورة إلى مقر شركة تقنية بطهطا، وسيتولى فريقنا الفحص الفني وتنفيذ الاستبدال أو رد القيمة نقداً فور التحقق.\n\nيمكن لإدارة المتجر تعديل هذه السياسة وتفاصيل فترات الضمان لكل فئة منتجات في أي وقت من لوحة التحكم لتعكس أحدث شروط الوكلاء.",
                    'image_position' => 'end',
                    'image' => null,
                    'highlights' => [
                        ['text' => 'معاينة المنتج قبل الدفع النقدي عند الاستلام'],
                        ['text' => 'استرجاع واستبدال خلال 14 يوماً للحالة الأصلية'],
                        ['text' => 'استبدال فوري لعيوب الصناعة خلال 30 يوماً'],
                        ['text' => 'خدمة ضمان وصيانة محلية مباشرة في طهطا وسوهاج'],
                    ],
                ],
            ],
            [
                'type' => PageBlockType::CtaBanner->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::BrandGradient->value,
                    'anchor_id' => 'return-cta',
                    'heading' => 'هل لديك استفسار حول ضمان منتج أو طلب استبدال؟',
                    'body' => 'فريق تقنية جاهز لمساعدتك فوراً عبر الهاتف أو واتساب أو زيارة المقر بطهطا.',
                    'cta_label' => 'تواصل معنا الآن',
                    'cta_url' => '/contact',
                    'show_phone_button' => true,
                    'show_whatsapp_button' => true,
                ],
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function returnPolicySectionsEn(): array
    {
        return [
            [
                'type' => PageBlockType::Hero->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Default->value,
                    'anchor_id' => 'return-policy-top',
                    'layout' => 'centered',
                    'badge' => 'Egyptian Consumer Protection Law No. 181 of 2018',
                    'heading' => 'Return, Exchange & Warranty Policy',
                    'highlight_text' => '',
                    'subheading' => 'Tiqnia (Tahta, Sohag) guarantees inspection on delivery, clear return and exchange windows, and official warranty support on all genuine IT hardware and security equipment.',
                    'primary_cta_label' => 'Browse Store Products',
                    'primary_cta_url' => '/en/shop',
                    'secondary_cta_label' => 'Contact Customer Support',
                    'secondary_cta_url' => '/en/contact',
                    'image' => null,
                ],
            ],
            [
                'type' => PageBlockType::FeaturesGrid->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Muted->value,
                    'anchor_id' => 'return-rules',
                    'heading' => 'Return, Exchange & Warranty Terms',
                    'subheading' => 'Transparent protection for every purchase from Tiqnia Store.',
                    'columns' => 2,
                    'items' => [
                        [
                            'icon' => 'assignment_return',
                            'title' => '14-Day Return or Exchange',
                            'description' => 'Unopened and unused items may be returned or exchanged within 14 days of receipt in their original packaging with all accessories and invoice.',
                        ],
                        [
                            'icon' => 'verified',
                            'title' => '30-Day Manufacturing Defect Coverage',
                            'description' => 'Items with a verified manufacturing defect within 30 days of purchase qualify for prompt replacement or a full refund at no extra fee under Egyptian law.',
                        ],
                        [
                            'icon' => 'build_circle',
                            'title' => 'Official & Local Warranty Support',
                            'description' => 'Devices, CCTV cameras, and accessories carry the authorized distributor or Tiqnia invoice warranty, with convenient local drop-off and support at our Tahta office.',
                        ],
                        [
                            'icon' => 'local_shipping',
                            'title' => 'Inspection on Delivery & Exclusions',
                            'description' => 'Inspect your order at our Tahta showroom or upon local delivery before paying cash. Activated software licenses, custom-cut cables, and physical/misuse damage are excluded.',
                        ],
                    ],
                ],
            ],
            [
                'type' => PageBlockType::AboutSplit->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::Default->value,
                    'anchor_id' => 'return-steps',
                    'eyebrow' => 'Fast, Straightforward Process',
                    'heading' => 'How to Request a Return or Warranty Service',
                    'body' => "Reach out by phone or WhatsApp with your order reference (e.g. TQ-XXXXXX) or bring your invoice to Tiqnia's office in Tahta. Our technical team inspects the item and completes the exchange or cash refund promptly.\n\nStore administrators can customize this policy and category warranty notes anytime directly from the CMS.",
                    'image_position' => 'end',
                    'image' => null,
                    'highlights' => [
                        ['text' => 'Inspect items before paying cash on delivery'],
                        ['text' => '14-day return or exchange in original condition'],
                        ['text' => '30-day replacement for confirmed manufacturing defects'],
                        ['text' => 'Direct local technical support in Tahta & Sohag'],
                    ],
                ],
            ],
            [
                'type' => PageBlockType::CtaBanner->value,
                'data' => [
                    'is_visible' => true,
                    'background' => BlockBackground::BrandGradient->value,
                    'anchor_id' => 'return-cta',
                    'heading' => 'Need Help With a Product Warranty or Exchange?',
                    'body' => 'Our Tahta support team is ready to assist by phone, WhatsApp, or in person.',
                    'cta_label' => 'Contact Us Now',
                    'cta_url' => '/en/contact',
                    'show_phone_button' => true,
                    'show_whatsapp_button' => true,
                ],
            ],
        ];
    }
}
