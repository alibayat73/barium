<?php

namespace App\Events;

use App\Models\Load;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LoadRequested
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly Load $load) {}
}
