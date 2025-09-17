<?php

namespace Tests\Unit;

use App\Http\Requests\FilterTravelRequestRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FilterTravelRequestRequestSimpleTest extends TestCase
{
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
            'Tokyo'
        ];

        foreach ($validDestinations as $destination) {
            $validator = Validator::make(['destination' => $destination], $rules);
            $this->assertTrue($validator->passes(), "Destination '{$destination}' should be valid");
        }

        // Invalid destinations (with numbers or special characters)
        $invalidDestinations = [
            'Nova York 123',
            'São Paulo!',
            'Paris@'
        ];

        foreach ($invalidDestinations as $destination) {
            $validator = Validator::make(['destination' => $destination], $rules);
            $this->assertFalse($validator->passes(), "Destination '{$destination}' should be invalid");
        }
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
    public function it_allows_optional_parameters()
    {
        $request = new FilterTravelRequestRequest();
        $rules = $request->rules();

        // All parameters should be optional (sometimes rule)
        $validator = Validator::make([], $rules);
        $this->assertTrue($validator->passes());
    }
}
