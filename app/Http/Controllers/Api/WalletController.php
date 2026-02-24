<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\WalletResource;

class WalletController extends Controller
{
    public function show(): WalletResource
    {
        return WalletResource::make(auth()->user());
    }
}
