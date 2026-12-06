<?php

namespace Tests\Unit;

use CodeIgniter\Security\Exceptions\SecurityException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;
use Config\Security;
use Config\Services;

class BrowserSecurityTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    protected function setUp(): void
    {
        parent::setUp();
        Services::resetSingle('security');
    }

    public function testDashboardRoutesRequireLoginAndProtectWrites(): void
    {
        $routes = service('routes')->loadRoutes();

        foreach (['GET', 'POST'] as $method) {
            foreach ($routes->getRoutes($method) as $path => $handler) {
                if ($path !== 'dashboard' && !str_starts_with($path, 'dashboard/')) {
                    continue;
                }

                $filters = $routes->getFiltersForRoute($path, $method);
                self::assertContains('auth', $filters, "{$method} {$path}");
                if ($method === 'POST') {
                    self::assertContains('csrf', $filters, "{$method} {$path}");
                } else {
                    self::assertStringNotContainsString('/delete/', $path);
                }
            }
        }

        self::assertArrayNotHasKey('auth/logout', $routes->getRoutes('GET'));
        self::assertContains('csrf', $routes->getFiltersForRoute('auth/logout', 'POST'));
        self::assertContains('auth', $routes->getFiltersForRoute('photos/serve/(.*)', 'GET'));
    }

    public function testGuestCannotOpenJobDetails(): void
    {
        $this->get('dashboard/jobs/view/1')->assertRedirectTo(base_url('auth/login'));
    }

    public function testGuestCannotOpenRepairPhotos(): void
    {
        $this->get('photos/serve/test.png')->assertRedirectTo(base_url('auth/login'));
    }

    public function testSignedInStaffGetsRepairPhotoWithPrivateHeaders(): void
    {
        $directory = WRITEPATH . 'uploads/photos/';
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
        $filename = 'security-test-' . bin2hex(random_bytes(8)) . '.png';
        $content = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNgYAAAAAMAASsJTYQAAAAASUVORK5CYII=');
        file_put_contents($directory . $filename, $content);

        try {
            $response = $this->asStaff('technician')->get('photos/serve/' . $filename);
            $response->assertStatus(200);
            self::assertSame('image/png', $response->response()->getHeaderLine('Content-Type'));
            self::assertStringContainsString('no-store', $response->response()->getHeaderLine('Cache-Control'));
            self::assertSame($content, $response->response()->getBody());
        } finally {
            unlink($directory . $filename);
        }
    }

    public function testGoogleCallbackRequiresStateFromSignInSession(): void
    {
        $this->get('auth/google/callback')->assertRedirectTo(base_url('auth/login'));
    }

    public function testExpiredSignInFormReturnsToFreshLoginPage(): void
    {
        $response = $this->post('auth/processLogin', [config(Security::class)->tokenName => str_repeat('1', 32)]);

        $response->assertStatus(303);
        $response->assertRedirectTo(base_url('auth/login'));
        $response->assertSessionHas('error', 'This form expired. Please try again.');
    }

    public function testExpiredPasswordResetFormReturnsToPasswordResetPage(): void
    {
        $response = $this->post('auth/processForgotPassword');

        $response->assertStatus(303);
        $response->assertRedirectTo(base_url('auth/forgot-password'));
        $response->assertSessionHas('error', 'This form expired. Please try again.');
    }

    public function testFreshPasswordResetTokenReachesValidation(): void
    {
        $security = config(Security::class);
        $token = bin2hex(random_bytes(16));

        $response = $this->withSession([$security->tokenName => $token])
            ->post('auth/processForgotPassword', [$security->tokenName => $token]);

        $response->assertRedirect();
        $response->assertSessionHas('errors');
    }

    public function testSessionWriteWithoutCsrfTokenIsRejected(): void
    {
        $this->expectException(SecurityException::class);
        $this->expectExceptionCode(403);
        $this->withSession(['isLoggedIn' => true, 'user_id' => 10, 'role' => 'admin'])
            ->post('dashboard/jobs/updateStatus/1', ['status' => 'In Progress']);
    }

    public function testStaffCanUpdateJobStatusWithCsrfToken(): void
    {
        config(Database::class)->tests['DBPrefix'] = '';
        $db = Database::connect('tests', false);
        $db->query('CREATE TABLE jobs (id INTEGER PRIMARY KEY, status TEXT)');
        $db->query("INSERT INTO jobs (id, status) VALUES (1, 'Pending')");
        $db->query('CREATE TABLE user_activity_logs (
            id INTEGER PRIMARY KEY, user_id INTEGER, activity_type TEXT, details TEXT,
            ip_address TEXT, user_agent TEXT, created_at TEXT
        )');

        $this->asStaff('technician')->post('dashboard/jobs/updateStatus/1', ['status' => 'In Progress'])
            ->assertRedirect();
        self::assertSame('In Progress', $db->table('jobs')->where('id', 1)->get()->getRowArray()['status']);
    }

    public function testAdministratorCannotChangeSuperadminStatus(): void
    {
        config(Database::class)->tests['DBPrefix'] = '';
        $db = Database::connect('tests', false);
        $db->query('CREATE TABLE admin_users (id INTEGER PRIMARY KEY, role TEXT, status TEXT)');
        $db->query("INSERT INTO admin_users (id, role, status) VALUES (1, 'superadmin', 'active')");
        $db->query('CREATE TABLE user_activity_logs (
            id INTEGER PRIMARY KEY, user_id INTEGER, activity_type TEXT, details TEXT,
            ip_address TEXT, user_agent TEXT, created_at TEXT
        )');

        $this->asStaff('admin')->post('dashboard/user-management/updateStatus/1', ['status' => 'suspended'])
            ->assertRedirectTo(base_url('dashboard/user-management'));
        self::assertSame('active', $db->table('admin_users')->where('id', 1)->get()->getRowArray()['status']);
    }

    private function asStaff(string $role): self
    {
        $security = config(Security::class);
        $token = bin2hex(random_bytes(16));

        return $this->withSession([
            'isLoggedIn' => true, 'user_id' => 10, 'role' => $role, $security->tokenName => $token,
        ])->withHeaders([$security->headerName => $token]);
    }
}
