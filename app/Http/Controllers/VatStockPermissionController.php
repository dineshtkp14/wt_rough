<?php

namespace App\Http\Controllers;

use App\Support\VatStockPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class VatStockPermissionController extends Controller
{
    public function update(Request $request)
    {
        abort_unless(auth()->check() && auth()->user()->isAdmin(), 403);

        Cache::forever(
            VatStockPermission::EDIT_DELETE_CACHE_KEY,
            $request->boolean('enabled')
        );

        return back()->with(
            'status',
            $request->boolean('enabled')
                ? 'Users can now edit and delete VAT stock.'
                : 'Users can no longer edit or delete VAT stock.'
        );
    }
}
