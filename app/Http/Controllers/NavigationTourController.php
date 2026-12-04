<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NavigationTourController extends Controller
{
    public function showOnce(Request $request): JsonResponse
    {
        abort_if(config('control_center.tenant_login'), 404);

        $firstVisit = DB::table('navigation_tour_views')->insertOrIgnore([
            'user_id' => $request->user()->getAuthIdentifier(),
            'shown_at' => now(),
        ]);

        return response()->json(['show' => $firstVisit === 1])
            ->header('Cache-Control', 'private, no-store');
    }
}
