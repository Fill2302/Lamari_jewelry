<?php

namespace App\Jobs;

use App\Models\CustomerTryOn;
use App\Services\GeminiVirtualTryOnService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

class GenerateCustomerTryOn implements ShouldQueue
{
    use Queueable;

    public int $timeout = 210;

    public int $tries = 1;

    public function __construct(public int $tryOnId) {}

    public function handle(GeminiVirtualTryOnService $service): void
    {
        $tryOn = CustomerTryOn::findOrFail($this->tryOnId);
        if ($tryOn->expires_at->isPast()) {
            return;
        }
        $tryOn->update(['status' => 'processing', 'message' => null]);
        try {
            $tryOn->update(['status' => 'completed', 'output_path' => $service->generate($tryOn)]);
        } catch (Throwable $exception) {
            report($exception);
            $tryOn->update(['status' => 'failed', 'message' => Str::limit($exception->getMessage(), 500)]);
        }
    }
}
