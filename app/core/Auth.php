<?php
// app/core/Auth.php
namespace App\Core;
use App\Core\DB;

class Auth {
    public static function user() {
        return $_SESSION['user'] ?? null;
    }

    public static function check() {
        return isset($_SESSION['user']);
    }

    public static function attempt($email, $password) {
        $stmt = DB::conn()->prepare(
            'SELECT id, name, nickname, email, phone, avatar, bio, password, role 
             FROM users 
             WHERE email = ? 
             LIMIT 1'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // 🔎 Debug (chạy 1 lần để xem có khớp không)
        // var_dump("Email nhập vào:", $email);
        // var_dump("Password nhập vào:", $password);
        // var_dump("User trong DB:", $user);
        // if ($user) {
        //     var_dump("Check verify:", password_verify($password, $user['password']));
        // }
        // exit;

        if ($user && password_verify($password, $user['password'])) {
            self::startSessionFor($user);
            return true;
        }
        return false;
    }

    public static function startSessionFor(array $user) {
        $_SESSION['user'] = [
            'id'       => $user['id'],
            'name'     => $user['name'],
            'nickname' => $user['nickname'] ?: $user['name'],
            'email'    => $user['email'],
            'phone'    => $user['phone'] ?? null,
            'avatar'   => $user['avatar'] ?: asset('img/avatar-default.png'),
            'bio'      => $user['bio'] ?? null,
            'role'     => $user['role']
        ];
        session_regenerate_id(true);
    }

    public static function refresh() {
        if (!self::check()) { return; }
        $stmt = DB::conn()->prepare('SELECT id, name, nickname, email, phone, avatar, bio, role FROM users WHERE id=? LIMIT 1');
        $stmt->execute([$_SESSION['user']['id']]);
        if ($user = $stmt->fetch()) {
            self::startSessionFor($user);
        }
    }

    public static function logout() {
        unset($_SESSION['user']);
        session_regenerate_id(true);
    }

    public static function requireRole($roles = []) {
        if (!self::check()) {
            header('Location: ' . url('login'));
            exit;
        }
        if (!empty($roles) && !in_array($_SESSION['user']['role'], (array)$roles)) {
            header('Location: ' . url('login?denied=1'));
            exit;
        }
    }

    public static function requireLogin() {
        if (!self::check()) {
            header('Location: ' . url('login'));
            exit;
        }
    }
}
