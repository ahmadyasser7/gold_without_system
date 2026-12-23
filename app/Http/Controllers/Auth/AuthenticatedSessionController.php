<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Employee;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    /**
     * عرض صفحة تسجيل الدخول.
     */
    public function create()
    {
        return view('auth.login');
    }

    /**
     * التحقق من بيانات الدخول وبدء الجلسة.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ]);

        $login = trim($data['login']);
        $email = $login;

        // رمز الموظف (3 أرقام): نجد حسابه عبر الموظف (الرمز فريد على كل الشركات) ثم نتحقق
        // من كلمة مرور الحساب المركزي بالطريقة المعتادة. غير ذلك يُعامل كبريد إلكتروني.
        if (preg_match('/^\d{3}$/', $login)) {
            $accountId = Employee::withoutGlobalScopes()->where('employee_code', $login)->value('account_id');
            $email = $accountId ? Account::whereKey($accountId)->value('email') : null;
        }

        if (! $email || ! Auth::attempt(['email' => $email, 'password' => $data['password']], $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'login' => 'رمز الموظف / البريد أو كلمة المرور غير صحيحة.',
            ]);
        }

        // تعطيل الحساب صار مفهومًا خاصًا بكل شركة (Employee::is_active)، يُتحقق منه
        // بـResolveWorkspace بعد اختيار الشركة — الحساب المركزي (Account) نفسه بدون حالة تفعيل.
        $request->session()->regenerate();

        // ما نسجّل حدث الدخول هنا لأنه ما فيه بعد شركة/موظف محدَّد (يصير بعد اختيار
        // الـworkspace بالطلب التالي) — سجل النشاطات مرتبط دائمًا بقاعدة شركة معيّنة.
        return redirect()->intended(route('dashboard'));
    }

    /**
     * تسجيل الخروج.
     */
    public function destroy(Request $request)
    {
        $employee = current_employee();

        Auth::guard('web')->logout();

        $request->session()->forget('current_workspace_id');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($employee) {
            ActivityLogger::log('logout', $employee, 'سجّل الخروج', [], $employee->id);
        }

        return redirect()->route('login');
    }
}
