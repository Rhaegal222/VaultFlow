<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\AppControl\AppVersionService;
use App\Data\AppControl\CheckAppVersionData;
use App\Data\AppControl\UpdateAppVersionData;

class VersionController extends Controller
{
    public function check(Request $request)
    {
        // Validazione base
        $request->validate([
            'app_version' => 'required|string',
            'platform' => 'required|string',
        ]);

        $data = CheckAppVersionData::from($request->all());
        $result = AppVersionService::check($data);

        return response()->json([
            'success' => true,
            'data' => $result,
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'app_version' => 'required|string',
            'platform' => 'required|string',
        ]);

        $data = UpdateAppVersionData::from($request->all());
        AppVersionService::update($data);

        return response()->json([
            'success' => true,
            'message' => 'Version tracked successfully',
        ]);
    }
}
