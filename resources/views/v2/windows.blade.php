{{-- مضيف «النوافذ» لواجهة V2 (نفس آلية غيارك: company/windows.blade.php): الشريط العلوي + شريط النوافذ ثابتان، وكل نافذة = iframe خاص بها
     يبقى حيًا (صفحته ومرشحاته وما كُتب فيه ومكان التمرير) أثناء العمل بنافذة أخرى، فالتبديل بين النوافذ فوري بلا تحميل.
     المنطق في resources/js/v2/shell.js (قسم النوافذ). الصفحة المفتوحة وحدها تُسلَّم للمضيف بـ ?open=<path> (انظر v2.layouts.app). --}}
@extends('v2.layouts.app')

@section('title', 'لوحة التحكم')
@section('v2_bare', '1')
@section('v2_host', '1')

@section('content')
    <div class="v2-panes" id="v2Panes">
        {{-- غطاء التحميل: يظهر فوق النافذة المعروضة ريثما تصل صفحتها (شريط رفيع + هيكل رمادي)، ويخفيه shell.js › loaded() --}}
        <div class="v2-cover is-on" id="v2Cover" role="status" aria-live="polite">
            <span class="v2-cover__bar" aria-hidden="true"></span>
            <div class="v2-cover__sheet" aria-hidden="true">
                <i style="width:140px;height:14px"></i><i style="width:70px;height:10px"></i>
                @foreach (range(1, 9) as $i)
                    <div class="v2-cover__row"><i></i><i></i><i></i><i></i><i></i></div>
                @endforeach
            </div>
            <span class="v2-cover__txt" id="v2CoverText">جارٍ التحضير…</span>
        </div>
    </div>
    <noscript><p style="padding:20px">يلزم تفعيل جافاسكربت لاستخدام النظام.</p></noscript>
@endsection
