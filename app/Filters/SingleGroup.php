<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class SingleGroup implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = auth()->user();
        if ($user === null) {
            return null; // Autentikasi dan redirect tetap milik Shield/CORE.
        }

        $groups = $user->getGroups();
        if (! is_array($groups) || ! array_is_list($groups) || count($groups) !== 1
            || ! is_string($groups[0]) || ! isset(config('AuthGroups')->groups[$groups[0]])) {
            return service('response')->setStatusCode(403)->setBody('Akun wajib memiliki tepat satu group terdaftar.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return $response;
    }
}