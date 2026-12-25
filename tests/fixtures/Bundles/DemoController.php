<?php

namespace Nip\Application\Tests\Fixtures\Bundles;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DemoController
{
    public function show(Request $request, int $id): Response
    {
        return new Response($request->attributes->get('_route') . ' ' . $id . ' ' . $request->attributes->get('from'));
    }

    public function stream(): Response
    {
        return new StreamedResponse(function () {
            echo 'streamed';
        });
    }
}
