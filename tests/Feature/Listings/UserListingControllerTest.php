<?php

namespace Tests\Feature\Listings;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserListingControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_authenticated_user_can_fetch_their_own_listings(): void
    {
        Listing::factory()->count(3)->create(['user_id' => $this->user->id, 'status' => 'available']);
        Listing::factory()->count(2)->create(['user_id' => $this->user->id, 'status' => 'draft']);
        Listing::factory()->count(1)->create(); // Listing by another user

        $response = $this->actingAs($this->user, 'sanctum')->getJson(route('me.listings.index'));

        $response->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('data.0.user.id', $this->user->id);
    }

    public function test_user_can_filter_their_listings_by_status(): void
    {
        Listing::factory()->create(['user_id' => $this->user->id, 'status' => 'available']);
        Listing::factory()->create(['user_id' => $this->user->id, 'status' => 'draft']);
        Listing::factory()->create(['user_id' => $this->user->id, 'status' => 'sold']);

        $this->actingAs($this->user, 'sanctum')
            ->getJson(route('me.listings.index', ['status' => 'draft']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'draft');

        $this->actingAs($this->user, 'sanctum')
            ->getJson(route('me.listings.index', ['status' => 'sold']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'sold');
    }

    public function test_unauthenticated_user_cannot_access_me_listings(): void
    {
        $this->getJson(route('me.listings.index'))->assertStatus(401);
    }

    public function test_user_can_mark_their_own_listing_as_sold(): void
    {
        $listing = Listing::factory()->create(['user_id' => $this->user->id, 'status' => 'available']);

        $response = $this->actingAs($this->user, 'sanctum')
            ->patchJson(route('me.listings.mark-sold', $listing));

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'sold');

        $this->assertDatabaseHas('listings', ['id' => $listing->id, 'status' => 'sold']);
    }

    public function test_user_cannot_mark_another_users_listing_as_sold(): void
    {
        $otherUser = User::factory()->create();
        $listing = Listing::factory()->create(['user_id' => $otherUser->id, 'status' => 'available']);

        $this->actingAs($this->user, 'sanctum')
            ->patchJson(route('me.listings.mark-sold', $listing))
            ->assertStatus(403); // Or 404 if route model binding with scoping fails earlier

        $this->assertDatabaseHas('listings', ['id' => $listing->id, 'status' => 'available']);
    }

    public function test_user_cannot_mark_already_sold_listing_as_sold_again(): void
    {
        $listing = Listing::factory()->create(['user_id' => $this->user->id, 'status' => 'sold']);

        $this->actingAs($this->user, 'sanctum')
            ->patchJson(route('me.listings.mark-sold', $listing))
            ->assertStatus(400) // Bad Request
            ->assertJson(['message' => 'Listing is already marked as sold.']);
    }
}
