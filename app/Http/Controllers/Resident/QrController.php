<?php

namespace App\Http\Controllers\Resident;

use App\Http\Controllers\Controller;
use App\Support\QrCode;
use Illuminate\View\View;

class QrController extends Controller
{
    public function show(): View
    {
        $user = auth()->user();
        $code = $user->ensureQrCode();

        return view('resident.qr.show', [
            'user' => $user,
            'qrSvg' => QrCode::svg($code),
        ]);
    }
}
