<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class GeminiKeySetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_accepts_current_gemini_authorization_keys(): void
    {
        config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
        Storage::fake('local');
        $nonce = str_repeat('a', 64);
        Cache::put('gemini-key-setup:'.hash('sha256', $nonce), hash('sha256', $nonce), now()->addMinutes(15));
        $url = URL::temporarySignedRoute('gemini-key.store', now()->addMinutes(15), ['nonce' => $nonce]);
        $key = 'AQ.'.str_repeat('Ab1_', 40);

        $this->post($url, ['api_key' => $key])
            ->assertOk()
            ->assertSee('Ключ безпечно збережено');

        $encrypted = Storage::disk('local')->get("private/gemini-key-setup/{$nonce}.enc");
        $this->assertSame($key, Crypt::decryptString($encrypted));
    }
}
