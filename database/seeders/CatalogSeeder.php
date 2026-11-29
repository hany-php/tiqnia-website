<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Service;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $serviceMap = $this->seedServices();
        $categoryMap = $this->seedCategories();
        $this->seedProjects($serviceMap, $categoryMap);
        $this->seedFaqs($serviceMap);
    }

    /**
     * @return array<string, Service>
     */
    private function seedServices(): array
    {
        $services = [
            [
                'slug' => 'devices',
                'icon' => 'computer',
                'sort_order' => 10,
                'title' => [
                    'ar' => 'توريد وصيانة أجهزة الكمبيوتر والشبكات',
                    'en' => 'IT Hardware Supply, Maintenance & Networks',
                ],
                'short_description' => [
                    'ar' => 'توريد أجهزة الكمبيوتر واللابتوب والطابعات وتأسيس الشبكات الداخلية مع صيانة دورية وقطع غيار أصلية.',
                    'en' => 'Supply of desktops, laptops, printers, and structured local networks backed by preventive maintenance and genuine parts.',
                ],
                'full_description' => [
                    'ar' => 'نوفر للشركات والمراكز الطبية والمدارس والأفراد أحدث أجهزة الكمبيوتر المكتبية والمحمولة بمواصفات مدروسة تناسب طبيعة العمل، إلى جانب فحص وإصلاح الأعطال وترقية الأداء وتأسيس الشبكات السلكية واللاسلكية.',
                    'en' => 'We equip offices, clinics, schools, and individuals with reliable workstations, laptops, and local networks — paired with fast hardware diagnostics, upgrades, and ongoing maintenance.',
                ],
                'features' => [
                    'ar' => "أجهزة كمبيوتر مكتبية ومحطات عمل بمواصفات مخصصة\nأجهزة لابتوب أصلية من العلامات التجارية العالمية\nقطع غيار أصلية وترقيات SSD وذاكرة RAM\nتأسيس وصيانة الشبكات الداخلية ونقاط الربط\nتشخيص الأعطال خلال 24 إلى 48 ساعة",
                    'en' => "Custom-configured business desktops and workstations\nGenuine branded laptops for office and field teams\nCertified spare parts, SSD, and memory upgrades\nStructured wired and wireless office networking\nFast 24–48 hour hardware diagnostics and repair",
                ],
                'benefits' => [
                    'ar' => "تقليل أعطال العمل وتوقف الموظفين\nتوافق كامل بين الأجهزة والطابعات والأنظمة\nضمان معتمد ودعم فني ميداني في طهطا وسوهاج",
                    'en' => "Minimize workplace downtime and interruptions\nSeamless compatibility across PCs, printers, and servers\nOfficial warranty with responsive local support in Sohag",
                ],
                'process_steps' => [
                    'ar' => "تحديد عدد الأجهزة ومتطلبات البرامج المستخدمة\nتوريد وتجميع الأجهزة وفحص الأداء قبل التسليم\nتركيب الشبكة وربط الطابعات والنسخ الاحتياطي\nعقود صيانة دورية وزيارات طوارئ عند الحاجة",
                    'en' => "Assess team headcount and software workload\nProcure, assemble, and stress-test hardware before delivery\nDeploy office network, printers, and backup policies\nProvide scheduled preventive checks and rapid support",
                ],
                'cta_label' => [
                    'ar' => 'اطلب عرض سعر لتجهيز الأجهزة',
                    'en' => 'Request a Hardware Quote',
                ],
                'seo_title' => [
                    'ar' => 'توريد وصيانة الكمبيوتر والشبكات في سوهاج | تقنية',
                    'en' => 'IT Hardware & Network Solutions | Tiqnia',
                ],
                'seo_description' => [
                    'ar' => 'بيع وصيانة أجهزة الكمبيوتر واللابتوب وتجهيز الشبكات للشركات والأفراد في طهطا وسوهاج.',
                    'en' => 'Desktop, laptop, and structured office network supply and maintenance in Tahta, Sohag.',
                ],
            ],
            [
                'slug' => 'cameras',
                'icon' => 'videocam',
                'sort_order' => 20,
                'title' => [
                    'ar' => 'أنظمة كاميرات المراقبة (CCTV)',
                    'en' => 'CCTV Surveillance Systems',
                ],
                'short_description' => [
                    'ar' => 'تصميم وتركيب شبكات كاميرات المراقبة عالية الدقة (IP & HD) مع رؤية ليلية ومشاهدة حية عبر الهاتف.',
                    'en' => 'Engineering and installation of HD & IP surveillance camera networks with night vision and secure mobile viewing.',
                ],
                'full_description' => [
                    'ar' => 'نصمم وننفذ منظومات مراقبة متكاملة للمحلات والمخازن والمصانع والعيادات والمنازل، بدايةً من معاينة الزوايا الميتة واختيار الكاميرات المناسبة للظروف الداخلية أو الخارجية حتى ضبط البث الآمن على الموبايل.',
                    'en' => 'We design and install complete camera networks for stores, warehouses, factories, clinics, and homes — starting from blind-spot surveys to indoor/outdoor camera mounting and mobile access.',
                ],
                'features' => [
                    'ar' => "كاميرات داخلية وخارجية مقاومة للعوامل الجوية\nدقة تصوير HD و4K مع رؤية ليلية واضحة\nربط آمن بالهاتف لمتابعة البث المباشر والتسجيلات\nتسجيل مستمر بأقراص مراقبة مخصصة (NVR/DVR)\nتنبيهات ذكية عند اكتشاف الحركة",
                    'en' => "Weatherproof outdoor and discreet indoor cameras\nHD & 4K imaging with crisp infrared night vision\nEncrypted mobile app live view and playback\nDedicated surveillance-grade NVR/DVR recording\nSmart motion-detection alerts",
                ],
                'benefits' => [
                    'ar' => "متابعة منشأتك على مدار الساعة من أي مكان\nتوثيق واضح للحركة عند المداخل والخزينة والمخازن\nتمديدات نظيفة ومحمية تضمن استقرار التشغيل",
                    'en' => "Monitor your facility 24/7 from anywhere\nReliable footage across entrances, cashiers, and storage\nClean protected cabling built for long-term stability",
                ],
                'process_steps' => [
                    'ar' => "معاينة الموقع وتحديد نقاط التغطية وزوايا الرؤية\nترشيح عدد الكاميرات وسعة التخزين المطلوبة\nالتركيب والتمديد والربط على الشاشات والموبايل\nاختبار التسجيل والتدريب على استخراج المقاطع",
                    'en' => "On-site survey to map blind spots and lighting\nSpecify optimal camera count and storage retention\nClean mounting, cabling, and NVR configuration\nVerify mobile alerts and train staff on playback",
                ],
                'cta_label' => [
                    'ar' => 'احجز معاينة مجانية للكاميرات',
                    'en' => 'Book a Free CCTV Survey',
                ],
                'seo_title' => [
                    'ar' => 'تركيب وصيانة كاميرات المراقبة في طهطا وسوهاج | تقنية',
                    'en' => 'CCTV Camera Installation & Support | Tiqnia',
                ],
                'seo_description' => [
                    'ar' => 'توريد وتركيب كاميرات مراقبة 4K وIP مع ربط الموبايل وصيانة دورية في طهطا وسوهاج.',
                    'en' => 'Professional HD and 4K IP CCTV surveillance installations with remote mobile access.',
                ],
            ],
            [
                'slug' => 'fire-alarm',
                'icon' => 'local_fire_department',
                'sort_order' => 30,
                'title' => [
                    'ar' => 'أنظمة إنذار الحريق والحماية والسلامة',
                    'en' => 'Fire Alarm & Life Safety Systems',
                ],
                'short_description' => [
                    'ar' => 'توريد وتركيب لوحات إنذار الحريق وكواشف الدخان والحرارة لتأمين المباني الإدارية والتجارية والمصانع.',
                    'en' => 'Certified fire alarm control panels, smoke and heat detectors, and safety equipment protecting commercial and industrial sites.',
                ],
                'full_description' => [
                    'ar' => 'نساعد أصحاب المنشآت الطبية والتجارية والإدارية والمصانع على حماية الأرواح والممتلكات عبر تصميم وتركيب منظومات الإنذار المبكر للحريق وفحصها الدوري وفق معايير السلامة المعتمدة.',
                    'en' => 'We help commercial buildings, clinics, warehouses, and factories protect lives and assets with early-detection fire alarm networks, manual call points, and scheduled safety inspections.',
                ],
                'features' => [
                    'ar' => "كواشف دخان وحرارة ذكية وعنونة دقيقة للمناطق\nلوحات تحكم مركزية متعددة المناطق (Conventional & Addressable)\nأجراس وكواسر زجاجية وإشارات ضوئية للطوارئ\nمراجعة اشتراطات السلامة وطفايات الحريق المعتمدة\nصيانة واختبار دوري للحساسات والبطاريات",
                    'en' => "Smoke, heat, and multi-sensor fire detectors\nConventional and addressable central control panels\nEmergency sirens, strobe beacons, and break-glass call points\nCompliance readiness and certified fire extinguishers\nPeriodic detector and backup-battery testing",
                ],
                'benefits' => [
                    'ar' => "اكتشاف مبكر يحد من المخاطر والخسائر المادية\nاستيفاء متطلبات التراخيص والدفاع المدني للمنشآت\nتشغيل احتياطي مستمر بالبطاريات عند انقطاع الكهرباء",
                    'en' => "Early warning that minimizes risk to life and inventory\nSupports facility licensing and civil-defense compliance\nBattery-backed operation even during power outages",
                ],
                'process_steps' => [
                    'ar' => "مراجعة المخطط المعماري وتوزيع نقاط الكشف\nاختيار اللوحة والحساسات وكابلات مقاومة للحريق\nالتركيب والبرمجة وتجربة سيناريو الإنذار\nتسليم مخطط المناطق وجدول الفحص الدوري",
                    'en' => "Inspect floor plan and hazard zones\nSelect certified panels, sensors, and fire-rated cabling\nInstall, wire, and run full alarm simulation tests\nHand over zone map and maintenance schedule",
                ],
                'cta_label' => [
                    'ar' => 'اطلب دراسة سلامة لمنشأتك',
                    'en' => 'Request a Safety Assessment',
                ],
                'seo_title' => [
                    'ar' => 'أنظمة إنذار الحريق والسلامة المهنية في سوهاج | تقنية',
                    'en' => 'Fire Alarm & Life Safety Systems | Tiqnia',
                ],
                'seo_description' => [
                    'ar' => 'تصميم وتركيب وصيانة لوحات وحساسات إنذار الحريق المعتمدة للمنشآت في سوهاج ومصر.',
                    'en' => 'Reliable fire detection panels, smoke sensors, and compliance-ready installations.',
                ],
            ],
            [
                'slug' => 'software',
                'icon' => 'code',
                'sort_order' => 40,
                'title' => [
                    'ar' => 'تطوير البرمجيات والمواقع الإلكترونية',
                    'en' => 'Custom Software & Web Development',
                ],
                'short_description' => [
                    'ar' => 'بناء المواقع التعريفية والمتاجر الإلكترونية وبرامج الحسابات والمخزون المصممة خصيصاً لإدارة نشاطك.',
                    'en' => 'Bespoke corporate websites, e-commerce stores, and tailored accounting/inventory software built around your operations.',
                ],
                'full_description' => [
                    'ar' => 'نطوّر مواقع إلكترونية سريعة وثنائية اللغة متوافقة مع الجوال ومحركات البحث، بالإضافة إلى أنظمة محاسبية وإدارية مخصصة لإدارة الفواتير والمخازن ونقاط البيع والتقارير المالية بدقة.',
                    'en' => 'We build fast, mobile-first bilingual websites and custom accounting/ERP web applications tailored to invoicing, warehouse tracking, POS integration, and actionable reporting.',
                ],
                'features' => [
                    'ar' => "مواقع شركات احترافية ثنائية اللغة (عربي RTL / إنجليزي LTR)\nمتاجر إلكترونية متكاملة لإدارة المنتجات والطلبات\nأنظمة محاسبة ومخازن وفواتير مخصصة لأنشطة التجزئة والجملة\nلوحات تحكم سهلة لتحديث المحتوى بدون برمجة\nتهيئة تقنية كاملة لمحركات البحث والأمان",
                    'en' => "Bilingual corporate platforms (Arabic RTL & English LTR)\nComplete e-commerce storefronts with order tracking\nTailored accounting, inventory, and invoicing software\nIntuitive admin CMS panels with zero-code updates\nTechnical SEO, performance, and security hardening",
                ],
                'benefits' => [
                    'ar' => "أتمتة المبيعات والمخزون وتقليل الأخطاء اليدوية\nظهور قوي وموثوق لعلامتك أمام عملائك على الإنترنت\nملكية كاملة لبياناتك مع قابلية التطوير المستقبلي",
                    'en' => "Automate billing and stock control while cutting errors\nElevate brand credibility online for mobile visitors\nFull ownership of your data with room to scale",
                ],
                'process_steps' => [
                    'ar' => "تحليل دورة العمل والمتطلبات والواجهات المطلوبة\nتصميم تجربة الاستخدام وهيكل البيانات\nالبرمجة والربط والاختبار الفعلي للسرعة والأمان\nالإطلاق والتدريب وتقديم الدعم والتحديثات",
                    'en' => "Analyze operational workflow and key screens\nDesign UI architecture and relational data model\nBuild, secure, and run automated & user testing\nLaunch with team training and ongoing maintenance",
                ],
                'cta_label' => [
                    'ar' => 'ناقش مشروعك البرمجي معنا',
                    'en' => 'Discuss Your Software Project',
                ],
                'seo_title' => [
                    'ar' => 'تصميم مواقع وبرامج محاسبة وإدارة مخصصة | تقنية',
                    'en' => 'Custom Software & Web Development | Tiqnia',
                ],
                'seo_description' => [
                    'ar' => 'تطوير مواقع الشركات والمتاجر الإلكترونية وبرامج الحسابات والمخزون في سوهاج ومصر.',
                    'en' => 'Bilingual corporate web development, e-commerce, and custom accounting software.',
                ],
            ],
            [
                'slug' => 'social-media',
                'icon' => 'campaign',
                'sort_order' => 50,
                'title' => [
                    'ar' => 'التسويق الرقمي وإدارة المنصات',
                    'en' => 'Digital Marketing & Social Media Management',
                ],
                'short_description' => [
                    'ar' => 'إدارة حسابات التواصل الاجتماعي، صناعة المحتوى الإبداعي، وتنفيذ الحملات الإعلانية الممولة لزيادة المبيعات.',
                    'en' => 'Professional social channel management, branded visual content creation, and ROI-focused paid advertising campaigns.',
                ],
                'full_description' => [
                    'ar' => 'نساعد المتاجر والشركات والمراكز الطبية على بناء حضور رقمي منتظم يجذب العملاء المستهدفين عبر خطة محتوى شهرية وتصميمات متناسقة وإدارة دقيقة للحملات الإعلانية المدفوعة.',
                    'en' => 'We help businesses build a consistent digital presence that attracts local buyers through monthly content calendars, cohesive visual creatives, and data-backed paid social campaigns.',
                ],
                'features' => [
                    'ar' => "إدارة متكاملة لصفحات فيسبوك وإنستغرام وتيك توك\nتصميم بوسترات وهوية بصرية موحدة للمنشورات\nكتابة محتوى تسويقي جذاب باللهجة المناسبة لجمهورك\nتخطيط وإدارة الإعلانات الممولة واستهداف المناطق\nتقارير أداء شهرية واضحة بالأرقام والنتائج",
                    'en' => "Complete management across Facebook, Instagram & TikTok\nCohesive graphic design and branded post templates\nEngaging Arabic and English conversion copywriting\nGeo-targeted paid ad campaigns and budget optimization\nTransparent monthly analytics and ROI reporting",
                ],
                'benefits' => [
                    'ar' => "زيادة التفاعل واستفسارات العملاء الجدد\nحضور احترافي يعكس جودة خدماتك ومنتجاتك\nاستثمار إعلاني موجه بدون هدر للميزانية",
                    'en' => "Increase qualified local inquiries and brand reach\nMaintain a reliable, polished brand voice every week\nFocus ad spend on audiences most likely to convert",
                ],
                'process_steps' => [
                    'ar' => "دراسة النشاط والمنافسين والجمهور المستهدف\nإعداد خطة المحتوى والتصميمات الشهرية\nنشر منتظم وإطلاق الحملات الإعلانية ومراقبتها\nتقييم النتائج شهرياً وتحسين الاستهداف",
                    'en' => "Audit your market, audience, and competitors\nProduce monthly creative calendar and ad assets\nPublish consistently and monitor campaign performance\nReview analytics monthly to refine targeting",
                ],
                'cta_label' => [
                    'ar' => 'اطلب خطة تسويق لنشاطك',
                    'en' => 'Request a Marketing Plan',
                ],
                'seo_title' => [
                    'ar' => 'إدارة صفحات السوشيال ميديا والتسويق الرقمي | تقنية',
                    'en' => 'Social Media & Digital Marketing | Tiqnia',
                ],
                'seo_description' => [
                    'ar' => 'خدمات إدارة حسابات التواصل الاجتماعي وتصميم المحتوى والحملات الإعلانية الممولة.',
                    'en' => 'Social media management, creative design, and targeted digital advertising.',
                ],
            ],
        ];

        $map = [];

        foreach ($services as $data) {
            $service = Service::query()->updateOrCreate(
                ['slug' => $data['slug']],
                [...$data, 'is_published' => true],
            );

            $map[$data['slug']] = $service;
        }

        return $map;
    }

    /**
     * @return array<string, ProjectCategory>
     */
    private function seedCategories(): array
    {
        $categories = [
            [
                'slug' => 'security-cameras',
                'placeholder_icon' => 'videocam',
                'name' => ['ar' => 'أنظمة أمن ومراقبة', 'en' => 'Security & CCTV'],
                'sort_order' => 10,
            ],
            [
                'slug' => 'hardware-maintenance',
                'placeholder_icon' => 'computer',
                'name' => ['ar' => 'الأجهزة والشبكات', 'en' => 'Hardware & Networks'],
                'sort_order' => 20,
            ],
            [
                'slug' => 'fire-safety',
                'placeholder_icon' => 'local_fire_department',
                'name' => ['ar' => 'أنظمة السلامة والحريق', 'en' => 'Fire & Safety'],
                'sort_order' => 30,
            ],
            [
                'slug' => 'software-web',
                'placeholder_icon' => 'code',
                'name' => ['ar' => 'البرمجيات والمواقع', 'en' => 'Software & Web'],
                'sort_order' => 40,
            ],
            [
                'slug' => 'digital-marketing',
                'placeholder_icon' => 'campaign',
                'name' => ['ar' => 'التسويق الرقمي', 'en' => 'Digital Marketing'],
                'sort_order' => 50,
            ],
        ];

        $map = [];

        foreach ($categories as $data) {
            $category = ProjectCategory::query()->updateOrCreate(
                ['slug' => $data['slug']],
                [...$data, 'is_active' => true],
            );

            $map[$data['slug']] = $category;
        }

        return $map;
    }

    /**
     * @param  array<string, Service>  $serviceMap
     * @param  array<string, ProjectCategory>  $categoryMap
     */
    private function seedProjects(array $serviceMap, array $categoryMap): void
    {
        $projects = [
            [
                'slug' => 'retail-cctv-network',
                'category_slug' => 'security-cameras',
                'service_slug' => 'cameras',
                'image' => 'project-01-security-cameras-store.png',
                'sort_order' => 10,
                'is_featured' => true,
                'completed_year' => 2024,
                'location' => ['ar' => 'القاهرة / نموذج تجاري', 'en' => 'Cairo (Sample Reference)'],
                'title' => [
                    'ar' => 'نظام مراقبة 4K متكامل لمركز تجاري',
                    'en' => '4K Integrated CCTV Network for Retail Store',
                ],
                'summary' => [
                    'ar' => 'نموذج حل لتغطية صالة العرض والخزينة والمخازن بـ 12 كاميرا بدقة 4K مع مشاهدة حية من الهاتف.',
                    'en' => 'Representative 12-camera 4K surveillance setup covering showroom aisles, point-of-sale counters, and stockrooms.',
                ],
                'challenge' => [
                    'ar' => 'تعدد المداخل والممرات مع الحاجة لمراقبة حية فائقة الوضوح لمنطقة المحاسبة والمخزن وتجنب المناطق الميتة.',
                    'en' => 'Multiple entrances and blind-spot aisles required clear high-detail footage at cashiers plus instant remote oversight.',
                ],
                'solution' => [
                    'ar' => 'توزيع مدروس لـ 12 كاميرا داخلية وخارجية بدقة 4K متصلة بجهاز NVR وتخزين يكفي 30 يوماً مع ربط التطبيق بالهاتف.',
                    'en' => 'Engineered placement of 12 indoor/outdoor 4K cameras linked to a dedicated NVR with 30-day retention and encrypted mobile viewing.',
                ],
                'results' => [
                    'ar' => 'تغطية بصرية كاملة لجميع النقاط الحيوية وإشعارات حركة فورية خارج أوقات العمل.',
                    'en' => '100% blind-spot elimination across key operational zones with after-hours motion notifications.',
                ],
            ],
            [
                'slug' => 'enterprise-pc-maintenance',
                'category_slug' => 'hardware-maintenance',
                'service_slug' => 'devices',
                'image' => 'project-02-computer-maintenance.png',
                'sort_order' => 20,
                'is_featured' => true,
                'completed_year' => 2024,
                'location' => ['ar' => 'الجيزة / نموذج شركات', 'en' => 'Giza (Sample Reference)'],
                'title' => [
                    'ar' => 'صيانة وتحديث 40 محطة عمل مكتبية',
                    'en' => 'Comprehensive Maintenance & Upgrade for 40 Workstations',
                ],
                'summary' => [
                    'ar' => 'نموذج مشروع لصيانة وترقية 40 جهاز كمبيوتر شبكي مع تحسين وحدات التخزين وتأمين النسخ الاحتياطي.',
                    'en' => 'Representative fleet maintenance, SSD upgrades, and thermal servicing across 40 office desktop systems.',
                ],
                'challenge' => [
                    'ar' => 'بطء ملحوظ في أداء أجهزة الموظفين وتكرار التوقف المفاجئ أثناء ساعات الذروة اليومية.',
                    'en' => 'Aging hard drives and dust buildup caused frequent slowdowns and unexpected workstation freezes during business hours.',
                ],
                'solution' => [
                    'ar' => 'فحص شامل للأجهزة، ترقية الأقراص إلى SSD والذاكرة، تنظيم الكابلات وتحديث الأنظمة وتطبيق خطة وقاية ربع سنوية.',
                    'en' => 'Audited every endpoint, migrated storage to NVMe/SSD, serviced cooling units, and standardized OS images and backup schedules.',
                ],
                'results' => [
                    'ar' => 'تسريع إقلاع الأجهزة ورفع إنتاجية العمل اليومي بنسبة تصل إلى 60% وتقليل الأعطال.',
                    'en' => 'Significantly faster boot and app response times — boosting team throughput by up to 60% with minimal downtime.',
                ],
            ],
            [
                'slug' => 'office-fire-alarm-system',
                'category_slug' => 'fire-safety',
                'service_slug' => 'fire-alarm',
                'image' => 'project-03-fire-alarm-system.png',
                'sort_order' => 30,
                'is_featured' => false,
                'completed_year' => 2024,
                'location' => ['ar' => 'مدينة نصر / نموذج إداري', 'en' => 'Nasr City (Sample Reference)'],
                'title' => [
                    'ar' => 'منظومة إنذار حريق معنونة لمبنى إداري 5 طوابق',
                    'en' => '5-Floor Addressable Fire Alarm System for Office Building',
                ],
                'summary' => [
                    'ar' => 'نموذج تصميم وتركيب لوحة إنذار مبكر مع حساسات دخان وحرارة موزعة على 5 طوابق إدارية.',
                    'en' => 'Representative multi-floor early fire detection system using smoke, heat sensors, and compliant emergency strobes.',
                ],
                'challenge' => [
                    'ar' => 'ضرورة تغطية مبنى متعدد الطوابق بكواشف سريعة الاستجابة تميّز مكان التنبيه بدقة دون إنذارات كاذبة.',
                    'en' => 'A 5-story administrative facility needed accurate zone-by-zone fire detection with minimal false alarms.',
                ],
                'solution' => [
                    'ar' => 'تركيب لوحة تحكم معنونة مع حساسات دخان وحرارة وكواسر يدوية وكابلات مقاومة للحريق مع اختبار شامل للبطاريات الاحتياطية.',
                    'en' => 'Installed an addressable control panel, zone-labeled smoke/heat detectors, break-glass stations, and backup power testing.',
                ],
                'results' => [
                    'ar' => 'استعداد كامل لاشتراطات السلامة المهنية وتحديد فوري لأي بلاغ عبر لوحة المراقبة المركزية.',
                    'en' => 'Ready for safety compliance checks with pinpoint floor/room fault and alarm visibility.',
                ],
            ],
            [
                'slug' => 'custom-accounting-erp',
                'category_slug' => 'software-web',
                'service_slug' => 'software',
                'image' => 'project-04-accounting-software.png',
                'sort_order' => 40,
                'is_featured' => true,
                'completed_year' => 2024,
                'location' => ['ar' => 'القاهرة / نموذج برمجي', 'en' => 'Cairo (Sample Reference)'],
                'title' => [
                    'ar' => 'منظومة محاسبية ومخزنية مخصصة للشركات',
                    'en' => 'Custom Accounting, Billing & Inventory Web Application',
                ],
                'summary' => [
                    'ar' => 'نموذج نظام برمجي لإدارة الفواتير، المشتريات، جرد المخازن، وتقارير الأرباح الفورية.',
                    'en' => 'Representative tailored ERP module automating sales invoices, multi-warehouse stock alerts, and daily profit tracking.',
                ],
                'challenge' => [
                    'ar' => 'الاعتماد على دفاتر ورقية وملفات متفرقة أدى لصعوبة مطابقة الأرصدة وحساب المبيعات اليومية بدقة.',
                    'en' => 'Manual spreadsheets across billing and inventory led to stock discrepancies and slow end-of-day reconciliation.',
                ],
                'solution' => [
                    'ar' => 'تطوير نظام ويب سريع بواجهة عربية سهلة يدعم صلاحيات المستخدمين، طباعة الفواتير، وتنبيهات الحد الأدنى للمخزون.',
                    'en' => 'Built a clean Arabic/English web system with role-based permissions, thermal/A4 invoice printing, and low-stock triggers.',
                ],
                'results' => [
                    'ar' => 'تنظيم الدورة المالية والمخزنية وتقليص وقت الجرد وإعداد التقارير اليومية بنسبة 70%.',
                    'en' => 'Streamlined finance workflows and cut daily inventory and reporting time by 70%.',
                ],
            ],
            [
                'slug' => 'corporate-bilingual-website',
                'category_slug' => 'software-web',
                'service_slug' => 'software',
                'image' => 'project-05-website-development.png',
                'sort_order' => 50,
                'is_featured' => false,
                'completed_year' => 2024,
                'location' => ['ar' => 'القاهرة / نموذج ويب', 'en' => 'Cairo (Sample Reference)'],
                'title' => [
                    'ar' => 'بوابة إلكترونية تعريفية متوافقة مع محركات البحث',
                    'en' => 'High-Speed SEO-Optimized Corporate Web Platform',
                ],
                'summary' => [
                    'ar' => 'نموذج موقع شركات ثنائي اللغة بتصميم متجاوب مع الهاتف ولوحة إدارة سهلة لصفحات الخدمات والأعمال.',
                    'en' => 'Representative fast-loading bilingual business website engineered for search discoverability and mobile conversion.',
                ],
                'challenge' => [
                    'ar' => 'غياب واجهة رقمية موحدة تعرض خدمات الشركة وتسهّل على الزوار التواصل وطلب المعاينات من الموبايل.',
                    'en' => 'Prospects struggled to browse detailed offerings or submit quote inquiries effortlessly from smartphones.',
                ],
                'solution' => [
                    'ar' => 'بناء موقع متجاوب يراعي سرعة التحميل، دعم RTL/LTR، بيانات SEO المنظمة، وربط مباشر بالهاتف وواتساب.',
                    'en' => 'Developed a responsive Arabic RTL + English LTR platform with structured SEO schema and one-tap call/WhatsApp actions.',
                ],
                'results' => [
                    'ar' => 'تجربة تصفح سريعة على الجوال ورفع معدل الاستفسارات الرقمية خلال الأشهر الأولى من الإطلاق.',
                    'en' => 'Smooth sub-second mobile page loads driving steady organic search visibility and inbound requests.',
                ],
            ],
            [
                'slug' => 'brand-social-growth-campaign',
                'category_slug' => 'digital-marketing',
                'service_slug' => 'social-media',
                'image' => 'project-06-social-media-campaign.png',
                'sort_order' => 60,
                'is_featured' => false,
                'completed_year' => 2024,
                'location' => ['ar' => 'المعادي / نموذج تسويق', 'en' => 'Maadi (Sample Reference)'],
                'title' => [
                    'ar' => 'حملة تسويق رقمي وبناء حضور منصات التواصل',
                    'en' => 'Targeted Social Media Growth & Lead Generation Campaign',
                ],
                'summary' => [
                    'ar' => 'نموذج خطة إدارة حسابات وتصميم محتوى بصري وحملات إعلانية ممولة لتنشيط المبيعات المحلية.',
                    'en' => 'Representative multi-channel content calendar and geo-targeted ad execution boosting customer inquiries.',
                ],
                'challenge' => [
                    'ar' => 'ضعف التفاعل على صفحات النشاط التجاري وعدم استقرار رسائل الهوية أو جدولة النشر.',
                    'en' => 'Inconsistent posting and broad ad targeting resulted in low engagement and rising cost per lead.',
                ],
                'solution' => [
                    'ar' => 'توحيد الهوية البصرية للمنشورات، إنتاج محتوى تعريفي وعروض أسبوعية، وضبط الاستهداف الجغرافي للحملات الممولة.',
                    'en' => 'Standardized branded templates, built a consistent weekly content cadence, and tightened local audience ad targeting.',
                ],
                'results' => [
                    'ar' => 'نمو ملحوظ في الوصول المحلي وزيادة استفسارات الطلبات الواردة عبر الرسائل.',
                    'en' => 'Substantial lift in local brand impressions and qualified direct-message sales inquiries.',
                ],
            ],
            [
                'slug' => 'villa-nightvision-security',
                'category_slug' => 'security-cameras',
                'service_slug' => 'cameras',
                'image' => 'project-07-villa-security-system.png',
                'sort_order' => 70,
                'is_featured' => false,
                'completed_year' => 2024,
                'location' => ['ar' => 'الشيخ زايد / نموذج سكني', 'en' => 'Sheikh Zayed (Sample Reference)'],
                'title' => [
                    'ar' => 'منظومة حماية ومراقبة ليلية متكاملة لفيلا سكنية',
                    'en' => 'Residential Night-Vision Perimeter Security System',
                ],
                'summary' => [
                    'ar' => 'نموذج تركيب 16 كاميرا مقاومة للعوامل الجوية برؤية ليلية ملونة وربط مباشر بتطبيق المالك.',
                    'en' => 'Representative 16-camera weatherproof residential installation featuring night vision and remote alerts.',
                ],
                'challenge' => [
                    'ar' => 'تأمين محيط واسع وحديقة ومداخل متعددة دون تشويه المظهر المعماري للمبنى السكني.',
                    'en' => 'Covering large garden perimeters and entry gates cleanly while respecting exterior aesthetics.',
                ],
                'solution' => [
                    'ar' => 'تمديد مسارات مخفية لكاميرات خارجية IP67 ذات مدى ليلي طويل مع جهاز تسجيل محمي وتنبيهات على الهاتف.',
                    'en' => 'Routed concealed conduits for IP67 weather-sealed night cameras paired with a locked NVR cabinet and mobile alerts.',
                ],
                'results' => [
                    'ar' => 'رؤية ليلية واضحة لكامل الأسوار والمداخل ومراقبة مريحة من أي مكان.',
                    'en' => 'Sharp nighttime perimeter visibility and effortless mobile monitoring when away from home.',
                ],
            ],
            [
                'slug' => 'workplace-laptop-deployment',
                'category_slug' => 'hardware-maintenance',
                'service_slug' => 'devices',
                'image' => 'project-08-laptop-deployment.png',
                'sort_order' => 80,
                'is_featured' => false,
                'completed_year' => 2024,
                'location' => ['ar' => 'القاهرة / نموذج توريد', 'en' => 'Cairo (Sample Reference)'],
                'title' => [
                    'ar' => 'توريد وتجهيز 30 جهاز لابتوب لبيئة العمل',
                    'en' => 'Enterprise Deployment of 30 Configured Business Laptops',
                ],
                'summary' => [
                    'ar' => 'نموذج توريد وإعداد موحد لـ 30 جهاز لابتوب مع تثبيت البرمجيات الأساسية والحماية والدعم الفني.',
                    'en' => 'Representative standardized procurement, software provisioning, and support package for 30 team laptops.',
                ],
                'challenge' => [
                    'ar' => 'حاجة فريق عمل متنقل لأجهزة متجانسة بمواصفات عملية وتجهيز سريع جاهز للتشغيل من اليوم الأول.',
                    'en' => 'An expanding sales and operations team needed uniform, ready-to-work laptops deployed within a tight deadline.',
                ],
                'solution' => [
                    'ar' => 'توريد 30 جهازاً بمواصفات معالج وذاكرة متوازنة، تفعيل البرامج المكتبية ومضاد الفيروسات، وتسليم دليل الصيانة.',
                    'en' => 'Supplied 30 tested business laptops pre-loaded with office tools, endpoint security, and warranty documentation.',
                ],
                'results' => [
                    'ar' => 'جاهزية فورية للفريق وتقليل تكاليف الصيانة بتوحيد الموديلات وقطع الغيار.',
                    'en' => 'Zero onboarding delay for employees and simplified future maintenance through hardware standardization.',
                ],
            ],
            [
                'slug' => 'industrial-plant-surveillance',
                'category_slug' => 'security-cameras',
                'service_slug' => 'cameras',
                'image' => 'project-09-factory-security.png',
                'sort_order' => 90,
                'is_featured' => false,
                'completed_year' => 2024,
                'location' => ['ar' => 'العاشر من رمضان / نموذج صناعي', 'en' => '10th of Ramadan (Sample Reference)'],
                'title' => [
                    'ar' => 'منظومة مراقبة صناعية وتحكم دخول لمصنع (5000 م²)',
                    'en' => 'Industrial Plant CCTV & Access Control Network (5,000 m²)',
                ],
                'summary' => [
                    'ar' => 'نموذج شبكة مراقبة صناعية تضم 40 كاميرا لخطوط الإنتاج وبوابات التحميل مع نظام تحكم بالدخول.',
                    'en' => 'Representative 40-camera industrial IP backbone covering production floors, loading bays, and staff entry gates.',
                ],
                'challenge' => [
                    'ar' => 'مسافات تمديد طويلة وبيئة تشغيل تحتوي على غبار واهتزازات تتطلب كابلات وأجهزة شبكات صناعية متينة.',
                    'en' => 'Long cable runs and dusty factory bays demanded shielded cabling, PoE switches, and rugged camera enclosures.',
                ],
                'solution' => [
                    'ar' => 'ربط عنابر الإنتاج بالألياف الضوئية وسويتشات PoE مخصصة لـ 40 كاميرا صناعية متصلة بغرفة تحكم مركزية.',
                    'en' => 'Interconnected plant zones via fiber links and managed PoE switches feeding 40 rugged IP cameras to a central control room.',
                ],
                'results' => [
                    'ar' => 'إشراف مستمر على خطوط الإنتاج وحركة الشحن وتوثيق كامل لحركة البوابات.',
                    'en' => 'Continuous visibility over manufacturing workflows, loading docks, and entry logs.',
                ],
            ],
            [
                'slug' => 'retail-ecommerce-storefront',
                'category_slug' => 'software-web',
                'service_slug' => 'software',
                'image' => 'project-10-ecommerce-website.png',
                'sort_order' => 100,
                'is_featured' => false,
                'completed_year' => 2024,
                'location' => ['ar' => 'القاهرة / نموذج تجارة إلكترونية', 'en' => 'Cairo (Sample Reference)'],
                'title' => [
                    'ar' => 'منصة متجر إلكتروني متكامل وإدارة طلبات وشحن',
                    'en' => 'Complete E-Commerce Storefront & Order Fulfillment Platform',
                ],
                'summary' => [
                    'ar' => 'نموذج متجر إلكتروني لعرض المنتجات وتصنيف المقاسات مع سلة مشتريات سلسة وتتبع حالة الشحن.',
                    'en' => 'Representative retail e-commerce web application supporting product variants, mobile checkout, and order tracking.',
                ],
                'challenge' => [
                    'ar' => 'صعوبة استلام وتنظيم الطلبات الواردة عبر الرسائل وتكرار أخطاء المقاسات والألوان عند الشحن.',
                    'en' => 'Processing chat orders manually led to sizing mix-ups and delayed shipment confirmations.',
                ],
                'solution' => [
                    'ar' => 'تطوير متجر متوافق مع الموبايل يتيح للعميل اختيار المقاس واللون وإتمام الطلب مع لوحة إدارة لمتابعة الشحنات.',
                    'en' => 'Built a mobile-friendly store with structured variant selection, automated order codes, and admin fulfillment status updates.',
                ],
                'results' => [
                    'ar' => 'تسريع معالجة الطلبات وتقديم تجربة تسوق موثوقة تدعم أكثر من 100 طلب شهرياً.',
                    'en' => 'Faster order turnaround and a dependable shopping flow engineered to scale past 100+ monthly orders.',
                ],
            ],
        ];

        foreach ($projects as $item) {
            $category = $categoryMap[$item['category_slug']];
            $service = $serviceMap[$item['service_slug']] ?? null;

            $project = Project::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'project_category_id' => $category->id,
                    'service_id' => $service?->id,
                    'title' => $item['title'],
                    'summary' => $item['summary'],
                    'challenge' => $item['challenge'],
                    'solution' => $item['solution'],
                    'results' => $item['results'],
                    'location' => $item['location'],
                    'completed_year' => $item['completed_year'],
                    'is_sample' => true,
                    'is_featured' => $item['is_featured'],
                    'is_published' => true,
                    'sort_order' => $item['sort_order'],
                ],
            );

            $imagePath = base_path('legacy/images/'.$item['image']);

            if ($project->getMedia('cover')->isEmpty() && is_file($imagePath)) {
                $project->addMedia($imagePath)
                    ->preservingOriginal()
                    ->toMediaCollection('cover');
            }
        }
    }

    /**
     * @param  array<string, Service>  $serviceMap
     */
    private function seedFaqs(array $serviceMap): void
    {
        $faqs = [
            [
                'sort_order' => 10,
                'service_id' => null,
                'question' => [
                    'ar' => 'هل توفرون معاينة ميدانية في طهطا ومراكز سوهاج قبل التركيب؟',
                    'en' => 'Do you provide on-site surveys in Tahta and Sohag before installation?',
                ],
                'answer' => [
                    'ar' => 'نعم، نقوم بمعاينة الموقع في طهطا وسوهاج والمراكز المجاورة لتحديد عدد الكاميرات أو نقاط الشبكة والإنذار بدقة قبل تقديم عرض السعر النهائي.',
                    'en' => 'Yes. Our engineering team conducts on-site surveys in Tahta, Sohag, and nearby districts to specify exact coverage and equipment needs before issuing a quote.',
                ],
            ],
            [
                'sort_order' => 20,
                'service_id' => null,
                'question' => [
                    'ar' => 'هل تشمل الأنظمة والأجهزة ضماناً ودعماً فنياً بعد التركيب؟',
                    'en' => 'Do installed hardware and security systems include a warranty and after-sales support?',
                ],
                'answer' => [
                    'ar' => 'جميع الأجهزة والكاميرات واللوحات التي نوردها أصلية ومشمولة بضمان معتمد، مع توفر فريقنا للدعم الفني والصيانة.',
                    'en' => 'All hardware, cameras, and fire panels we supply are genuine and covered by an official warranty plus local maintenance support.',
                ],
            ],
            [
                'sort_order' => 30,
                'service_id' => $serviceMap['cameras']->id ?? null,
                'question' => [
                    'ar' => 'هل يمكنني متابعة كاميرات المراقبة من الموبايل أثناء السفر؟',
                    'en' => 'Can I view my CCTV cameras remotely on my smartphone while traveling?',
                ],
                'answer' => [
                    'ar' => 'بالتأكيد، نقوم بضبط تطبيق المتابعة الآمن على هاتفك وأجهزة الكمبيوتر لتتمكن من المشاهدة الحية ومراجعة التسجيلات من أي مكان.',
                    'en' => 'Yes, we configure secure mobile and desktop apps so you can monitor live feeds and review recorded playback from anywhere.',
                ],
            ],
            [
                'sort_order' => 40,
                'service_id' => $serviceMap['devices']->id ?? null,
                'question' => [
                    'ar' => 'كم تستغرق صيانة أجهزة الكمبيوتر أو اللابتوب؟',
                    'en' => 'How long does desktop or laptop maintenance typically take?',
                ],
                'answer' => [
                    'ar' => 'يتم فحص معظم الأعطال وتحديد التكلفة خلال 24 إلى 48 ساعة، مع توفير حلول فورية للترقيات والأعطال الشائعة.',
                    'en' => 'Diagnostics and clear repair quotes are usually ready within 24–48 hours, with rapid turnaround for upgrades and common repairs.',
                ],
            ],
            [
                'sort_order' => 50,
                'service_id' => $serviceMap['fire-alarm']->id ?? null,
                'question' => [
                    'ar' => 'هل تعمل لوحات إنذار الحريق عند انقطاع التيار الكهربائي؟',
                    'en' => 'Do your fire alarm control panels keep operating during power outages?',
                ],
                'answer' => [
                    'ar' => 'نعم، تتضمن كل لوحة بطاريات احتياطية مدمجة وشاحناً تلقائياً لضمان استمرار عمل الحساسات والإنذار دون انقطاع.',
                    'en' => 'Yes, every panel includes dedicated backup batteries and automatic charging circuitry to stay operational during power cuts.',
                ],
            ],
            [
                'sort_order' => 60,
                'service_id' => $serviceMap['software']->id ?? null,
                'question' => [
                    'ar' => 'هل أستطيع تعديل محتوى الموقع أو متابعة البيانات بنفسي بعد التسليم؟',
                    'en' => 'Can my team edit website content and manage data independently after handover?',
                ],
                'answer' => [
                    'ar' => 'نعم، نسلمك لوحة تحكم واضحة باللغة العربية والإنجليزية تتيح تعديل الصفحات والخدمات والأعمال بسهولة، مع تدريب عملي لفريقك.',
                    'en' => 'Yes, every platform includes an intuitive bilingual admin dashboard so your team can update pages, services, and projects with no coding.',
                ],
            ],
        ];

        foreach ($faqs as $faq) {
            $existing = Faq::query()
                ->where('question->ar', $faq['question']['ar'])
                ->first();

            if ($existing !== null) {
                $existing->update([...$faq, 'is_published' => true]);
            } else {
                Faq::query()->create([...$faq, 'is_published' => true]);
            }
        }
    }
}
