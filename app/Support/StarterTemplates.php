<?php

namespace App\Support;

/**
 * Ready-made content to start from. Prices are 0 on purpose: only the owner
 * knows them, and a proposal without prices cannot be sent.
 */
class StarterTemplates
{
    /**
     * @return array<string, string> English names by key
     */
    public static function names(): array
    {
        return [
            'website' => 'Website',
            'web-application' => 'Web application',
            'maintenance' => 'Monthly maintenance',
        ];
    }

    /**
     * @return array{intro_message: string, sections: list<array<string, string>>, items: list<array<string, mixed>>}
     */
    public static function content(string $key, string $language): array
    {
        return self::all()[$key][$language];
    }

    private static function all(): array
    {
        return [
            'website' => [
                'en' => [
                    'intro_message' => 'Thank you for the opportunity. This proposal covers the design and development of your new website.',
                    'sections' => [
                        ['type' => 'overview', 'title' => 'Project overview', 'content' => 'A fast, mobile-friendly website that presents your business clearly and is easy to update.'],
                        ['type' => 'scope', 'title' => 'Scope of work', 'content' => "- Page structure and content plan\n- Responsive design\n- Development and content entry\n- Basic search engine setup\n- Launch"],
                        ['type' => 'timeline', 'title' => 'Timeline', 'content' => "- Week 1: structure and design\n- Weeks 2-3: development\n- Week 4: review and launch"],
                        ['type' => 'terms', 'title' => 'Terms', 'content' => "- 50% before the work starts and 50% on delivery\n- Two rounds of changes are included\n- Work outside this scope is quoted separately"],
                    ],
                    'items' => [
                        ['name' => 'Design', 'description' => 'Page structure and responsive design', 'quantity' => 1, 'unit_price' => 0],
                        ['name' => 'Development', 'description' => 'Building the pages and entering the content', 'quantity' => 1, 'unit_price' => 0],
                        ['name' => 'Testing and launch', 'description' => 'Checks on phones and browsers, then going live', 'quantity' => 1, 'unit_price' => 0],
                    ],
                ],
                'ar' => [
                    'intro_message' => 'شكرًا لإتاحة هذه الفرصة. يغطي هذا العرض تصميم وتطوير موقعكم الإلكتروني الجديد.',
                    'sections' => [
                        ['type' => 'overview', 'title' => 'نظرة عامة على المشروع', 'content' => 'موقع سريع ومتوافق مع الجوال، يعرض نشاطكم بوضوح ويسهل تحديثه.'],
                        ['type' => 'scope', 'title' => 'نطاق العمل', 'content' => "- هيكل الصفحات وخطة المحتوى\n- تصميم متجاوب\n- البرمجة وإدخال المحتوى\n- التهيئة الأساسية لمحركات البحث\n- الإطلاق"],
                        ['type' => 'timeline', 'title' => 'الجدول الزمني', 'content' => "- الأسبوع 1: الهيكل والتصميم\n- الأسبوعان 2 و3: البرمجة\n- الأسبوع 4: المراجعة والإطلاق"],
                        ['type' => 'terms', 'title' => 'الشروط', 'content' => "- 50% قبل بدء العمل و50% عند التسليم\n- يشمل العرض جولتي تعديل\n- يُسعّر أي عمل خارج هذا النطاق بشكل منفصل"],
                    ],
                    'items' => [
                        ['name' => 'التصميم', 'description' => 'هيكل الصفحات والتصميم المتجاوب', 'quantity' => 1, 'unit_price' => 0],
                        ['name' => 'البرمجة', 'description' => 'بناء الصفحات وإدخال المحتوى', 'quantity' => 1, 'unit_price' => 0],
                        ['name' => 'الاختبار والإطلاق', 'description' => 'الفحص على الجوال والمتصفحات ثم النشر', 'quantity' => 1, 'unit_price' => 0],
                    ],
                ],
            ],
            'web-application' => [
                'en' => [
                    'intro_message' => 'Thank you for sharing your requirements. This proposal describes how we will build your application step by step.',
                    'sections' => [
                        ['type' => 'overview', 'title' => 'Project overview', 'content' => 'A web application that supports your daily work, with accounts, permissions and reports.'],
                        ['type' => 'scope', 'title' => 'Scope of work', 'content' => "- Requirements and database design\n- User accounts and permissions\n- Main features and administration area\n- Reports\n- Testing and deployment"],
                        ['type' => 'deliverables', 'title' => 'Deliverables', 'content' => "- Working application\n- Source code\n- Short user guide"],
                        ['type' => 'timeline', 'title' => 'Timeline', 'content' => 'The work is delivered in stages. You review each stage before the next one starts.'],
                        ['type' => 'terms', 'title' => 'Terms', 'content' => "- 40% before the work starts, 30% at the midpoint and 30% on delivery\n- Errors reported within 30 days of delivery are fixed free of charge\n- New features are quoted separately"],
                    ],
                    'items' => [
                        ['name' => 'Analysis and design', 'description' => 'Requirements, screens and database design', 'quantity' => 1, 'unit_price' => 0],
                        ['name' => 'Development', 'description' => 'Main features, permissions and administration area', 'quantity' => 1, 'unit_price' => 0],
                        ['name' => 'Testing and deployment', 'description' => 'Automated and manual tests, then installation on the server', 'quantity' => 1, 'unit_price' => 0],
                    ],
                ],
                'ar' => [
                    'intro_message' => 'شكرًا لمشاركة متطلباتكم. يوضح هذا العرض كيف سنبني التطبيق خطوة بخطوة.',
                    'sections' => [
                        ['type' => 'overview', 'title' => 'نظرة عامة على المشروع', 'content' => 'تطبيق ويب يدعم عملكم اليومي، مع حسابات وصلاحيات وتقارير.'],
                        ['type' => 'scope', 'title' => 'نطاق العمل', 'content' => "- المتطلبات وتصميم قاعدة البيانات\n- حسابات المستخدمين والصلاحيات\n- الميزات الرئيسية ولوحة الإدارة\n- التقارير\n- الاختبار والنشر"],
                        ['type' => 'deliverables', 'title' => 'المخرجات', 'content' => "- تطبيق يعمل\n- الكود المصدري\n- دليل استخدام مختصر"],
                        ['type' => 'timeline', 'title' => 'الجدول الزمني', 'content' => 'يُسلَّم العمل على مراحل، وتراجعون كل مرحلة قبل بدء التالية.'],
                        ['type' => 'terms', 'title' => 'الشروط', 'content' => "- 40% قبل بدء العمل و30% في منتصفه و30% عند التسليم\n- إصلاح الأخطاء المبلغ عنها خلال 30 يومًا من التسليم مجانًا\n- تُسعّر الميزات الجديدة بشكل منفصل"],
                    ],
                    'items' => [
                        ['name' => 'التحليل والتصميم', 'description' => 'المتطلبات والشاشات وتصميم قاعدة البيانات', 'quantity' => 1, 'unit_price' => 0],
                        ['name' => 'البرمجة', 'description' => 'الميزات الرئيسية والصلاحيات ولوحة الإدارة', 'quantity' => 1, 'unit_price' => 0],
                        ['name' => 'الاختبار والنشر', 'description' => 'اختبارات آلية ويدوية ثم التثبيت على الخادم', 'quantity' => 1, 'unit_price' => 0],
                    ],
                ],
            ],
            'maintenance' => [
                'en' => [
                    'intro_message' => 'This proposal covers the ongoing care of your website or application.',
                    'sections' => [
                        ['type' => 'scope', 'title' => 'What is included', 'content' => "- Updates and security fixes\n- Backups\n- Monitoring\n- Small changes within the agreed hours\n- Monthly summary"],
                        ['type' => 'terms', 'title' => 'Terms', 'content' => "- Paid monthly in advance\n- Unused hours are not carried over\n- Either side can end the service with 30 days notice"],
                    ],
                    'items' => [
                        ['name' => 'Monthly maintenance', 'description' => 'Updates, backups, monitoring and small changes', 'quantity' => 1, 'unit_price' => 0],
                    ],
                ],
                'ar' => [
                    'intro_message' => 'يغطي هذا العرض العناية المستمرة بموقعكم أو تطبيقكم.',
                    'sections' => [
                        ['type' => 'scope', 'title' => 'ماذا تشمل الخدمة', 'content' => "- التحديثات والإصلاحات الأمنية\n- النسخ الاحتياطي\n- المراقبة\n- تعديلات صغيرة ضمن الساعات المتفق عليها\n- ملخص شهري"],
                        ['type' => 'terms', 'title' => 'الشروط', 'content' => "- الدفع شهريًا مقدمًا\n- لا تُرحّل الساعات غير المستخدمة\n- يمكن لأي طرف إنهاء الخدمة بإشعار مدته 30 يومًا"],
                    ],
                    'items' => [
                        ['name' => 'الصيانة الشهرية', 'description' => 'التحديثات والنسخ الاحتياطي والمراقبة والتعديلات الصغيرة', 'quantity' => 1, 'unit_price' => 0],
                    ],
                ],
            ],
        ];
    }
}
