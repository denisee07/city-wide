<?php

namespace App\Http\Controllers\Resident;

use App\Http\Controllers\Controller;
use App\Models\Barangay;
use Illuminate\View\View;

class MapController extends Controller
{
    public function index(): View
    {
        /* Open on the resident's own barangay when one is on file; the view
           offers a "Whole city" toggle to widen the map to all 18. */
        $barangay = auth()->user()?->barangay;

        [$latitude, $longitude] = $barangay
            ? $barangay->coordinate()
            : Barangay::CITY_CENTER;

        return view('resident.map.index', [
            'latitude'  => $latitude,
            'longitude' => $longitude,
            'zoom'      => $barangay ? 14 : Barangay::CITY_ZOOM,
            'focusBarangay' => $barangay ? [
                'id'    => $barangay->id,
                'label' => $barangay->label,
                'short' => $barangay->short_label,
                'lat'   => $barangay->latitude,
                'lng'   => $barangay->longitude,
            ] : null,
        ]);
    }
}
