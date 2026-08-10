<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class GeminiKeySetupController extends Controller
{
    public function show(Request $request): View
    {
        abort_unless($this->isActive($request), 410);

        return view('internal.gemini-key-setup');
    }

    public function store(Request $request): Response
    {
        abort_unless($this->isActive($request), 410);

        $validated = $request->validate([
            'api_key' => ['required', 'string', 'min:30', 'max:512', 'regex:/^(?:AIza|AQ\.)[A-Za-z0-9._~-]+$/'],
        ], ['api_key.regex' => 'Перевірте, чи повністю скопійовано ключ Gemini.']);

        Storage::disk('local')->put(
            'private/gemini-key-setup/'.$request->query('nonce').'.enc',
            Crypt::encryptString($validated['api_key']),
        );
        Cache::forget($this->cacheKey($request));

        return response()->view('internal.gemini-key-saved', status: 200)
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function isActive(Request $request): bool
    {
        $nonce = (string) $request->query('nonce');

        return preg_match('/^[a-f0-9]{64}$/', $nonce) === 1
            && hash_equals((string) Cache::get($this->cacheKey($request)), hash('sha256', $nonce));
    }

    private function cacheKey(Request $request): string
    {
        return 'gemini-key-setup:'.hash('sha256', (string) $request->query('nonce'));
    }
}
