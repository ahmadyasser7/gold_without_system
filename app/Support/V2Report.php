<?php

namespace App\Support;

/**
 * مساعد الإطار الموحّد لتقارير V2 (انظر resources/views/v2/reports/_frame.blade.php).
 * يُنتج HTML الجداول/الخلايا/الدرج بنفس بنية p-report.cjs في التصميم المعتمد (docs/design-proposals/reports).
 * كل النصوص تمرّ عبر e() — القيم المسموح أن تحمل HTML جاهز هي فقط ما يبنيه هذا الكلاس نفسه.
 */
class V2Report
{
    /** مسارات أيقونات مضمّنة (لا نمسّ gk-icons.js المشترك). */
    private const ICONS = [
        'chart' => 'M4 20V4 M4 20h16 M8 16v-5 M12 16V8 M16 16v-3',
        'download' => 'M12 4v12m0 0-4-4m4 4 4-4M5 20h14',
        'doc' => 'M6 3h9l4 4v14H6z M14 3v5h5 M9 13h6 M9 17h6',
        'stmt' => 'M6 3h9l4 4v14H6z M14 3v5h5 M9 12h6 M9 16h4',
        'print' => 'M7 9V3h10v6M7 17H5a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2 M7 14h10v7H7z',
        'filter' => 'M4 5h16l-6 8v6l-4-2v-4z',
        'refresh' => 'M20 11a8 8 0 1 0-2 6 M20 4v7h-7',
        'star' => 'M12 3l2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.6 6.6 19.5l1.2-6L3.3 9.3l6.1-.7z',
        'search' => 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zm9 3-4.3-4.3',
        'x' => 'M6 6l12 12M18 6 6 18',
        'chev-left' => 'm15 6-6 6 6 6',
        'chev' => 'M6 9l6 6 6-6',
        'chev-right' => 'm9 6 6 6-6 6',
        'list' => 'M9 5h10M9 12h10M9 19h10M4 5h.01M4 12h.01M4 19h.01',
        'box' => 'M21 8 12 3 3 8v8l9 5 9-5z M3 8l9 5 9-5 M12 13v8',
        'user' => 'M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z M4 21a8 8 0 0 1 16 0',
        'eye' => 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z',
    ];

    /** أيقونة SVG مضمّنة بنفس ماركب ui-icon عند غيارك. */
    public static function ic(string $name, int $size = 14, float $stroke = 1.8): string
    {
        $d = self::ICONS[$name] ?? '';

        return '<svg class="ui-icon" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" stroke-width="'.$stroke.'" aria-hidden="true" focusable="false"><path d="'.$d.'"></path></svg>';
    }

    /** مبلغ: بدون إشارة سالب بل أقواس (مثل التصميم). */
    public static function fm($n, int $d = 2): string
    {
        if ($n === null || $n === '') {
            return '—';
        }
        $n = (float) $n;

        return ($n < 0 ? '(' : '').number_format(abs($n), $d, '.', ',').($n < 0 ? ')' : '');
    }

    public static function fi($n): string
    {
        return $n === null || $n === '' ? '—' : number_format((float) round((float) $n), 0, '.', ',');
    }

    /** الهامش % = الربح ÷ المبيعات (صفر عند عدم وجود مبيعات). */
    public static function margin(float $sales, float $profit): float
    {
        return $sales > 0 ? round($profit / $sales * 100, 1) : 0.0;
    }

    private static function chip(array $c): string
    {
        return '<span class="ui-chip ui-chip--'.e($c[1] ?? 'neutral').'"><span class="ui-chip__dot" aria-hidden="true"></span>'.e($c[0]).'</span>';
    }

