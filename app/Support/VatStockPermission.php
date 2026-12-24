<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

final class VatStockPermission
{
    public const EDIT_DELETE_CACHE_KEY = 'vat_stock_edit_delete_for_users_enabled';

    public static function usersCanEditDelete(): bool
    {
        return (bool) Cache::get(self::EDIT_DELETE_CACHE_KEY, false);
    }

    public static function canCurrentUserEditDelete(): bool
    {
        return auth()->check() && (auth()->user()->isAdmin() || self::usersCanEditDelete());
    }
}
