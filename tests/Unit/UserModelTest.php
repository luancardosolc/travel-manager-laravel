<?php

namespace Tests\Unit;

use App\Models\User;
use App\Models\TravelRequest;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

/**
 * Unit tests for User model and authorization logic
 */
class UserModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_roles_constants()
    {
        $this->assertEquals('user', User::ROLE_USER);
        $this->assertEquals('approver', User::ROLE_APPROVER);
        $this->assertEquals('admin', User::ROLE_ADMIN);
    }

    public function test_get_roles_returns_all_available_roles()
    {
        $expectedRoles = ['user', 'approver', 'admin'];
        $this->assertEquals($expectedRoles, User::getRoles());
    }

    public function test_user_role_check_methods()
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        $approver = User::factory()->create(['role' => User::ROLE_APPROVER]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        // Test isUser method
        $this->assertTrue($user->isUser());
        $this->assertFalse($approver->isUser());
        $this->assertFalse($admin->isUser());

        // Test isApprover method
        $this->assertFalse($user->isApprover());
        $this->assertTrue($approver->isApprover());
        $this->assertFalse($admin->isApprover());

        // Test isAdmin method
        $this->assertFalse($user->isAdmin());
        $this->assertFalse($approver->isAdmin());
        $this->assertTrue($admin->isAdmin());
    }

    public function test_can_approve_requests_permission()
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        $approver = User::factory()->create(['role' => User::ROLE_APPROVER]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->assertFalse($user->canApproveRequests());
        $this->assertTrue($approver->canApproveRequests());
        $this->assertTrue($admin->canApproveRequests());
    }

    public function test_can_manage_users_permission()
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        $approver = User::factory()->create(['role' => User::ROLE_APPROVER]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->assertFalse($user->canManageUsers());
        $this->assertFalse($approver->canManageUsers());
        $this->assertTrue($admin->canManageUsers());
    }

    public function test_user_travel_request_relationships()
    {
        $requester = User::factory()->create();
        $traveler = User::factory()->create();
        $approver = User::factory()->create(['role' => User::ROLE_APPROVER]);

        // Create travel requests with different relationships
        $requestedByUser = TravelRequest::factory()->create([
            'user_id' => $requester->id,
            'traveler_id' => $traveler->id,
        ]);

        $travelForUser = TravelRequest::factory()->create([
            'user_id' => $traveler->id,
            'traveler_id' => $requester->id,
        ]);

        $approvedByUser = TravelRequest::factory()->create([
            'user_id' => $requester->id,
            'traveler_id' => $requester->id,
            'status' => TravelRequest::STATUS_APPROVED,
            'approved_by' => $approver->id,
        ]);

        // Test relationships
        $this->assertEquals(2, $requester->travelRequests()->count());
        $this->assertEquals(2, $requester->requestedTravels()->count());
        $this->assertEquals(2, $requester->travelsAsTraveler()->count());
        $this->assertEquals(0, $requester->approvedRequests()->count());

        $this->assertEquals(1, $traveler->travelRequests()->count());
        $this->assertEquals(1, $traveler->requestedTravels()->count());
        $this->assertEquals(1, $traveler->travelsAsTraveler()->count());
        $this->assertEquals(0, $traveler->approvedRequests()->count());

        $this->assertEquals(0, $approver->travelRequests()->count());
        $this->assertEquals(0, $approver->requestedTravels()->count());
        $this->assertEquals(0, $approver->travelsAsTraveler()->count());
        $this->assertEquals(1, $approver->approvedRequests()->count());
    }

    public function test_user_factory_creates_valid_users()
    {
        $user = User::factory()->create();

        $this->assertNotNull($user->id);
        $this->assertNotNull($user->name);
        $this->assertNotNull($user->email);
        $this->assertNotNull($user->password);
        $this->assertEquals(User::ROLE_USER, $user->role);
    }

    public function test_user_factory_can_create_different_roles()
    {
        $approver = User::factory()->create(['role' => User::ROLE_APPROVER]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->assertTrue($approver->isApprover());
        $this->assertTrue($admin->isAdmin());
    }

    public function test_user_fillable_attributes()
    {
        $userData = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'hashed_password',
            'role' => User::ROLE_APPROVER,
        ];

        $user = new User($userData);

        $this->assertEquals('Test User', $user->name);
        $this->assertEquals('test@example.com', $user->email);
        // Password gets hashed automatically by the cast
        $this->assertTrue(Hash::check('hashed_password', $user->password));
        $this->assertEquals(User::ROLE_APPROVER, $user->role);
    }

    public function test_user_hidden_attributes()
    {
        $user = User::factory()->create();
        $userArray = $user->toArray();

        $this->assertArrayNotHasKey('password', $userArray);
        $this->assertArrayNotHasKey('remember_token', $userArray);
    }

    public function test_password_is_hashed_automatically()
    {
        $user = User::factory()->create(['password' => 'plain_password']);

        $this->assertNotEquals('plain_password', $user->getAuthPassword());
        $this->assertTrue(password_verify('plain_password', $user->getAuthPassword()));
    }

    public function test_user_can_have_multiple_tokens()
    {
        $user = User::factory()->create();

        $token1 = $user->createToken('test_token_1');
        $token2 = $user->createToken('test_token_2');

        $this->assertNotEquals($token1->plainTextToken, $token2->plainTextToken);
        $this->assertEquals(2, $user->tokens()->count());
    }

    public function test_user_can_revoke_tokens()
    {
        $user = User::factory()->create();

        $token1 = $user->createToken('test_token_1');
        $token2 = $user->createToken('test_token_2');

        $this->assertEquals(2, $user->tokens()->count());

        $user->tokens()->delete();

        $this->assertEquals(0, $user->tokens()->count());
    }
}