    /**
     * خلية جدول.
     * أنواع العمود t: who (اسم، أو [اسم، فرعي، رابط]) · txt · date · doc (رقم، أو [رقم، رابط]) · chip ([نص، نغمة])
     *   · n (عدد صحيح) · m (مبلغ 2) · g (وزن 3) · pct · share (نسبة مع شريط) · act (رابط أو null).
     * مفاتيح اختيارية بالعمود: cls، net (عمود صافٍ عريض)، dim0 (يُخفّت الصفر)، link (اسم برابط)، tt (عنوان زر act).
     */
    public static function cell(array $c, $v, bool $foot = false): string
    {
        $w = $c['t'] ?? 'n';
        $cls = $c['cls'] ?? '';
        if ($foot && ($v === null || $v === '')) {
            return '<td class="'.e($cls).'"></td>';
        }
        if ($foot && is_string($v)) {
            return '<td class="'.($w === 'who' ? 'rep-who' : 'is-end').($cls ? ' '.e($cls) : '').'">'.e($v).'</td>';
        }
        switch ($w) {
            case 'who':
                $nm = is_array($v) ? (string) ($v[0] ?? '') : (string) $v;
                $href = is_array($v) ? ($v[2] ?? null) : null;
                $s = $href ? '<a class="erp-link" href="'.e($href).'" tabindex="-1"><b>'.e($nm).'</b></a>' : '<b>'.e($nm).'</b>';
                if (is_array($v) && ! empty($v[1])) {
                    $s .= '<span class="rp-sub">'.e($v[1]).'</span>';
                }

                return '<td class="rep-who" title="'.e($nm).'">'.$s.'</td>';
            case 'tree':
                // [اسم, مستوى=0, له أبناء=false, مفتوح=true, فرعي?]
                $v = (array) $v;
                $lv = (int) ($v[1] ?? 0);
                $tg = ! empty($v[2])
                    ? '<button type="button" class="rp-tg" aria-expanded="'.(($v[3] ?? true) === false ? 'false' : 'true').'" aria-label="طيّ/فتح">'.self::ic('chev', 12, 2).'</button>'
                    : '<span class="rp-tg rp-tg--e"></span>';

                return '<td class="rep-who" style="padding-inline-start:'.(8 + $lv * 20).'px">'.$tg.($lv === 0 ? '<b>'.e($v[0] ?? '').'</b>' : e($v[0] ?? '')).(! empty($v[4]) ? '<span class="rp-sub">'.e($v[4]).'</span>' : '').'</td>';
            case 'txt':
                return '<td class="'.e($cls).'">'.($v === null || $v === '' ? '—' : e($v)).'</td>';
            case 'date':
                return '<td class="mono'.($cls ? ' '.e($cls) : '').'" dir="ltr">'.($v ? e($v) : '—').'</td>';
            case 'doc':
                $no = is_array($v) ? (string) ($v[0] ?? '') : (string) $v;
                $href = is_array($v) ? ($v[1] ?? null) : null;
                if ($no === '' || $no === '—') {
                    return '<td class="'.e($cls).'">—</td>';
                }

                return '<td class="'.e($cls).'">'.($href
                    ? '<a class="erp-link mono" href="'.e($href).'" dir="ltr" tabindex="-1">'.e($no).'</a>'
                    : '<span class="mono" dir="ltr">'.e($no).'</span>').'</td>';
            case 'chip':
                return '<td class="'.e($cls).'">'.($v ? self::chip((array) $v) : '—').'</td>';
            case 'pct':
                return '<td class="is-end mono'.($cls ? ' '.e($cls) : '').'" dir="ltr">'.($v === null ? '—' : number_format((float) $v, 1).'%').'</td>';
            case 'share':
                $p = (float) $v;

                return '<td class="is-end rep-share-c"><span class="rep-share"><span class="mono" dir="ltr">'.number_format($p, 1).'%</span><span class="rep-bar" aria-hidden="true"><i style="width:'.min(100, max(0, round($p, 1))).'%"></i></span></span></td>';
            case 'act':
                if (! $v) {
                    return '<td class="rep-act"></td>';
                }

                return '<td class="rep-act"><span class="erp-actions"><a class="ui-btn ui-btn--plain" href="'.e($v).'" title="'.e($c['tt'] ?? '').'" aria-label="'.e($c['tt'] ?? '').'" tabindex="-1">'.self::ic('stmt').'</a></span></td>';
            default:
                $t = $w === 'm' ? self::fm($v, 2) : ($w === 'g' ? self::fm($v, 3) : self::fi($v));
                $k = ['is-end', 'mono'];
                if ($cls) {
                    $k[] = e($cls);
                }
                if (! empty($c['net'])) {
                    $k[] = 'rep-net';
                }
                if ($v !== null && (float) $v < 0) {
                    $k[] = 'fr-neg';
                }
                if (! empty($c['dim0']) && ! (float) $v) {
                    $k[] = 'rep-dim';
                }

                return '<td class="'.implode(' ', $k).'" dir="ltr">'.$t.'</td>';
        }
    }

