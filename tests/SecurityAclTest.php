<?php
declare(strict_types=1);

use App\Core\Acl;

class SecurityAclTest
{
    public static function run(): array
    {
        $assertions = 0;

        $hash = password_hash('CorrectHorseBatteryStaple1', PASSWORD_DEFAULT);
        test_assert(password_verify('CorrectHorseBatteryStaple1', $hash), 'password verify accepts correct password', $assertions);
        test_assert(!password_verify('wrong-password', $hash), 'password verify rejects wrong password', $assertions);
        test_assert(strlen($hash) >= 60, 'hash uses bcrypt/argon structure', $assertions);

        test_assert(!Acl::allows(null, 'dashboard.view'), 'guest has no app permissions', $assertions);
        test_assert(Acl::allows('user', 'editor.use'), 'user can use editor', $assertions);
        test_assert(!Acl::allows('user', 'admin.users'), 'user cannot manage users', $assertions);
        test_assert(Acl::allows('admin', 'admin.users'), 'admin can manage users', $assertions);
        test_assert(Acl::allows('admin', 'admin.audit'), 'admin can read audit log', $assertions);

        $t1 = random_token(24);
        $t2 = random_token(24);
        test_assert($t1 !== $t2 && strlen($t1) === 48, 'random tokens are unique and hex-encoded', $assertions);

        return ['assertions' => $assertions];
    }
}
