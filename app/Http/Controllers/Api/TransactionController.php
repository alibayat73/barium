<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TransactionIndexRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Load;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TransactionController extends Controller
{
    public function index(TransactionIndexRequest $request, Load $load): AnonymousResourceCollection
    {
        $transactions = $load->transactions()
            ->where('user_id', '=', auth()->id())
            ->when($request->filled('type'), fn(Builder $query): Builder => $query->where('type', $request->input('type')))
            ->when($request->filled('direction'), fn(Builder $query): Builder => $query->where('direction', $request->input('direction')))
            ->latest()
            ->get();

        return TransactionResource::collection($transactions);
    }
}
