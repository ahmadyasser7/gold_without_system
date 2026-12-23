<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * يزرع كل دول ISO 3166-1 (الدول الأعضاء بالأمم المتحدة + الكرسي الرسولي
 * (الفاتيكان) + دولة فلسطين ≈ 195 دولة) بجدول country_risk_ratings المشترك
 * بين كل الشركات (بدون workspace_id — راجع customer_risk_record_design_approved.md
 * وapp/Support/TenantTables.php).
 *
 * كل الدول تُزرع بـrisk_level=low افتراضيًا، ثم تُعلَّم صراحة الدول المدرجة
 * ضمن قائمتي FATF الرمادية (Increased Monitoring) والسوداء (Call for Action).
 *
 * ⚠️ تنبيه صيانة: قائمتا FATF أدناه تعكس أفضل معرفة متوفرة وقت كتابة هذا
 * السيدر (أوائل 2026 تقريبًا حسب معرفة النموذج الذي كتب الكود) — FATF تُحدّث
 * القوائم بكل اجتماع عام (فبراير/يونيو/أكتوبر تقريبًا)، فهي بالضرورة تحتاج
 * **مراجعة وتحديث يدوي دوري** مقابل الموقع الرسمي https://www.fatf-gafi.org
 * قبل الاعتماد عليها عمليًا. آخر مراجعة مسجَّلة لهذا الملف: عند إنشائه
 * (لا تُعتبر بيانات مُتحقَّق منها لحظيًا — إشارة استرشادية فقط، ليست حكمًا
 * قانونيًا نهائيًا).
 *
 * التشغيل: php artisan db:seed --class=CountryRiskRatingsSeeder
 * آمن لإعادة التشغيل (idempotent) عبر updateOrInsert بمفتاح country_code —
 * لا يمسح أي تعديل يدوي لاحق لعمود risk_level لو أعيد التشغيل...
 * ملاحظة: إعادة التشغيل تكتب فوق risk_level بالقيمة هنا، فلو عدّل مستخدم
 * تصنيف دولة يدويًا من الواجهة لاحقًا (مرحلة تالية) لا يُعاد تشغيل هذا
 * السيدر تلقائيًا بعدها.
 */
class CountryRiskRatingsSeeder extends Seeder
{
    /**
     * القائمة السوداء الحالية (Call for Action) — الأشد خطورة.
     */
    private const FATF_BLACKLIST = ['KP', 'IR', 'MM'];

    /**
     * القائمة الرمادية الحالية (Increased Monitoring).
     */
    private const FATF_GREYLIST = [
        'DZ', 'AO', 'BO', 'BG', 'BF', 'CM', 'CD', 'HT', 'KE', 'LA', 'LB', 'ML',
        'MC', 'MZ', 'NA', 'NP', 'NG', 'ZA', 'SS', 'SY', 'TZ', 'VE', 'VN', 'YE',
    ];

