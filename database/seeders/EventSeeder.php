<?php

namespace Database\Seeders;

use App\Models\Event;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
  public function run(): void
  {
    $events = [
      [
        'title' => 'Tech Expo',
        'date' => '2025-11-25',
        'max_attendees' => 3,
      ],
      [
        'title' => 'Music Festival',
        'date' => '2025-12-15',
        'max_attendees' => 5,
      ],
      [
        'title' => 'Business Conference',
        'date' => '2025-10-10',
        'max_attendees' => 2,
      ],
    ];

    foreach ($events as $event) {
      Event::create($event);
    }
  }
}