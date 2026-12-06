<?php

namespace App\Filters;

use CodeIgniter\Filters\CSRF;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\Security\Exceptions\SecurityException;

class AuthFormCsrfFilter extends CSRF
{
    public function before(RequestInterface $request, $arguments = null): ?RedirectResponse
    {
        if (!$request instanceof IncomingRequest) {
            return null;
        }

        try {
            service('security')->verify($request);
        } catch (SecurityException) {
            $page = ($arguments[0] ?? null) === 'forgot-password' ? 'auth/forgot-password' : 'auth/login';

            return redirect()->to(site_url($page), 303)
                ->with('error', 'This form expired. Please try again.')
                ->withCookies();
        }

        return null;
    }
}
