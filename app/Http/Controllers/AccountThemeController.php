<?php

namespace App\Http\Controllers;

use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

/**
 * ثيم الواجهة الشخصي لكل مستخدم: «العصري» (التصميم القديم، الافتراضي) أو «الكلاسيكي» (التصميم الجديد).
 * المالك يغيّره من صفحة اختيار مساحة العمل، والموظف من الإعدادات العامة؛ يُحفظ في حسابه ويتبعه في كل مساحة.
 */
class AccountThemeController extends Controller
{
    public function update(Request $request)
    {
        $validated = $request->validate([
            'theme' => ['required', 'in:'.implode(',', array_keys(Account::THEMES))],
        ]);

        if (! Schema::connection('central')->hasColumn('accounts', 'ui_theme')) {
            return back()->with('error', 'تغيير الثيم غير جاهز بعد على هذا السيرفر (التحديث قيد التطبيق).');
        }

        /** @var Account $account */
        $account = Auth::user();
        $account->forceFill(['ui_theme' => $validated['theme']])->save();

        return back()->with('status', 'تم تغيير الثيم إلى «'.Account::THEMES[$validated['theme']].'».');
    }
}
