<?php

namespace Tests\Feature\Auth;

use App\Enums\LoadStatus;
use App\Enums\UserRole;
use App\Models\Load;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RouteAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $sender;

    private User $driver;

    private User $platform;

    private User $tax;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        $this->sender = User::query()->where('role', UserRole::Sender->value)->firstOrFail();
        $this->driver = User::query()->where('role', UserRole::Driver->value)->firstOrFail();
        $this->platform = User::query()->where('role', UserRole::Platform->value)->firstOrFail();
        $this->tax = User::query()->where('role', UserRole::Tax->value)->firstOrFail();
    }

    public function test_guest_cannot_access_protected_routes(): void
    {
        $load = Load::query()->create([
            'sender_id' => $this->sender->id,
            'driver_id' => $this->driver->id,
            'total_amount' => 100_000,
            'status' => LoadStatus::Pending,
        ]);

        $this->postJson('/api/loads', [
            'driver_id' => $this->driver->id,
            'total_amount' => 100_000,
        ])->assertUnauthorized();

        $this->getJson('/api/wallet')->assertUnauthorized();
        $this->getJson("/api/loads/$load->id/transactions")->assertUnauthorized();
    }

    public function test_driver_and_platform_cannot_create_load(): void
    {
        Sanctum::actingAs($this->driver);
        $this->postJson('/api/loads', [
            'driver_id' => $this->driver->id,
            'total_amount' => 100_000,
        ])->assertForbidden();

        Sanctum::actingAs($this->platform);
        $this->postJson('/api/loads', [
            'driver_id' => $this->driver->id,
            'total_amount' => 100_000,
        ])->assertForbidden();
    }

    public function test_sender_can_create_load(): void
    {
        Sanctum::actingAs($this->sender);

        $this->postJson('/api/loads', [
            'driver_id' => $this->driver->id,
            'total_amount' => 100_000,
        ])->assertCreated();
    }

    public function test_sender_and_platform_cannot_complete_load_but_driver_can(): void
    {
        $load = $this->createPendingLoadAsSender();

        Sanctum::actingAs($this->sender);
        $this->postJson("/api/loads/$load->id/complete")->assertForbidden();

        Sanctum::actingAs($this->platform);
        $this->postJson("/api/loads/$load->id/complete")->assertForbidden();

        Sanctum::actingAs($this->driver);
        $response = $this->postJson("/api/loads/$load->id/complete");
        $this->assertNotSame(403, $response->status());
    }

    public function test_tax_cannot_view_load_but_sender_driver_platform_can(): void
    {
        $load = $this->createPendingLoadAsSender();

        Sanctum::actingAs($this->tax);
        $this->getJson("/api/loads/$load->id")->assertForbidden();

        Sanctum::actingAs($this->sender);
        $this->getJson("/api/loads/$load->id")->assertOk();

        Sanctum::actingAs($this->driver);
        $this->getJson("/api/loads/$load->id")->assertOk();

        Sanctum::actingAs($this->platform);
        $this->getJson("/api/loads/$load->id")->assertOk();
    }

    private function createPendingLoadAsSender(): Load
    {
        Sanctum::actingAs($this->sender);
        $response = $this->postJson('/api/loads', [
            'driver_id' => $this->driver->id,
            'total_amount' => 100_000,
        ]);

        $response->assertCreated();

        return Load::query()->findOrFail($response->json('data.id'));
    }
}
