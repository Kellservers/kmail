<?php

namespace Database\Factories;

use App\Models\Contact;
use App\Models\ContactAddress;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ContactAddress> */
class ContactAddressFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['contact_id' => Contact::factory(), 'type' => 'email', 'address' => 'contact@example.test', 'normalized_address' => 'contact@example.test'];
    }
}
