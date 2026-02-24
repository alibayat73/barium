<?php

namespace Tests\Feature\Financial;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WalletApiTest extends TestCase
{
    use RefreshDatabase;

    private User $sender;

    private User $driver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->sender = User::query()->where('role', UserRole::Sender->value)->firstOrFail();
        $this->driver = User::query()->where('role', UserRole::Driver->value)->firstOrFail();
    }

    public function test_wallet_endpoint_returns_authenticated_user_data(): void
    {
        Sanctum::actingAs($this->sender);

        $response = $this->getJson('/api/wallet');

        $response->assertOk()
            ->assertJsonPath('data.user_id', $this->sender->id)
            ->assertJsonPath('data.role', UserRole::Sender->value);

        $this->assertIsInt($response->json('data.balance'));
    }

    public function test_wallet_balance_reflects_created_load_funding(): void
    {
        Sanctum::actingAs($this->sender);
        $before = (int) $this->getJson('/api/wallet')->json('data.balance');

        $this->postJson('/api/loads', [
            'driver_id' => $this->driver->id,
            'total_amount' => 100_000,
        ])->assertCreated();

        $after = (int) $this->getJson('/api/wallet')->json('data.balance');
        $this->assertSame($before - 100_000, $after);
    }

    public function test_wallet_balance_reflects_settlement_after_completion(): void
    {
        Sanctum::actingAs($this->sender);
        $createResponse = $this->postJson('/api/loads', [
            'driver_id' => $this->driver->id,
            'total_amount' => 100_000,
        ]);
        $createResponse->assertCreated();

        $loadId = (int) $createResponse->json('data.id');

        Sanctum::actingAs($this->driver);
        $this->postJson("/api/loads/$loadId/complete")->assertOk();

        $driverWallet = $this->getJson('/api/wallet');
        $driverWallet->assertOk()
            ->assertJsonPath('data.user_id', $this->driver->id)
            ->assertJsonPath('data.balance', 90_000);
    }
}
