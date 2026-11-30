<?php

namespace App\Filters;

use App\Libraries\PrintingDevelopmentAccess;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class PrintingDevelopment implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! auth()->loggedIn() || ! (new PrintingDevelopmentAccess())->allows(auth()->user())) {
            return service('response')->setStatusCode(403)->setJSON([
                'success' => false, 'messages' => 'Modul pengembangan hanya untuk akun pengujian terdaftar.',
            ]);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return $response;
    }
}