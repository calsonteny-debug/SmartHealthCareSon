<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\DashboardController as Web;

class DashboardController extends Controller
{
    public function summary() { return Web::summary(); }
}
