<?php

namespace Database\Factories;

use App\Models\ContactMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContactMessage>
 */
class ContactMessageFactory extends Factory
{
    protected $model = ContactMessage::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'email' => $this->faker->safeEmail(),
            'company' => $this->faker->company(),
            'topic' => $this->faker->randomElement(array_keys(ContactMessage::TOPICS)),
            'subject' => $this->faker->sentence(5),
            'message' => $this->faker->paragraph(3),
            'status' => 'new',
            'admin_notes' => null,
            'ip_address' => '127.0.0.1',
            'resolved_at' => null,
        ];
    }
}