    public function run(): void
    {
        $countries = $this->countries();
        $now = now();

        $rows = collect($countries)->map(function (array $country) use ($now) {
            $riskLevel = 'low';
            $source = null;

            if (in_array($country['code'], self::FATF_BLACKLIST, true)) {
                $riskLevel = 'high';
                $source = 'FATF Call for Action (blacklist)';
            } elseif (in_array($country['code'], self::FATF_GREYLIST, true)) {
                $riskLevel = 'medium';
                $source = 'FATF Increased Monitoring (greylist)';
            }

            return [
                'country_code' => $country['code'],
                'country_name_ar' => $country['ar'],
                'country_name_en' => $country['en'],
                'risk_level' => $riskLevel,
                'source' => $source,
                'notes' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        foreach ($rows as $row) {
            DB::table('country_risk_ratings')->updateOrInsert(
                ['country_code' => $row['country_code']],
                collect($row)->except('country_code')->toArray() + ['created_at' => $now],
            );
        }

        $this->command?->info('country_risk_ratings: '.$rows->count().' دولة تمت زراعتها/تحديثها.');
    }

    /**
     * @return array<int, array{code: string, ar: string, en: string}>
     */
    private function countries(): array
    {
        return [
            // أفريقيا
            ['code' => 'DZ', 'ar' => 'الجزائر', 'en' => 'Algeria'],
            ['code' => 'AO', 'ar' => 'أنغولا', 'en' => 'Angola'],
            ['code' => 'BJ', 'ar' => 'بنن', 'en' => 'Benin'],
            ['code' => 'BW', 'ar' => 'بوتسوانا', 'en' => 'Botswana'],
            ['code' => 'BF', 'ar' => 'بوركينا فاسو', 'en' => 'Burkina Faso'],
            ['code' => 'BI', 'ar' => 'بوروندي', 'en' => 'Burundi'],
            ['code' => 'CV', 'ar' => 'الرأس الأخضر', 'en' => 'Cabo Verde'],
            ['code' => 'CM', 'ar' => 'الكاميرون', 'en' => 'Cameroon'],
            ['code' => 'CF', 'ar' => 'جمهورية أفريقيا الوسطى', 'en' => 'Central African Republic'],
            ['code' => 'TD', 'ar' => 'تشاد', 'en' => 'Chad'],
            ['code' => 'KM', 'ar' => 'جزر القمر', 'en' => 'Comoros'],
            ['code' => 'CG', 'ar' => 'الكونغو', 'en' => 'Congo'],
            ['code' => 'CD', 'ar' => 'جمهورية الكونغو الديمقراطية', 'en' => 'Congo (Democratic Republic of the)'],
            ['code' => 'CI', 'ar' => 'كوت ديفوار', 'en' => "Côte d'Ivoire"],
            ['code' => 'DJ', 'ar' => 'جيبوتي', 'en' => 'Djibouti'],
            ['code' => 'EG', 'ar' => 'مصر', 'en' => 'Egypt'],
            ['code' => 'GQ', 'ar' => 'غينيا الاستوائية', 'en' => 'Equatorial Guinea'],
            ['code' => 'ER', 'ar' => 'إريتريا', 'en' => 'Eritrea'],
            ['code' => 'SZ', 'ar' => 'إسواتيني', 'en' => 'Eswatini'],
            ['code' => 'ET', 'ar' => 'إثيوبيا', 'en' => 'Ethiopia'],
            ['code' => 'GA', 'ar' => 'الغابون', 'en' => 'Gabon'],
            ['code' => 'GM', 'ar' => 'غامبيا', 'en' => 'Gambia'],
            ['code' => 'GH', 'ar' => 'غانا', 'en' => 'Ghana'],
            ['code' => 'GN', 'ar' => 'غينيا', 'en' => 'Guinea'],
            ['code' => 'GW', 'ar' => 'غينيا بيساو', 'en' => 'Guinea-Bissau'],
            ['code' => 'KE', 'ar' => 'كينيا', 'en' => 'Kenya'],
            ['code' => 'LS', 'ar' => 'ليسوتو', 'en' => 'Lesotho'],
            ['code' => 'LR', 'ar' => 'ليبيريا', 'en' => 'Liberia'],
            ['code' => 'LY', 'ar' => 'ليبيا', 'en' => 'Libya'],
            ['code' => 'MG', 'ar' => 'مدغشقر', 'en' => 'Madagascar'],
            ['code' => 'MW', 'ar' => 'ملاوي', 'en' => 'Malawi'],
            ['code' => 'ML', 'ar' => 'مالي', 'en' => 'Mali'],
            ['code' => 'MR', 'ar' => 'موريتانيا', 'en' => 'Mauritania'],
            ['code' => 'MU', 'ar' => 'موريشيوس', 'en' => 'Mauritius'],
            ['code' => 'MA', 'ar' => 'المغرب', 'en' => 'Morocco'],
            ['code' => 'MZ', 'ar' => 'موزمبيق', 'en' => 'Mozambique'],
            ['code' => 'NA', 'ar' => 'ناميبيا', 'en' => 'Namibia'],
            ['code' => 'NE', 'ar' => 'النيجر', 'en' => 'Niger'],
            ['code' => 'NG', 'ar' => 'نيجيريا', 'en' => 'Nigeria'],
            ['code' => 'RW', 'ar' => 'رواندا', 'en' => 'Rwanda'],
            ['code' => 'ST', 'ar' => 'ساو تومي وبرينسيبي', 'en' => 'Sao Tome and Principe'],
            ['code' => 'SN', 'ar' => 'السنغال', 'en' => 'Senegal'],
            ['code' => 'SC', 'ar' => 'سيشل', 'en' => 'Seychelles'],
            ['code' => 'SL', 'ar' => 'سيراليون', 'en' => 'Sierra Leone'],
            ['code' => 'SO', 'ar' => 'الصومال', 'en' => 'Somalia'],
            ['code' => 'ZA', 'ar' => 'جنوب أفريقيا', 'en' => 'South Africa'],
            ['code' => 'SS', 'ar' => 'جنوب السودان', 'en' => 'South Sudan'],
            ['code' => 'SD', 'ar' => 'السودان', 'en' => 'Sudan'],
            ['code' => 'TZ', 'ar' => 'تنزانيا', 'en' => 'Tanzania'],
            ['code' => 'TG', 'ar' => 'توغو', 'en' => 'Togo'],
            ['code' => 'TN', 'ar' => 'تونس', 'en' => 'Tunisia'],
            ['code' => 'UG', 'ar' => 'أوغندا', 'en' => 'Uganda'],
            ['code' => 'ZM', 'ar' => 'زامبيا', 'en' => 'Zambia'],
            ['code' => 'ZW', 'ar' => 'زيمبابوي', 'en' => 'Zimbabwe'],

            // الأمريكتان
            ['code' => 'AG', 'ar' => 'أنتيغوا وباربودا', 'en' => 'Antigua and Barbuda'],
            ['code' => 'AR', 'ar' => 'الأرجنتين', 'en' => 'Argentina'],
            ['code' => 'BS', 'ar' => 'باهاماس', 'en' => 'Bahamas'],
            ['code' => 'BB', 'ar' => 'بربادوس', 'en' => 'Barbados'],
            ['code' => 'BZ', 'ar' => 'بليز', 'en' => 'Belize'],
            ['code' => 'BO', 'ar' => 'بوليفيا', 'en' => 'Bolivia'],
            ['code' => 'BR', 'ar' => 'البرازيل', 'en' => 'Brazil'],
            ['code' => 'CA', 'ar' => 'كندا', 'en' => 'Canada'],
            ['code' => 'CL', 'ar' => 'تشيلي', 'en' => 'Chile'],
            ['code' => 'CO', 'ar' => 'كولومبيا', 'en' => 'Colombia'],
            ['code' => 'CR', 'ar' => 'كوستاريكا', 'en' => 'Costa Rica'],
            ['code' => 'CU', 'ar' => 'كوبا', 'en' => 'Cuba'],
            ['code' => 'DM', 'ar' => 'دومينيكا', 'en' => 'Dominica'],
            ['code' => 'DO', 'ar' => 'جمهورية الدومينيكان', 'en' => 'Dominican Republic'],
            ['code' => 'EC', 'ar' => 'الإكوادور', 'en' => 'Ecuador'],
            ['code' => 'SV', 'ar' => 'السلفادور', 'en' => 'El Salvador'],
            ['code' => 'GD', 'ar' => 'غرينادا', 'en' => 'Grenada'],
            ['code' => 'GT', 'ar' => 'غواتيمالا', 'en' => 'Guatemala'],
            ['code' => 'GY', 'ar' => 'غيانا', 'en' => 'Guyana'],
            ['code' => 'HT', 'ar' => 'هايتي', 'en' => 'Haiti'],
            ['code' => 'HN', 'ar' => 'هندوراس', 'en' => 'Honduras'],
            ['code' => 'JM', 'ar' => 'جامايكا', 'en' => 'Jamaica'],
            ['code' => 'MX', 'ar' => 'المكسيك', 'en' => 'Mexico'],
            ['code' => 'NI', 'ar' => 'نيكاراغوا', 'en' => 'Nicaragua'],
            ['code' => 'PA', 'ar' => 'بنما', 'en' => 'Panama'],
            ['code' => 'PY', 'ar' => 'باراغواي', 'en' => 'Paraguay'],
            ['code' => 'PE', 'ar' => 'بيرو', 'en' => 'Peru'],
            ['code' => 'KN', 'ar' => 'سانت كيتس ونيفيس', 'en' => 'Saint Kitts and Nevis'],
            ['code' => 'LC', 'ar' => 'سانت لوسيا', 'en' => 'Saint Lucia'],
            ['code' => 'VC', 'ar' => 'سانت فينسنت وجزر غرينادين', 'en' => 'Saint Vincent and the Grenadines'],
            ['code' => 'SR', 'ar' => 'سورينام', 'en' => 'Suriname'],
            ['code' => 'TT', 'ar' => 'ترينيداد وتوباغو', 'en' => 'Trinidad and Tobago'],
            ['code' => 'US', 'ar' => 'الولايات المتحدة الأمريكية', 'en' => 'United States'],
            ['code' => 'UY', 'ar' => 'أوروغواي', 'en' => 'Uruguay'],
            ['code' => 'VE', 'ar' => 'فنزويلا', 'en' => 'Venezuela'],

            // آسيا
            ['code' => 'AF', 'ar' => 'أفغانستان', 'en' => 'Afghanistan'],
            ['code' => 'BH', 'ar' => 'البحرين', 'en' => 'Bahrain'],
            ['code' => 'BD', 'ar' => 'بنغلاديش', 'en' => 'Bangladesh'],
            ['code' => 'BT', 'ar' => 'بوتان', 'en' => 'Bhutan'],
            ['code' => 'BN', 'ar' => 'بروناي', 'en' => 'Brunei'],
            ['code' => 'KH', 'ar' => 'كمبوديا', 'en' => 'Cambodia'],
            ['code' => 'CN', 'ar' => 'الصين', 'en' => 'China'],
            ['code' => 'CY', 'ar' => 'قبرص', 'en' => 'Cyprus'],
            ['code' => 'IN', 'ar' => 'الهند', 'en' => 'India'],
            ['code' => 'ID', 'ar' => 'إندونيسيا', 'en' => 'Indonesia'],
            ['code' => 'IR', 'ar' => 'إيران', 'en' => 'Iran'],
            ['code' => 'IQ', 'ar' => 'العراق', 'en' => 'Iraq'],
            ['code' => 'IL', 'ar' => 'إسرائيل', 'en' => 'Israel'],
            ['code' => 'JP', 'ar' => 'اليابان', 'en' => 'Japan'],
            ['code' => 'JO', 'ar' => 'الأردن', 'en' => 'Jordan'],
            ['code' => 'KZ', 'ar' => 'كازاخستان', 'en' => 'Kazakhstan'],
            ['code' => 'KW', 'ar' => 'الكويت', 'en' => 'Kuwait'],
            ['code' => 'KG', 'ar' => 'قيرغيزستان', 'en' => 'Kyrgyzstan'],
            ['code' => 'LA', 'ar' => 'لاوس', 'en' => 'Laos'],
            ['code' => 'LB', 'ar' => 'لبنان', 'en' => 'Lebanon'],
            ['code' => 'MY', 'ar' => 'ماليزيا', 'en' => 'Malaysia'],
            ['code' => 'MV', 'ar' => 'جزر المالديف', 'en' => 'Maldives'],
            ['code' => 'MN', 'ar' => 'منغوليا', 'en' => 'Mongolia'],
            ['code' => 'MM', 'ar' => 'ميانمار', 'en' => 'Myanmar'],
            ['code' => 'NP', 'ar' => 'نيبال', 'en' => 'Nepal'],
            ['code' => 'KP', 'ar' => 'كوريا الشمالية', 'en' => 'North Korea'],
            ['code' => 'OM', 'ar' => 'عُمان', 'en' => 'Oman'],
            ['code' => 'PK', 'ar' => 'باكستان', 'en' => 'Pakistan'],
            ['code' => 'PH', 'ar' => 'الفلبين', 'en' => 'Philippines'],
            ['code' => 'QA', 'ar' => 'قطر', 'en' => 'Qatar'],
            ['code' => 'SA', 'ar' => 'المملكة العربية السعودية', 'en' => 'Saudi Arabia'],
            ['code' => 'SG', 'ar' => 'سنغافورة', 'en' => 'Singapore'],
            ['code' => 'KR', 'ar' => 'كوريا الجنوبية', 'en' => 'South Korea'],
            ['code' => 'LK', 'ar' => 'سريلانكا', 'en' => 'Sri Lanka'],
            ['code' => 'SY', 'ar' => 'سوريا', 'en' => 'Syria'],
            ['code' => 'TJ', 'ar' => 'طاجيكستان', 'en' => 'Tajikistan'],
            ['code' => 'TH', 'ar' => 'تايلاند', 'en' => 'Thailand'],
            ['code' => 'TL', 'ar' => 'تيمور الشرقية', 'en' => 'Timor-Leste'],
            ['code' => 'TR', 'ar' => 'تركيا', 'en' => 'Turkey'],
            ['code' => 'TM', 'ar' => 'تركمانستان', 'en' => 'Turkmenistan'],
            ['code' => 'AE', 'ar' => 'الإمارات العربية المتحدة', 'en' => 'United Arab Emirates'],
            ['code' => 'UZ', 'ar' => 'أوزبكستان', 'en' => 'Uzbekistan'],
            ['code' => 'VN', 'ar' => 'فيتنام', 'en' => 'Vietnam'],
            ['code' => 'YE', 'ar' => 'اليمن', 'en' => 'Yemen'],

            // أوروبا
            ['code' => 'AL', 'ar' => 'ألبانيا', 'en' => 'Albania'],
            ['code' => 'AD', 'ar' => 'أندورا', 'en' => 'Andorra'],
            ['code' => 'AM', 'ar' => 'أرمينيا', 'en' => 'Armenia'],
            ['code' => 'AT', 'ar' => 'النمسا', 'en' => 'Austria'],
            ['code' => 'AZ', 'ar' => 'أذربيجان', 'en' => 'Azerbaijan'],
            ['code' => 'BY', 'ar' => 'بيلاروسيا', 'en' => 'Belarus'],
            ['code' => 'BE', 'ar' => 'بلجيكا', 'en' => 'Belgium'],
            ['code' => 'BA', 'ar' => 'البوسنة والهرسك', 'en' => 'Bosnia and Herzegovina'],
            ['code' => 'BG', 'ar' => 'بلغاريا', 'en' => 'Bulgaria'],
            ['code' => 'HR', 'ar' => 'كرواتيا', 'en' => 'Croatia'],
            ['code' => 'CZ', 'ar' => 'التشيك', 'en' => 'Czech Republic'],
            ['code' => 'DK', 'ar' => 'الدنمارك', 'en' => 'Denmark'],
            ['code' => 'EE', 'ar' => 'إستونيا', 'en' => 'Estonia'],
            ['code' => 'FI', 'ar' => 'فنلندا', 'en' => 'Finland'],
            ['code' => 'FR', 'ar' => 'فرنسا', 'en' => 'France'],
            ['code' => 'GE', 'ar' => 'جورجيا', 'en' => 'Georgia'],
            ['code' => 'DE', 'ar' => 'ألمانيا', 'en' => 'Germany'],
            ['code' => 'GR', 'ar' => 'اليونان', 'en' => 'Greece'],
            ['code' => 'HU', 'ar' => 'المجر', 'en' => 'Hungary'],
            ['code' => 'IS', 'ar' => 'آيسلندا', 'en' => 'Iceland'],
            ['code' => 'IE', 'ar' => 'أيرلندا', 'en' => 'Ireland'],
            ['code' => 'IT', 'ar' => 'إيطاليا', 'en' => 'Italy'],
            ['code' => 'LV', 'ar' => 'لاتفيا', 'en' => 'Latvia'],
            ['code' => 'LI', 'ar' => 'ليختنشتاين', 'en' => 'Liechtenstein'],
            ['code' => 'LT', 'ar' => 'ليتوانيا', 'en' => 'Lithuania'],
            ['code' => 'LU', 'ar' => 'لوكسمبورغ', 'en' => 'Luxembourg'],
            ['code' => 'MT', 'ar' => 'مالطا', 'en' => 'Malta'],
            ['code' => 'MD', 'ar' => 'مولدوفا', 'en' => 'Moldova'],
            ['code' => 'MC', 'ar' => 'موناكو', 'en' => 'Monaco'],
            ['code' => 'ME', 'ar' => 'الجبل الأسود', 'en' => 'Montenegro'],
            ['code' => 'NL', 'ar' => 'هولندا', 'en' => 'Netherlands'],
            ['code' => 'MK', 'ar' => 'مقدونيا الشمالية', 'en' => 'North Macedonia'],
            ['code' => 'NO', 'ar' => 'النرويج', 'en' => 'Norway'],
            ['code' => 'PL', 'ar' => 'بولندا', 'en' => 'Poland'],
            ['code' => 'PT', 'ar' => 'البرتغال', 'en' => 'Portugal'],
            ['code' => 'RO', 'ar' => 'رومانيا', 'en' => 'Romania'],
            ['code' => 'RU', 'ar' => 'روسيا', 'en' => 'Russia'],
            ['code' => 'SM', 'ar' => 'سان مارينو', 'en' => 'San Marino'],
            ['code' => 'RS', 'ar' => 'صربيا', 'en' => 'Serbia'],
            ['code' => 'SK', 'ar' => 'سلوفاكيا', 'en' => 'Slovakia'],
            ['code' => 'SI', 'ar' => 'سلوفينيا', 'en' => 'Slovenia'],
            ['code' => 'ES', 'ar' => 'إسبانيا', 'en' => 'Spain'],
            ['code' => 'SE', 'ar' => 'السويد', 'en' => 'Sweden'],
            ['code' => 'CH', 'ar' => 'سويسرا', 'en' => 'Switzerland'],
            ['code' => 'UA', 'ar' => 'أوكرانيا', 'en' => 'Ukraine'],
            ['code' => 'GB', 'ar' => 'المملكة المتحدة', 'en' => 'United Kingdom'],

            // أوقيانوسيا
            ['code' => 'AU', 'ar' => 'أستراليا', 'en' => 'Australia'],
            ['code' => 'FJ', 'ar' => 'فيجي', 'en' => 'Fiji'],
            ['code' => 'KI', 'ar' => 'كيريباتي', 'en' => 'Kiribati'],
            ['code' => 'MH', 'ar' => 'جزر مارشال', 'en' => 'Marshall Islands'],
            ['code' => 'FM', 'ar' => 'ميكرونيسيا', 'en' => 'Micronesia'],
            ['code' => 'NR', 'ar' => 'ناورو', 'en' => 'Nauru'],
            ['code' => 'NZ', 'ar' => 'نيوزيلندا', 'en' => 'New Zealand'],
            ['code' => 'PW', 'ar' => 'بالاو', 'en' => 'Palau'],
            ['code' => 'PG', 'ar' => 'بابوا غينيا الجديدة', 'en' => 'Papua New Guinea'],
            ['code' => 'WS', 'ar' => 'ساموا', 'en' => 'Samoa'],
            ['code' => 'SB', 'ar' => 'جزر سليمان', 'en' => 'Solomon Islands'],
            ['code' => 'TO', 'ar' => 'تونغا', 'en' => 'Tonga'],
            ['code' => 'TV', 'ar' => 'توفالو', 'en' => 'Tuvalu'],
            ['code' => 'VU', 'ar' => 'فانواتو', 'en' => 'Vanuatu'],

            // كيانات معترف بها إضافية (ليست أعضاء بالأمم المتحدة)
            ['code' => 'VA', 'ar' => 'الفاتيكان', 'en' => 'Holy See (Vatican)'],
            ['code' => 'PS', 'ar' => 'فلسطين', 'en' => 'State of Palestine'],
        ];
    }
}
