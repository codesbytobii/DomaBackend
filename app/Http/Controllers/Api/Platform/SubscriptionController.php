<?php

namespace App\Http\Controllers\Api\Platform;

use App\Http\Controllers\Controller;
use App\Http\Resources\PlatformSchoolResource;
use App\Models\School;

class SubscriptionController extends Controller
{
    public function index()
    {
        return PlatformSchoolResource::collection(School::orderByDesc('mrr')->get());
    }
}
