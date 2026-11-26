<?php

use App\Libraries\BackofficeRememberMe;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseResult;
use CodeIgniter\Database\ConnectionInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * @internal
 */
final class BackofficeRememberMeTest extends CIUnitTestCase
{
    public function testRememberStoresOnlyTokenHashAndSetsPersistentHttpOnlyCookie(): void
    {
        $builder = $this->createMock(BaseBuilder::class);
        $database = $this->createMock(ConnectionInterface::class);
        $database->expects($this->once())
            ->method('table')
            ->with('user_remember_tokens')
            ->willReturn($builder);

        $storedToken = null;
        $builder->expects($this->once())
            ->method('insert')
            ->with($this->callback(static function (array $row) use (&$storedToken): bool {
                $storedToken = $row;

                return $row['user_id'] === 42
                    && preg_match('/\A[a-f0-9]{64}\z/D', $row['token_hash']) === 1
                    && strtotime($row['expires_at']) > time();
            }))
            ->willReturn(true);

        $request = new IncomingRequest(new App(), new URI('https://localhost/'), null, new UserAgent());
        $request->setGlobal('cookie', []);

        $response = service('response');
        $rememberMe = new BackofficeRememberMe($database);
        $rememberMe->remember(42, $request);
        $rememberMe->rememberUsername('staff@example.com', $request);

        $cookie = $response->getCookie(BackofficeRememberMe::COOKIE_NAME);
        $usernameCookie = $response->getCookie(BackofficeRememberMe::USERNAME_COOKIE_NAME);
        $this->assertNotNull($cookie);
        $this->assertNotNull($usernameCookie);
        $this->assertSame('staff@example.com', $usernameCookie->getValue());
        $this->assertGreaterThanOrEqual(time() + BackofficeRememberMe::TTL_SECONDS - 2, $cookie->getExpiresTimestamp());
        $this->assertTrue($cookie->isSecure());
        $this->assertTrue($cookie->isHTTPOnly());
        $this->assertSame('Lax', $cookie->getSameSite());
        $this->assertSame(hash('sha256', $cookie->getValue()), $storedToken['token_hash']);
        $this->assertNotSame($cookie->getValue(), $storedToken['token_hash']);
    }

    public function testCookieTokenMustBe64LowercaseHexCharacters(): void
    {
        $this->assertTrue(BackofficeRememberMe::isValidToken(str_repeat('a', 64)));
        $this->assertFalse(BackofficeRememberMe::isValidToken(str_repeat('a', 63)));
        $this->assertFalse(BackofficeRememberMe::isValidToken(str_repeat('G', 64)));
        $this->assertFalse(BackofficeRememberMe::isValidToken(null));
    }

    public function testRememberedUsernameCanBeReadFromCookie(): void
    {
        $request = new IncomingRequest(new App(), new URI('https://localhost/'), null, new UserAgent());
        $request->setGlobal('cookie', [BackofficeRememberMe::USERNAME_COOKIE_NAME => 'staff@example.com']);

        $rememberMe = new BackofficeRememberMe($this->createMock(ConnectionInterface::class));

        $this->assertSame('staff@example.com', $rememberMe->getRememberedUsername($request));
    }

    public function testValidRememberTokenRestoresInternalSession(): void
    {
        $token = bin2hex(random_bytes(32));
        $builder = $this->createMock(BaseBuilder::class);
        $result = $this->createMock(BaseResult::class);
        $database = $this->createMock(ConnectionInterface::class);
        $database->expects($this->once())
            ->method('table')
            ->with('user_remember_tokens rt')
            ->willReturn($builder);

        $builder->method('select')->willReturnSelf();
        $builder->method('join')->willReturnSelf();
        $builder->method('where')->willReturnSelf();
        $builder->method('get')->willReturn($result);
        $result->method('getRowArray')->willReturn([
            'user_id'      => 42,
            'user_name'    => 'Staff',
            'branch_id'    => null,
            'status'       => 'ACTIVE',
            'role_slug'    => 'owner',
            'branch_active'=> null,
        ]);

        $request = new IncomingRequest(new App(), new URI('https://localhost/'), null, new UserAgent());
        $request->setGlobal('cookie', [BackofficeRememberMe::COOKIE_NAME => $token]);
        session()->remove(['admin_logged_in', 'admin_id', 'admin_name', 'admin_role', 'admin_branch_id']);

        $restored = (new BackofficeRememberMe($database))->restore($request);

        $this->assertTrue($restored);
        $this->assertSame(42, session()->get('admin_id'));
        $this->assertSame('Staff', session()->get('admin_name'));
        $this->assertSame('owner', session()->get('admin_role'));

        session()->remove(['admin_logged_in', 'admin_id', 'admin_name', 'admin_role', 'admin_branch_id']);
    }

    public function testForgetRevokesTokenAndExpiresTheCookie(): void
    {
        $token = bin2hex(random_bytes(32));
        $builder = $this->createMock(BaseBuilder::class);
        $database = $this->createMock(ConnectionInterface::class);
        $database->expects($this->once())
            ->method('table')
            ->with('user_remember_tokens')
            ->willReturn($builder);
        $builder->expects($this->once())
            ->method('where')
            ->with('token_hash', hash('sha256', $token))
            ->willReturnSelf();
        $builder->expects($this->once())
            ->method('delete')
            ->willReturn(true);

        $request = new IncomingRequest(new App(), new URI('https://localhost/'), null, new UserAgent());
        $request->setGlobal('cookie', [BackofficeRememberMe::COOKIE_NAME => $token]);
        $response = service('response');
        $response->setCookie(BackofficeRememberMe::COOKIE_NAME, $token, BackofficeRememberMe::TTL_SECONDS);
        $response->setCookie(BackofficeRememberMe::USERNAME_COOKIE_NAME, 'staff@example.com', BackofficeRememberMe::TTL_SECONDS);

        (new BackofficeRememberMe($database))->forget($request);

        $cookie = $response->getCookie(BackofficeRememberMe::COOKIE_NAME);
        $this->assertNotNull($cookie);
        $this->assertSame('', $cookie->getValue());
        $this->assertLessThan(time(), $cookie->getExpiresTimestamp());
        $this->assertSame('staff@example.com', $response->getCookie(BackofficeRememberMe::USERNAME_COOKIE_NAME)->getValue());
    }

    public function testForgetUsernameExpiresOnlyTheUsernameCookie(): void
    {
        $request = new IncomingRequest(new App(), new URI('https://localhost/'), null, new UserAgent());
        $request->setGlobal('cookie', []);
        $response = service('response');
        $response->setCookie(BackofficeRememberMe::USERNAME_COOKIE_NAME, 'staff@example.com', BackofficeRememberMe::TTL_SECONDS);
        $response->setCookie(BackofficeRememberMe::COOKIE_NAME, str_repeat('a', 64), BackofficeRememberMe::TTL_SECONDS);

        (new BackofficeRememberMe($this->createMock(ConnectionInterface::class)))->forgetUsername($request);

        $usernameCookie = $response->getCookie(BackofficeRememberMe::USERNAME_COOKIE_NAME);
        $authCookie = $response->getCookie(BackofficeRememberMe::COOKIE_NAME);
        $this->assertSame('', $usernameCookie->getValue());
        $this->assertLessThan(time(), $usernameCookie->getExpiresTimestamp());
        $this->assertSame(str_repeat('a', 64), $authCookie->getValue());
    }
}