    private static function th(array $c): string
    {
        $t = $c['t'] ?? 'n';
        if ($t === 'act') {
            return '<th class="rep-act"><span class="sr-only">'.e($c['tt'] ?? 'إجراءات').'</span></th>';
        }
        $k = in_array($t, ['who', 'tree'], true) ? 'rep-who' : (in_array($t, ['txt', 'doc', 'date', 'chip'], true) ? '' : 'is-end');
        $k .= (! empty($c['cls']) ? ' '.$c['cls'] : '').($t === 'share' ? ' rep-share-c' : '');

        return '<th class="'.e(trim($k)).'"'.(! empty($c['w']) ? ' style="width:'.(int) $c['w'].'px"' : '').'>'.e($c['l'] ?? '').'</th>';
    }

    /** جدول مجموعة (cols + rows + foot). rows: مصفوفة صفوف موضعية. */
    public static function table(array $g, bool $rows = true): string
    {
        $cols = $g['cols'];
        $thead = '<thead><tr>'.implode('', array_map([self::class, 'th'], $cols)).'</tr></thead>';
        $body = '';
        $tc = null;
        foreach ($cols as $j => $c) {
            if (($c['t'] ?? '') === 'tree') {
                $tc = $j;
                break;
            }
        }
        foreach ($g['rows'] ?? [] as $i => $r) {
            $tr = '';
            if ($tc !== null) {
                $lv = (int) (((array) ($r[$tc] ?? []))[1] ?? 0);
                $tr = ' data-lv="'.$lv.'"'.($lv === 0 ? ' data-l0="1"' : '');
            }
            $body .= '<tr class="lst-row rep-row'.($tc !== null && ! $lv ? ' rp-l0' : '').'" data-i="'.$i.'"'.$tr.'>';
            foreach ($cols as $j => $c) {
                $body .= self::cell($c, $r[$j] ?? null);
            }
            $body .= '</tr>';
        }
        $tf = '';
        if (! empty($g['foot'])) {
            $tf = '<tfoot><tr class="erp-tfoot">';
            foreach ($cols as $j => $c) {
                $tf .= self::cell($c, $g['foot'][$j] ?? null, true);
            }
            $tf .= '</tr></tfoot>';
        }

        return '<table class="ui-table lst-grid" data-tbar>'.$thead.'<tbody>'.$body.'</tbody>'.$tf.'</table>';
    }

    /** لوحات جنبًا لجنب (ملخص) + جدول اختياري تحتها. */
    public static function panels(array $g): string
    {
        $h = '<div class="rp-split" style="margin:8px">';
        foreach ($g['panels'] as $p) {
            $h .= '<section><h3>'.e($p['t']).'</h3>'.self::table($p).'</section>';
        }
        $h .= '</div>';
        if (! empty($g['rows'])) {
            $h .= '<div style="margin:0 8px 8px;background:#fff;border:1px solid #b9c0cb">'
                .(! empty($g['rt']) ? '<h3 class="rep-sec" style="margin:0;padding:4px 10px;background:#e9ecf1;color:#16233b;font-size:12px">'.e($g['rt']).'</h3>' : '')
                .self::table($g).'</div>';
        }

        return $h;
    }

    /** شريط KPI: عناصر [l, v, s, tone?, stone?] (v نص جاهز). */
    public static function kpis(array $k): string
    {
        $h = '';
        foreach ($k as $i => $x) {
            $h .= '<div'.($i === 0 ? ' class="rep-kp__main"' : '').'><span class="rep-kp__l">'.e($x['l']).'</span><b class="mono'.(! empty($x['tone']) ? ' '.e($x['tone']) : '').'" dir="ltr">'.e($x['v']).'</b><span class="rep-kp__s'.(! empty($x['stone']) ? ' '.e($x['stone']) : '').'">'.e($x['s'] ?? '').'</span></div>';
        }

        return $h;
    }

