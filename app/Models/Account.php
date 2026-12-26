<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * هوية الدخول الشخصية (مركزية، اتصال 'central' ثابت) — منفصلة عمدًا عن Employee
 * (اللي يبقى لكل شركة/workspace على حدة). راجع warm-honking-pelican.md.
 */
class Account extends Authenticatable
{
    use Notifiable;

    protected $connection = 'central';

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    /**
     * إنشاء مساحات العمل حصري لمدير النظام. يُمنع الحساب الذي هو موظف عادي فقط
     * (له ملف موظف غير مدير، ولا يملك أي مساحة ولا ملف مدير). المالك، ومدير مساحته،
     * وحساب جديد بلا ملف موظف (ينشئ مساحته الأولى) مسموح لهم.
     */
    public function canCreateWorkspaces(): bool
    {
        if ($this->workspaces()->wherePivot('is_owner', true)->exists()) {
            return true;
        }

        $profiles = Employee::withoutGlobalScopes()->where('account_id', $this->id);

        if ((clone $profiles)->where('is_admin', true)->exists()) {
            return true;
        }

        return ! (clone $profiles)->exists();
    }

    /** ثيم الواجهة: «العصري» = التصميم القديم (الافتراضي)، «الكلاسيكي» = التصميم الجديد V2. */
    public const THEME_MODERN = 'modern';

    public const THEME_CLASSIC = 'classic';

    public const THEMES = [self::THEME_MODERN => 'العصري', self::THEME_CLASSIC => 'الكلاسيكي'];

    /** هل اختار هذا المستخدم الثيم الكلاسيكي (التصميم الجديد)؟ بلا اختيار = العصري. */
    public function usesClassicTheme(): bool
    {
        return ($this->getAttributes()['ui_theme'] ?? null) === self::THEME_CLASSIC;
    }

    /** مالك: يملك مساحة عمل واحدة على الأقل (صاحب الحساب الأصلي، وليس موظف فرع). */
    public function isWorkspaceOwner(): bool
    {
        return $this->workspaces()->wherePivot('is_owner', true)->exists();
    }

    /**
     * مساحات العمل النشطة المتاحة فعليًا للحساب. «الإدارة العامة» (الرئيسية) لا تظهر ولا تُفتح إلا إذا كان للحساب
     * أكثر من فرع نشط (فرعان فأكثر)؛ مع فرع واحد أو بلا فروع تختفي وتبقى الفروع فقط.
     */
    public function usableWorkspaces()
    {
        $active = $this->workspaces()->where('workspaces.is_active', true)->get();
        $subCount = $active->where('type', 'sub')->count();

        return $subCount >= 2 ? $active : $active->reject(fn ($w) => $w->isMain())->values();
    }

    public function workspaces(): BelongsToMany
    {
        return $this->belongsToMany(Workspace::class, 'account_workspace')
            ->withPivot('is_owner')
            ->withTimestamps();
    }
}
