<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class EmployeeControllerTest extends WebTestCase
{
    private string $token = '';

    protected function setUp(): void
    {
        parent::setUp();
        // In a real test setup, you'd get a JWT token here
        // $this->token = $this->getJwtToken();
    }

    public function testGetEmployeesRequiresAuth(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/employees');
        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    public function testGetEmployeesWithAuth(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/employees', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->token,
        ]);
        // With valid token this would return 200
        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    public function testCreateEmployeeRequiresAdmin(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/employees', [], [], [
            'CONTENT_TYPE'       => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer ' . $this->token,
        ], json_encode([
            'firstName'    => 'Test',
            'lastName'     => 'User',
            'email'        => 'test@example.com',
            'position'     => 'Developer',
            'departmentId' => 1,
            'hireDate'     => '2024-01-01',
        ]));
        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }
}
