<?php

namespace Tests\Unit;

use App\Http\Requests\FilterTravelRequestRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FilterTravelRequestRequestTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    #[Test]
    public function it_validates_status_parameter()
    {
        $request = new FilterTravelRequestRequest();
        $rules = $request->rules();

        // Valid status values
        $validStatuses = ['requested', 'approved', 'cancelled'];
        foreach ($validStatuses as $status) {
            $validator = Validator::make(['status' => $status], $rules);
            $this->assertTrue($validator->passes(), "Status '{$status}' should be valid");
        }

        // Invalid status value
        $validator = Validator::make(['status' => 'invalid_status'], $rules);
        $this->assertFalse($validator->passes());
        $this->assertArrayHasKey('status', $validator->errors()->toArray());
    }

    #[Test]
    public function it_validates_destination_parameter()
    {
        $request = new FilterTravelRequestRequest();
        $rules = $request->rules();

        // Valid destinations
        $validDestinations = [
            'Nova York',
            'São Paulo',
            'Paris',
            'Londres',
            'Tokyo',
            'New York',
            'Los Angeles',
            'Rio de Janeiro'
        ];

        foreach ($validDestinations as $destination) {
            $validator = Validator::make(['destination' => $destination], $rules);
            $this->assertTrue($validator->passes(), "Destination '{$destination}' should be valid");
        }

        // Invalid destinations (with numbers or special characters)
        $invalidDestinations = [
            'Nova York 123',
            'São Paulo!',
            'Paris@',
            'Londres#',
            'Tokyo$'
        ];

        foreach ($invalidDestinations as $destination) {
            $validator = Validator::make(['destination' => $destination], $rules);
            $this->assertFalse($validator->passes(), "Destination '{$destination}' should be invalid");
        }

        // Test max length
        $longDestination = str_repeat('A', 256);
        $validator = Validator::make(['destination' => $longDestination], $rules);
        $this->assertFalse($validator->passes());
    }

    #[Test]
    public function it_validates_date_parameters()
    {
        $request = new FilterTravelRequestRequest();
        $rules = $request->rules();

        // Valid date format
        $validator = Validator::make(['departure_date_from' => '2024-01-15'], $rules);
        $this->assertTrue($validator->passes());

        // Invalid date format
        $validator = Validator::make(['departure_date_from' => '15/01/2024'], $rules);
        $this->assertFalse($validator->passes());

        // Invalid date
        $validator = Validator::make(['departure_date_from' => '2024-13-45'], $rules);
        $this->assertFalse($validator->passes());
    }

    #[Test]
    public function it_validates_date_ranges()
    {
        $request = new FilterTravelRequestRequest();
        $rules = $request->rules();

        // Valid date range
        $validator = Validator::make([
            'departure_date_from' => '2024-01-01',
            'departure_date_to' => '2024-01-31'
        ], $rules);
        $this->assertTrue($validator->passes());

        // Invalid date range (from > to)
        $validator = Validator::make([
            'departure_date_from' => '2024-01-31',
            'departure_date_to' => '2024-01-01'
        ], $rules);
        $this->assertFalse($validator->passes());
    }

    #[Test]
    public function it_validates_user_id_parameter()
    {
        $request = new FilterTravelRequestRequest();
        $rules = $request->rules();

        // Valid user ID
        $validator = Validator::make(['user_id' => $this->user->id], $rules);
        $this->assertTrue($validator->passes());

        // Invalid user ID (non-existent)
        $validator = Validator::make(['user_id' => 99999], $rules);
        $this->assertFalse($validator->passes());

        // Invalid user ID (not integer)
        $validator = Validator::make(['user_id' => 'not_an_integer'], $rules);
        $this->assertFalse($validator->passes());
    }

    #[Test]
    public function it_validates_per_page_parameter()
    {
        $request = new FilterTravelRequestRequest();
        $rules = $request->rules();

        // Valid per_page values
        $validPerPages = [1, 15, 50, 100];
        foreach ($validPerPages as $perPage) {
            $validator = Validator::make(['per_page' => $perPage], $rules);
            $this->assertTrue($validator->passes(), "Per page '{$perPage}' should be valid");
        }

        // Invalid per_page values
        $invalidPerPages = [0, -1, 101, 1000];
        foreach ($invalidPerPages as $perPage) {
            $validator = Validator::make(['per_page' => $perPage], $rules);
            $this->assertFalse($validator->passes(), "Per page '{$perPage}' should be invalid");
        }
    }

    #[Test]
    public function it_returns_custom_error_messages()
    {
        $request = new FilterTravelRequestRequest();
        $messages = $request->messages();

        $this->assertArrayHasKey('status.in', $messages);
        $this->assertArrayHasKey('destination.regex', $messages);
        $this->assertArrayHasKey('departure_date_from.date_format', $messages);
        $this->assertArrayHasKey('per_page.max', $messages);
    }

    #[Test]
    public function it_returns_custom_attributes()
    {
        $request = new FilterTravelRequestRequest();
        $attributes = $request->attributes();

        $this->assertArrayHasKey('status', $attributes);
        $this->assertArrayHasKey('destination', $attributes);
        $this->assertArrayHasKey('departure_date_from', $attributes);
        $this->assertArrayHasKey('per_page', $attributes);
    }

    #[Test]
    public function it_prepares_data_for_validation()
    {
        $request = new FilterTravelRequestRequest();

        // Use reflection to access protected method
        $reflection = new \ReflectionClass($request);
        $method = $reflection->getMethod('prepareForValidation');
        $method->setAccessible(true);

        // Test trimming destination
        $request->merge(['destination' => '  Nova York  ']);
        $method->invoke($request);
        $this->assertEquals('Nova York', $request->input('destination'));

        // Test per_page limits
        $request->merge(['per_page' => 150]);
        $method->invoke($request);
        $this->assertEquals(100, $request->input('per_page'));

        $request->merge(['per_page' => 0]);
        $method->invoke($request);
        $this->assertEquals(1, $request->input('per_page'));
    }

    #[Test]
    public function it_returns_validated_filters()
    {
        $request = new FilterTravelRequestRequest();
        $request->merge([
            'status' => 'approved',
            'destination' => 'Paris',
            'departure_date_from' => '2024-01-01',
            'per_page' => 20,
            'empty_field' => '',
            'null_field' => null
        ]);

        // Use reflection to access protected method
        $reflection = new \ReflectionClass($request);
        $method = $reflection->getMethod('prepareForValidation');
        $method->setAccessible(true);
        $method->invoke($request);
        
        // Mock validation to pass
        $request->setValidator(Validator::make($request->all(), $request->rules()));

        $filters = $request->getValidatedFilters();

        $this->assertArrayHasKey('status', $filters);
        $this->assertArrayHasKey('destination', $filters);
        $this->assertArrayHasKey('departure_date_from', $filters);
        $this->assertArrayNotHasKey('per_page', $filters);
        $this->assertArrayNotHasKey('empty_field', $filters);
        $this->assertArrayNotHasKey('null_field', $filters);
    }

    #[Test]
    public function it_allows_optional_parameters()
    {
        $request = new FilterTravelRequestRequest();
        $rules = $request->rules();

        // All parameters should be optional (sometimes rule)
        $validator = Validator::make([], $rules);
        $this->assertTrue($validator->passes());
    }
}
