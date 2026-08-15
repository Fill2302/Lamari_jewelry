<?php

namespace Tests\Feature;

use App\Models\IntegrationCredential;
use App\Services\NovaPoshtaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NovaPoshtaAddressDeliveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_streets_are_loaded_from_nova_poshta_and_can_be_verified_for_the_selected_city(): void
    {
        IntegrationCredential::updateOrCreate(['provider' => 'nova_poshta'], [
            'api_key' => 'test-key',
            'is_active' => true,
        ]);

        $cityRef = '11111111-1111-4111-8111-111111111111';
        $streetRef = '22222222-2222-4222-8222-222222222222';

        Http::fake([
            'api.novaposhta.ua/*' => Http::response([
                'success' => true,
                'data' => [[
                    'Ref' => $streetRef,
                    'CityRef' => $cityRef,
                    'Description' => 'Хрещатик',
                    'StreetsType' => 'вул.',
                ]],
            ]),
        ]);

        $service = $this->app->make(NovaPoshtaService::class);
        $streets = $service->streets($cityRef, 'Хрещ');

        $this->assertSame([[
            'ref' => $streetRef,
            'city_ref' => $cityRef,
            'name' => 'вул. Хрещатик',
            'type' => 'вул.',
        ]], $streets);
        $this->assertSame($streets[0], $service->street($cityRef, $streetRef));
        $this->assertNull($service->street('33333333-3333-4333-8333-333333333333', $streetRef));

        Http::assertSent(fn ($request): bool => $request['modelName'] === 'AddressGeneral'
            && $request['calledMethod'] === 'getStreet'
            && $request['methodProperties']['CityRef'] === $cityRef
            && $request['methodProperties']['FindByString'] === 'Хрещ');
    }
}
