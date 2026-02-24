<?php

namespace Tests\Feature\Financial;

use App\Enums\TransactionDirection;
use App\Enums\TransactionType;
use App\Enums\UserRole;
use App\Models\Load;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LoadTransactionsTest extends TestCase
{
    use RefreshDatabase;

    private User $sender;

    private User $driver;

    private User $platform;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->sender = User::query()->where('role', UserRole::Sender->value)->firstOrFail();
        $this->driver = User::query()->where('role', UserRole::Driver->value)->firstOrFail();
        $this->platform = User::query()->where('role', UserRole::Platform->value)->firstOrFail();
    }

    public function test_sender_can_list_own_transactions_for_load(): void
    {
        $load = $this->createAndCompleteLoad();

        Sanctum::actingAs($this->sender);
        $response = $this->getJson("/api/loads/$load->id/transactions");

        $response->assertOk()->assertJsonCount(1, 'data');
        $this->assertSame(TransactionType::LoadFunding->value, $response->json('data.0.type'));
    }

    public function test_driver_can_list_own_transactions_for_load(): void
    {
        $load = $this->createAndCompleteLoad();

        Sanctum::actingAs($this->driver);
        $response = $this->getJson("/api/loads/$load->id/transactions");

        $response->assertOk()->assertJsonCount(1, 'data');
        $this->assertSame(TransactionType::DriverPayout->value, $response->json('data.0.type'));
    }

    public function test_platform_cannot_list_load_transactions(): void
    {
        $load = $this->createAndCompleteLoad();

        Sanctum::actingAs($this->platform);
        $this->getJson("/api/loads/$load->id/transactions")->assertForbidden();
    }

    public function test_transaction_results_are_scoped_to_authenticated_user(): void
    {
        $load = $this->createAndCompleteLoad();

        Sanctum::actingAs($this->sender);
        $senderResponse = $this->getJson("/api/loads/$load->id/transactions");

        Sanctum::actingAs($this->driver);
        $driverResponse = $this->getJson("/api/loads/$load->id/transactions");

        $this->assertCount(1, $senderResponse->json('data'));
        $this->assertCount(1, $driverResponse->json('data'));
        $this->assertNotSame($senderResponse->json('data.0.type'), $driverResponse->json('data.0.type'));
    }

    public function test_type_filter_works(): void
    {
        $load = $this->createAndCompleteLoad();

        Sanctum::actingAs($this->driver);

        $this->getJson("/api/loads/$load->id/transactions?type=".TransactionType::DriverPayout->value)
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson("/api/loads/$load->id/transactions?type=".TransactionType::TaxAllocation->value)
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_direction_filter_works(): void
    {
        $load = $this->createAndCompleteLoad();

        Sanctum::actingAs($this->driver);

        $this->getJson("/api/loads/$load->id/transactions?direction=".TransactionDirection::Credit->value)
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson("/api/loads/$load->id/transactions?direction=".TransactionDirection::Debit->value)
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_invalid_filter_value_returns_422(): void
    {
        $load = $this->createAndCompleteLoad();

        Sanctum::actingAs($this->sender);
        $this->getJson("/api/loads/$load->id/transactions?type=invalid")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['type']);
    }

    private function createAndCompleteLoad(): Load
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

        return Load::query()->findOrFail($loadId);
    }
}
