<?php

namespace App\Http\Controllers;

use App\Services\Pages;

class Page extends Controller
{
    public function __invoke()
    {
        return app(Pages::class)->show(request()->route()->getName(), request()->route('id'));
    }
}