    /** لوحة «كيف حُسب الرقم»: cols, rows (صف = قيم نصية، المفتاح 'neg' للتلوين), foot, share{t,parts[[اسم,نسبة]]}, note. */
    public static function how(array $hw): string
    {
        $h = '<table class="rep-how__t"><thead><tr>';
        foreach ($hw['cols'] as $i => $c) {
            $h .= '<th class="'.($i ? 'is-end' : '').'">'.e($c).'</th>';
        }
        $h .= '</tr></thead><tbody>';
        foreach ($hw['rows'] as $r) {
            $neg = ! empty($r['neg']);
            $h .= '<tr>';
            foreach (array_values(array_filter($r, 'is_int', ARRAY_FILTER_USE_KEY)) as $i => $v) {
                $h .= $i ? '<td class="is-end mono" dir="ltr">'.e($v).'</td>' : '<td><b>'.($neg ? '<span class="fr-neg">'.e($v).'</span>' : e($v)).'</b></td>';
            }
            $h .= '</tr>';
        }
        $h .= '</tbody><tfoot><tr>';
        foreach ($hw['foot'] as $i => $v) {
            $h .= $i ? '<td class="is-end mono" dir="ltr">'.e($v).'</td>' : '<td>'.e($v).'</td>';
        }
        $h .= '</tr></tfoot></table>';
        if (! empty($hw['share'])) {
            $h .= '<div class="rep-how__s"><span>'.e($hw['share']['t']).'</span><span class="rep-how__bar" role="img">';
            foreach ($hw['share']['parts'] as $p) {
                $h .= '<i style="width:'.round($p[1], 1).'%"></i>';
            }
            $h .= '</span>';
            foreach ($hw['share']['parts'] as $p) {
                $h .= '<span>'.e($p[0]).' <b class="mono" dir="ltr">'.number_format($p[1], 1).'%</b></span>';
            }
            $h .= '</div>';
        }

        return $h.'<p class="rep-how__n">'.e($hw['note'] ?? '').'</p>';
    }

    /** محتوى درج الحفر لصف: ['t', 'k'=>[[تسمية,قيمة]], 'cols','rows','foot','btns'=>[[نص,صنف,رابط?]]]. */
    public static function drill(array $d): string
    {
        $k = '<div class="rp-dr__k">';
        foreach ($d['k'] as $x) {
            $k .= '<div>'.e($x[0]).'<b class="mono" dir="ltr">'.e($x[1]).'</b></div>';
        }
        $k .= '</div>';
        $b = '<div class="rp-dr__b">'.self::table(['cols' => $d['cols'], 'rows' => $d['rows'], 'foot' => $d['foot'] ?? null]).'</div>';
        $f = '<div class="rp-dr__f">';
        foreach ($d['btns'] ?? [] as $btn) {
            $f .= ! empty($btn[2])
                ? '<a class="ui-btn '.e($btn[1] ?? 'ui-btn--soft').'" href="'.e($btn[2]).'">'.e($btn[0]).'</a>'
                : '<button type="button" class="ui-btn '.e($btn[1] ?? 'ui-btn--soft').'">'.e($btn[0]).'</button>';
        }
        $f .= '</div>';

        return $k.$b.$f;
    }

    /** يحوّل تاريخًا بصيغة yyyy/mm/dd أو yyyy-mm-dd إلى yyyy/mm/dd للعرض. */
    public static function showDate(?string $v): string
    {
        return $v ? str_replace('-', '/', $v) : '';
    }

    /** نص الفترة للعرض بجانب زر التصفية. */
    public static function period(?string $from, ?string $to): string
    {
        if (! $from && ! $to) {
            return 'كل الفترات';
        }

        return ($from ? self::showDate($from) : '…').' – '.($to ? self::showDate($to) : '…');
    }
}
