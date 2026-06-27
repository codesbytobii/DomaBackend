<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;

abstract class Controller
{
    // Enables $this->authorize(...) (policies) and $this->validate(...) in all controllers.
    use AuthorizesRequests, ValidatesRequests;
}
