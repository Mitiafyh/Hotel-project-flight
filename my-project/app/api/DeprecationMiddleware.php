<?php
namespace app\api;
use Flight;
class DeprecationMiddleware
{
    private string $version;
    public function __construct(string $version){
        $this->version = $version;
    }
    public function before(): void
    {
        $r = Flight::response();
        $r->header('Deprecation', 'true');
        $r->header('Sunset', 'Wed, 30 Jun 2027 23:59:59 GMT');
        $r->header('Link', '</api/v2>; rel="successor-version"');
        $r->header('X-API-Version', $this->version);
    }
}
