<?php

namespace core;

use app\models\Admin;
use app\models\User;

/**
 * Session authentication for the two portals:
 *  - the student portal  (session key `portal_user`)
 *  - the management portal (session key `portal_admin`)
 */
class AuthGuard
{
    private static ?User $user = null;
    private static ?Admin $admin = null;
    private static bool $userResolved = false;
    private static bool $adminResolved = false;

    /* ------------------------------------------------------- students */

    public static function attempt(string $identity, string $password): bool
    {
        $user = User::findOne(['email' => $identity]);
        if (!$user) {
            $user = User::findOne(['username' => $identity]);
        }
        if (!$user || (int) $user->status !== 1) {
            return false;
        }
        if (!$user->verifyPassword($password)) {
            return false;
        }
        return self::login($user);
    }

    public static function login(User $user): bool
    {
        app()->session->regenerate();
        $user->last_login_at = date('Y-m-d H:i:s');
        $user->save();

        app()->session->set('portal_user', $user->id);
        self::$user = $user;
        self::$userResolved = true;
        return true;
    }

    public static function user(): ?User
    {
        if (self::$userResolved) {
            return self::$user;
        }
        self::$userResolved = true;
        $id = app()->session->get('portal_user');
        if ($id) {
            $user = User::find((int) $id);
            if ($user && (int) $user->status === 1) {
                self::$user = $user;
            } else {
                app()->session->remove('portal_user');
            }
        }
        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        return self::user()?->id;
    }

    public static function logout(): void
    {
        app()->session->remove('portal_user');
        self::$user = null;
        self::$userResolved = true;
    }

    /* ------------------------------------------------------ management */

    public static function attemptAdmin(string $email, string $password): bool
    {
        $admin = Admin::findOne(['email' => $email]);
        if (!$admin || (int) $admin->status !== 1) {
            return false;
        }
        if (!password_verify($password, $admin->password)) {
            return false;
        }
        if (password_needs_rehash($admin->password, PASSWORD_DEFAULT)) {
            $admin->password = password_hash($password, PASSWORD_DEFAULT);
        }
        return self::loginAdmin($admin);
    }

    public static function loginAdmin(Admin $admin): bool
    {
        app()->session->regenerate();
        app()->session->set('portal_admin', $admin->id);
        self::$admin = $admin;
        self::$adminResolved = true;
        return true;
    }

    public static function admin(): ?Admin
    {
        if (self::$adminResolved) {
            return self::$admin;
        }
        self::$adminResolved = true;
        $id = app()->session->get('portal_admin');
        if ($id) {
            $admin = Admin::find((int) $id);
            if ($admin && (int) $admin->status === 1) {
                self::$admin = $admin;
            } else {
                app()->session->remove('portal_admin');
            }
        }
        return self::$admin;
    }

    public static function adminCheck(): bool
    {
        return self::admin() !== null;
    }

    public static function logoutAdmin(): void
    {
        app()->session->remove('portal_admin');
        self::$admin = null;
        self::$adminResolved = true;
    }
}
