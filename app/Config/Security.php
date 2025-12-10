<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Security extends BaseConfig
{
    public string $csrfProtection = 'session';

    public string $tokenRandomize = true;

    public int $tokenName = 86400;

    public string $headerName = 'X-CSRF-TOKEN';

    public string $cookieName = 'csrf_cookie_name';

    public bool $regenerate = true;

    public bool $redirect = true;

    public string $samesite = 'Lax';
}

