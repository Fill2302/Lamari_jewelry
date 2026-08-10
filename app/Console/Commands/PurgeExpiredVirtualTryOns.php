<?php

namespace App\Console\Commands;

use App\Models\CustomerTryOn;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PurgeExpiredVirtualTryOns extends Command
{
    protected $signature = 'virtual-try-ons:purge';

    protected $description = 'Delete expired customer virtual try-on photos and records';

    public function handle(): int
    {
        CustomerTryOn::where('expires_at', '<=', now())->chunkById(100, function ($items): void {
            foreach ($items as $item) {
                Storage::disk('local')->deleteDirectory("virtual-try-ons/{$item->token}");
                $item->delete();
            }
        });

        return self::SUCCESS;
    }
}
