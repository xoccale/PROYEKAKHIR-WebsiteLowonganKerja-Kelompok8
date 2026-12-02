<?php

namespace App\Http\Controllers\Seeker;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class SeekerDashboardController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        return to_route('app.dashboard');
    }
}
