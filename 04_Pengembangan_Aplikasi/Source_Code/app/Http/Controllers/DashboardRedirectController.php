<?php

namespace App\Http\Controllers;

class DashboardRedirectController extends Controller
{
    public function __invoke()
    {
        return redirect()->route(auth()->user()->homeRoute());
    }
}
