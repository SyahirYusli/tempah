<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Support\CurrentFaculty;
use Illuminate\Http\JsonResponse;

class FacilityController extends Controller
{
    public function index(CurrentFaculty $faculty): JsonResponse
    {
        $facilities = Facility::where('tenant_id', $faculty->id())
            ->with('building')
            ->orderBy('name')
            ->get()
            ->map(fn (Facility $facility) => [
                'uuid' => $facility->uuid,
                'name' => $facility->name,
                'type' => $facility->type,
                'building' => $facility->building->name,
                'capacity' => $facility->capacity,
                'hours' => $facility->hours(),
            ]);

        return response()->json([
            'faculty' => $faculty->name(),
            'data' => $facilities,
        ]);
    }
}
