<?php

namespace App\Filters;

use App\Libraries\PrintingAccess;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class PrintingAction implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! is_array($arguments) || ! array_is_list($arguments) || count($arguments) !== 1 || ! is_string($arguments[0])
            || ! (new PrintingAccess())->allows($arguments[0], auth()->user())) {
            return service('response')->setStatusCode(403)->setBody('Forbidden');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return $response;
    }
}