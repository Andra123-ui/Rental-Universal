<?php

namespace App\Libraries;

use CodeIgniter\Cookie\Cookie;
use CodeIgniter\Database\ConnectionInterface;
use CodeIgniter\HTTP\RequestInterface;

class BackofficeRememberMe
{
    public const COOKIE_NAME = 'ru_bo_remember';
    public const USERNAME_COOKIE_NAME = 'ru_bo_username';
    public const TTL_SECONDS = 2592000;

    private ConnectionInterface $db;

    public function __construct(?ConnectionInterface $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function restore(RequestInterface $request): bool
    {
        $token = $request->getCookie(self::COOKIE_NAME);
        if (!self::isValidToken($token)) {
            if ($token !== null) {
                $this->clearCookie(self::COOKIE_NAME, $request);
            }

            return false;
        }

        $tokenHash = hash('sha256', $token);
        $user = $this->db->table('user_remember_tokens rt')
            ->select('u.id AS user_id, u.name AS user_name, u.branch_id, u.status, r.slug AS role_slug, br.is_active AS branch_active')
            ->join('users u', 'u.id = rt.user_id')
            ->join('roles r', 'r.id = u.role_id')
            ->join('branches br', 'br.id = u.branch_id', 'left')
            ->where('rt.token_hash', $tokenHash)
            ->where('rt.expires_at >', date('Y-m-d H:i:s'))
            ->where('u.deleted_at', null)
            ->get()
            ->getRowArray();

        if (!$user || $user['status'] !== 'ACTIVE' || ($user['branch_id'] !== null && (int) $user['branch_active'] !== 1)) {
            $this->deleteToken($tokenHash);
            $this->clearCookie(self::COOKIE_NAME, $request);

            return false;
        }

        session()->regenerate(true);
        session()->set([
            'admin_logged_in' => true,
            'admin_id'        => (int) $user['user_id'],
            'admin_name'      => $user['user_name'],
            'admin_role'      => $user['role_slug'],
            'admin_branch_id' => $user['branch_id'] ? (int) $user['branch_id'] : null,
        ]);

        return true;
    }

    public function remember(int $userId, RequestInterface $request): void
    {
        $this->forget($request);

        $token = bin2hex(random_bytes(32));
        $now   = time();

        $data = [
            'user_id'    => $userId,
            'token_hash' => hash('sha256', $token),
            'expires_at' => date('Y-m-d H:i:s', $now + self::TTL_SECONDS),
        ];

        if (method_exists($this->db, 'getFieldNames')) {
            $fields = $this->db->getFieldNames('user_remember_tokens');
            if (in_array('selector', $fields, true)) {
                $data['selector'] = bin2hex(random_bytes(16));
            }
            if (in_array('ip_address', $fields, true)) {
                $data['ip_address'] = $request->getIPAddress();
            }
            if (in_array('user_agent', $fields, true)) {
                $data['user_agent'] = mb_substr((string) $request->getUserAgent(), 0, 500);
            }
        }

        $this->db->table('user_remember_tokens')->insert($data);

        $this->setPersistentCookie(self::COOKIE_NAME, $token, $request);
    }

    public function rememberUsername(string $username, RequestInterface $request): void
    {
        $this->setPersistentCookie(self::USERNAME_COOKIE_NAME, $username, $request);
    }

    public function getRememberedUsername(RequestInterface $request): ?string
    {
        $username = $request->getCookie(self::USERNAME_COOKIE_NAME);
        if (!is_string($username)) {
            return null;
        }

        $username = trim($username);

        return $username !== '' && mb_strlen($username) <= 80 ? $username : null;
    }

    public function forget(RequestInterface $request): void
    {
        $token = $request->getCookie(self::COOKIE_NAME);
        if (self::isValidToken($token)) {
            $this->deleteToken(hash('sha256', $token));
        }

        $this->clearCookie(self::COOKIE_NAME, $request);
    }

    public static function isValidToken(mixed $token): bool
    {
        return is_string($token) && preg_match('/\A[a-f0-9]{64}\z/D', $token) === 1;
    }

    private function deleteToken(string $tokenHash): void
    {
        $this->db->table('user_remember_tokens')
            ->where('token_hash', $tokenHash)
            ->delete();
    }

    private function clearCookie(string $name, RequestInterface $request): void
    {
        service('response')->setCookie(new Cookie($name, '', [
            'expires'  => time() - 3600,
            'domain'   => '',
            'path'     => '/',
            'secure'   => strtolower($request->getUri()->getScheme()) === 'https',
            'httponly' => true,
            'samesite' => 'Lax',
        ]));
    }

    public function forgetUsername(RequestInterface $request): void
    {
        $this->clearCookie(self::USERNAME_COOKIE_NAME, $request);
    }

    private function setPersistentCookie(string $name, string $value, RequestInterface $request): void
    {
        service('response')->setCookie(
            $name,
            $value,
            self::TTL_SECONDS,
            '',
            '/',
            '',
            strtolower($request->getUri()->getScheme()) === 'https',
            true,
            'Lax'
        );
    }
}
