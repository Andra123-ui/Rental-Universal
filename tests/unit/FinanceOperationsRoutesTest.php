<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class FinanceOperationsRoutesTest extends CIUnitTestCase
{
    public function testAllNinePagesUseBackofficeRoutes(): void
    {
        $routes = service('routes')->getRoutes('GET');

        foreach ([
            'backoffice/payments',
            'backoffice/payments/export',
            'backoffice/payments/([^/]+)/proof',
            'backoffice/payments/([^/]+)',
            'backoffice/deposits',
            'backoffice/charges',
            'backoffice/assignments',
            'backoffice/handovers',
            'backoffice/handovers/detail/([^/]+)',
            'backoffice/handovers/file/([^/]+)/signature',
            'backoffice/handovers/file/([^/]+)/photo/([^/]+)',
            'backoffice/handovers/([^/]+)',
            'backoffice/damages',
            'backoffice/damages/file/([^/]+)',
            'backoffice/maintenance',
        ] as $route) {
            $this->assertArrayHasKey($route, $routes, 'Missing GET route: ' . $route);
        }

        $this->assertArrayNotHasKey('admin/payments', $routes);

        $postRoutes = service('routes')->getRoutes('POST');
        $this->assertArrayHasKey('backoffice/bookings/([^/]+)/payment/([^/]+)/verify', $postRoutes);
        $this->assertArrayHasKey('backoffice/bookings/([^/]+)/payment/([^/]+)/reject', $postRoutes);
        foreach ([
            'backoffice/deposits/deduct',
            'backoffice/deposits/([^/]+)/close',
            'backoffice/charges/([^/]+)/invoice',
            'backoffice/assignments/([^/]+)/reassign',
            'backoffice/assignments/([^/]+)/status',
            'backoffice/damages/report',
            'backoffice/damages/([^/]+)/review',
            'backoffice/damages/([^/]+)/charge',
            'backoffice/damages/([^/]+)/close',
        ] as $route) {
            $this->assertArrayHasKey($route, $postRoutes, 'Missing POST route: ' . $route);
        }
    }
}
