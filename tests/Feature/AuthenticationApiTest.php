<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Integration tests for Authentication API endpoints
 */
class AuthenticationApiTest extends TestCase
{
    use RefreshDatabase;
    
    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Cache::flush();
    }

    public function test_user_can_register_successfully()
    {
        $userData = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123456',
            'role' => User::ROLE_USER,
        ];

        $response = $this->postJson('/api/v1/auth/register', $userData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'role',
                    ],
                    'token',
                    'token_type',
                ]
            ])
            ->assertJson([
                'success' => true,
                'message' => 'User registered successfully',
                'data' => [
                    'user' => [
                        'name' => 'Test User',
                        'email' => 'test@example.com',
                        'role' => User::ROLE_USER,
                    ],
                    'token_type' => 'Bearer',
                ]
            ]);

        $this->assertDatabaseHas('users', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'role' => User::ROLE_USER,
        ]);

        // Verify password is hashed
        $user = User::where('email', 'test@example.com')->first();
        $this->assertTrue(Hash::check('password123456', $user->password));
    }

    public function test_user_can_register_as_approver()
    {
        $userData = [
            'name' => 'Approver User',
            'email' => 'approver@example.com',
            'password' => 'password123456',
            'role' => User::ROLE_APPROVER,
        ];

        $response = $this->postJson('/api/v1/auth/register', $userData);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'role' => User::ROLE_APPROVER,
                    ]
                ]
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'approver@example.com',
            'role' => User::ROLE_APPROVER,
        ]);
    }

    public function test_registration_defaults_to_user_role()
    {
        $userData = [
            'name' => 'Default User',
            'email' => 'default@example.com',
            'password' => 'password123456',
            // No role specified
        ];

        $response = $this->postJson('/api/v1/auth/register', $userData);

        $response->assertStatus(201)
            ->assertJson([
                'data' => [
                    'user' => [
                        'role' => User::ROLE_USER,
                    ]
                ]
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'default@example.com',
            'role' => User::ROLE_USER,
        ]);
    }

    public function test_registration_validation_errors()
    {
        $testCases = [
            // Missing name
            [
                'data' => [
                    'email' => 'test@example.com',
                    'password' => 'password123456',
                ],
                'expectedField' => 'name'
            ],
            // Missing email
            [
                'data' => [
                    'name' => 'Test User',
                    'password' => 'password123456',
                ],
                'expectedField' => 'email'
            ],
            // Invalid email
            [
                'data' => [
                    'name' => 'Test User',
                    'email' => 'invalid-email',
                    'password' => 'password123456',
                ],
                'expectedField' => 'email'
            ],
            // Short password
            [
                'data' => [
                    'name' => 'Test User',
                    'email' => 'test@example.com',
                    'password' => '123',
                ],
                'expectedField' => 'password'
            ],
        ];

        foreach ($testCases as $testCase) {
            $response = $this->postJson('/api/v1/auth/register', $testCase['data']);
            $response->assertStatus(422)
                ->assertJsonValidationErrors($testCase['expectedField']);
        }
    }

    public function test_registration_with_duplicate_email_fails()
    {
        User::factory()->create(['email' => 'existing@example.com']);

        $userData = [
            'name' => 'New User',
            'email' => 'existing@example.com',
            'password' => 'password123456',
        ];

        $response = $this->postJson('/api/v1/auth/register', $userData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_user_can_login_with_valid_credentials()
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => Hash::make('password123'),
        ]);

        $loginData = [
            'email' => 'login@example.com',
            'password' => 'password123',
        ];

        $response = $this->postJson('/api/v1/auth/login', $loginData);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'role',
                    ],
                    'token',
                    'token_type',
                ]
            ])
            ->assertJson([
                'success' => true,
                'message' => 'User logged in successfully',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'role' => $user->role,
                    ],
                    'token_type' => 'Bearer',
                ]
            ]);

        // Verify token was created
        $this->assertNotEmpty($response->json('data.token'));
    }

    public function test_login_with_invalid_credentials_fails()
    {
        User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('correct_password'),
        ]);

        $loginData = [
            'email' => 'test@example.com',
            'password' => 'wrong_password',
        ];

        $response = $this->postJson('/api/v1/auth/login', $loginData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_login_with_nonexistent_email_fails()
    {
        $loginData = [
            'email' => 'nonexistent@example.com',
            'password' => 'password123',
        ];

        $response = $this->postJson('/api/v1/auth/login', $loginData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_login_validation_errors()
    {
        $testCases = [
            // Missing email
            [
                'data' => ['password' => 'password123'],
                'expectedField' => 'email'
            ],
            // Missing password
            [
                'data' => ['email' => 'test@example.com'],
                'expectedField' => 'password'
            ],
            // Invalid email format
            [
                'data' => ['email' => 'invalid-email', 'password' => 'password123'],
                'expectedField' => 'email'
            ],
        ];

        foreach ($testCases as $testCase) {
            $response = $this->postJson('/api/v1/auth/login', $testCase['data']);
            $response->assertStatus(422)
                ->assertJsonValidationErrors($testCase['expectedField']);
        }
    }

    public function test_login_revokes_existing_tokens()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
        ]);

        // Create some existing tokens
        $token1 = $user->createToken('token1')->plainTextToken;
        $token2 = $user->createToken('token2')->plainTextToken;

        $this->assertEquals(2, $user->tokens()->count());

        // Login
        $loginData = [
            'email' => 'test@example.com',
            'password' => 'password123',
        ];

        $response = $this->postJson('/api/v1/auth/login', $loginData);

        $response->assertStatus(200);

        // Verify only one token exists (the new one)
        $this->assertEquals(1, $user->fresh()->tokens()->count());

        // Verify old tokens are invalid
        $response = $this->withHeader('Authorization', 'Bearer ' . $token1)
            ->getJson('/api/v1/auth/me');
        $response->assertStatus(401);
    }

    public function test_authenticated_user_can_get_profile()
    {
        $user = User::factory()->create([
            'name' => 'Profile User',
            'email' => 'profile@example.com',
            'role' => User::ROLE_APPROVER,
        ]);

        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/auth/me');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'name' => 'Profile User',
                        'email' => 'profile@example.com',
                        'role' => User::ROLE_APPROVER,
                    ]
                ]
            ]);
    }

    public function test_unauthenticated_user_cannot_get_profile()
    {
        $response = $this->getJson('/api/v1/auth/me');
        $response->assertStatus(401);
    }

    public function test_user_can_logout()
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        // Verify token exists before logout
        $this->assertEquals(1, $user->fresh()->tokens()->count());

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/auth/logout');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'User logged out successfully',
            ]);

        // Verify token is invalid after logout by checking database directly
        $freshUser = User::find($user->id);
        $this->assertEquals(0, $freshUser->tokens()->count());
        
        // Clear any cached data that might interfere
        \Illuminate\Support\Facades\Cache::flush();
        
        $this->refreshApplication();

        // Try to use the token again - should fail
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/auth/me');
        
        // Debug: Check what the response actually contains
        if ($response->status() !== 401) {
            dump('Response status: ' . $response->status());
            dump('Response content: ' . $response->getContent());
            dump('Token count after logout: ' . $freshUser->tokens()->count());
        }
        
        $response->assertStatus(401);
    }

    public function test_user_can_logout_from_all_devices()
    {
        $user = User::factory()->create();
        $token1 = $user->createToken('device1')->plainTextToken;
        $token2 = $user->createToken('device2')->plainTextToken;

        $this->assertEquals(2, $user->tokens()->count());

        $response = $this->withHeader('Authorization', 'Bearer ' . $token1)
            ->postJson('/api/v1/auth/logout-all');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'User logged out from all devices successfully',
            ]);

        // Verify all tokens are invalid
        $freshUser = User::find($user->id);
        $this->assertEquals(0, $freshUser->tokens()->count());

        // Clear any cached data that might interfere
        
        \Illuminate\Support\Facades\Cache::flush();
        $this->app['auth']->forgetGuards();

        $response = $this->withHeader('Authorization', 'Bearer ' . $token1)
            ->getJson('/api/v1/auth/me');
        $response->assertStatus(401);

        // Create a new test client to ensure fresh authentication state
        $this->refreshApplication();

        $response = $this->withHeader('Authorization', 'Bearer ' . $token2)
            ->getJson('/api/v1/auth/me');
        $response->assertStatus(401);
    }

    public function test_logout_endpoints_require_authentication()
    {
        $response = $this->postJson('/api/v1/auth/logout');
        $response->assertStatus(401);

        $response = $this->postJson('/api/v1/auth/logout-all');
        $response->assertStatus(401);
    }

    public function test_invalid_token_is_rejected()
    {
        $response = $this->withHeader('Authorization', 'Bearer invalid_token')
            ->getJson('/api/v1/auth/me');
        $response->assertStatus(401);
    }

    public function test_malformed_authorization_header_is_rejected()
    {
        $response = $this->withHeader('Authorization', 'InvalidFormat')
            ->getJson('/api/v1/auth/me');
        $response->assertStatus(401);
    }

    public function test_complete_authentication_flow()
    {
        // 1. Register
        $userData = [
            'name' => 'Flow Test User',
            'email' => 'flow@example.com',
            'password' => 'password123456',
            'role' => User::ROLE_USER,
        ];

        $registerResponse = $this->postJson('/api/v1/auth/register', $userData);
        $registerResponse->assertStatus(201);

        $registrationToken = $registerResponse->json('data.token');

        // 2. Use token to access profile
        $profileResponse = $this->withHeader('Authorization', 'Bearer ' . $registrationToken)
            ->getJson('/api/v1/auth/me');
        $profileResponse->assertStatus(200);

        // 3. Login (should revoke registration token)
        $loginData = [
            'email' => 'flow@example.com',
            'password' => 'password123456',
        ];

        $loginResponse = $this->postJson('/api/v1/auth/login', $loginData);
        $loginResponse->assertStatus(200);

        $loginToken = $loginResponse->json('data.token');

        $this->app['auth']->forgetGuards();

        // 4. Verify registration token is no longer valid
        $oldTokenResponse = $this->withHeader('Authorization', 'Bearer ' . $registrationToken)
            ->getJson('/api/v1/auth/me');
        $oldTokenResponse->assertStatus(401);

        // 5. Verify new token works
        $newTokenResponse = $this->withHeader('Authorization', 'Bearer ' . $loginToken)
            ->getJson('/api/v1/auth/me');
        $newTokenResponse->assertStatus(200);

        // 6. Logout
        $logoutResponse = $this->withHeader('Authorization', 'Bearer ' . $loginToken)
            ->postJson('/api/v1/auth/logout');
        $this->app['auth']->forgetGuards();
        $logoutResponse->assertStatus(200);

        // 7. Verify token is invalid after logout
        $afterLogoutResponse = $this->withHeader('Authorization', 'Bearer ' . $loginToken)
            ->getJson('/api/v1/auth/me');
        $afterLogoutResponse->assertStatus(401);
    }

    public function test_user_profile_does_not_expose_sensitive_data()
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/auth/me');

        $response->assertStatus(200);

        $userData = $response->json('data.user');

        // Verify sensitive data is not exposed
        $this->assertArrayNotHasKey('password', $userData);
        $this->assertArrayNotHasKey('remember_token', $userData);
        $this->assertArrayNotHasKey('email_verified_at', $userData);

        // Verify expected data is present
        $this->assertArrayHasKey('id', $userData);
        $this->assertArrayHasKey('name', $userData);
        $this->assertArrayHasKey('email', $userData);
        $this->assertArrayHasKey('role', $userData);
    }
}