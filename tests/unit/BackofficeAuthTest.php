<?php

use App\Controllers\Backoffice\AuthController;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * @internal
 */
final class BackofficeAuthTest extends CIUnitTestCase
{
    public function testForgotPasswordRedirectsToDashboardWhenAlreadyLoggedIn(): void
    {
        session()->set('admin_logged_in', true);

        $request = new IncomingRequest(
            new App(),
            new URI('http://localhost/backoffice/forgot-password'),
            null,
            new UserAgent()
        );
        $controller = new AuthController();
        $controller->initController($request, service('response'), service('logger'));

        $response = $controller->forgotPassword();

        session()->remove('admin_logged_in');

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(site_url('backoffice/dashboard'), $response->getHeaderLine('Location'));
    }

    public function testResetPasswordWithInvalidTokenRedirectsWithError(): void
    {
        $request = new IncomingRequest(
            new App(),
            new URI('http://localhost/backoffice/reset-password?token=invalid'),
            null,
            new UserAgent()
        );
        $controller = new AuthController();
        $controller->initController($request, service('response'), service('logger'));

        $response = $controller->resetPassword();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(site_url('backoffice'), $response->getHeaderLine('Location'));
        $this->assertSame('Link reset tidak valid.', session()->getFlashdata('error'));
    }
}
