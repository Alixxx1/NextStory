<?php

namespace App\Support;

use Illuminate\Support\Facades\RateLimiter;

/** حماية الدخول من التخمين: 5 محاولات غلط لنفس الحساب من نفس الجهاز ← قفل 10 دقايق، و30 محاولة غلط من نفس الـ IP لأي حساب */
class LoginGuard
{
    private static function keys(string $scope, string $user): array
    {
        $ip = (string) request()->ip();
        return ["login:$scope:" . sha1(mb_strtolower(trim($user)) . '|' . $ip), "login:$scope:ip:$ip"];
    }

    /** null = مسموح، وإلا رسالة بعدد الدقايق */
    public static function blocked(string $scope, string $user): ?string
    {
        [$acc, $ip] = self::keys($scope, $user);
        foreach ([[$acc, 5], [$ip, 30]] as [$k, $max]) {
            if (RateLimiter::tooManyAttempts($k, $max)) {
                return 'محاولات كتير غلط. جرّب تاني بعد ' . max(1, (int) ceil(RateLimiter::availableIn($k) / 60)) . ' دقيقة.';
            }
        }
        return null;
    }

    public static function failed(string $scope, string $user): void
    {
        foreach (self::keys($scope, $user) as $k) {
            RateLimiter::hit($k, 600);
        }
    }

    public static function passed(string $scope, string $user): void
    {
        RateLimiter::clear(self::keys($scope, $user)[0]);
    }
}
