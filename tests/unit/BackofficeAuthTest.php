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
    public function testForgotPasswordRedirectsWithAdministratorInstructions(): void
    {
        $request = new IncomingRequest(
            new App(),
            new URI('http://localhost/backoffice/forgot-password'),
            null,
            new UserAgent()
        );
        $controller = new AuthController();
        $controller->initController($request, service('response'), service('logger'));

        $response = $controller->forgotPassword();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(site_url('backoffice'), $response->getHeaderLine('Location'));
        $this->assertSame(
            'Untuk mengatur ulang password, silakan hubungi Administrator atau Owner.',
            session()->getFlashdata('info')
        );
    }
}
