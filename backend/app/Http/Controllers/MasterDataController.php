<?php

namespace App\Http\Controllers;

use App\Http\Resources\AreaResource;
use App\Http\Resources\IndustryResource;
use App\Models\Area;
use App\Models\Industry;

class MasterDataController extends Controller
{
    public function industries()
    {
        return IndustryResource::collection(Industry::query()->orderBy('name')->get());
    }

    public function areas()
    {
        return AreaResource::collection(Area::query()->orderBy('name')->get());
    }
}
