<?php

namespace App\Http\Controllers;

use App\Services\Seo;

abstract class Controller
{
    protected function seo(): Seo
    {
        return app(Seo::class);
    }
}
