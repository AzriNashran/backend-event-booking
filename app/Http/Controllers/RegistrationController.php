<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegistrationController extends Controller
{
  public function store(Request $request)
  {
    $data = $request->validate([
      'name' => 'required|string',
      'email' => 'required|email',
      'event_id' => 'required|exists:events,id',
    ]);

    $event = Event::find($data['event_id']);

    if (!$event) {
      return response()->json(['success' => false, 'message' => 'Event not found.'], 404);
    }

    // If event is full
    if ($event->current_attendees >= $event->max_attendees) {
      return response()->json(['success' => false, 'message' => 'Event is full.'], 400);
    }

    // Check if user already registered for another event on same date
    $already = Registration::join('events', 'events.id', '=', 'registrations.event_id')
    ->where('registrations.email', $data['email'])
    ->where('events.date', $event->date)
    ->exists();

    if ($already) {
      return response()->json(['success' => false, 'message' => 'You already registered for an event on this date.'], 400);
    }

    // reduce race-condition chance
    DB::beginTransaction();
    try {
      Registration::create([
        'name' => $data['name'],
        'email' => $data['email'],
        'event_id' => $event->id,
      ]);

      // Reload event and increment current_attendees
      $event->refresh();
      $event->increment('current_attendees');

      DB::commit();
      return response()->json(['success' => true, 'message' => 'Registered successfully.']);
    } catch (\Exception $e) {
      DB::rollBack();
      // Log the error for debugging
      \Log::error('Registration failed: ' . $e->getMessage());
      return response()->json([
        'success' => false,
        'message' => 'Registration failed.',
        'error' => config('app.debug') ? $e->getMessage() : null
      ], 500);
    }
  }

  public function check(Request $request)
  {
    $request->validate([
      'email' => 'required|email',
      'event_id' => 'required|exists:events,id',
    ]);

    $event = Event::find($request->event_id);

    if (!$event) {
      return response()->json(['success' => false, 'message' => 'Event not found.'], 404);
    }

    // Check if user already registered
    $registeredForThisEvent = Registration::where('email', $request->email)
      ->where('event_id', $request->event_id)
      ->exists();

    if ($registeredForThisEvent) {
      return response()->json([
        'success' => false,
        'registered' => true,
        'message' => 'You are already registered for this event.',
      ]);
    }

    // Check if user already registered for another event on same date
    $registeredOnSameDate = Registration::join('events', 'events.id', '=', 'registrations.event_id')
      ->where('registrations.email', $request->email)
      ->where('events.date', $event->date)
      ->exists();

    if ($registeredOnSameDate) {
      return response()->json([
        'success' => false,
        'registered' => true,
        'message' => 'You already registered for an event on this date.',
      ]);
    }

    return response()->json([
      'success' => true,
      'registered' => false,
      'message' => 'You can register for this event.',
    ]);
  }

  public function getEventRegistrations(Request $request, $eventId)
  {
    // Check if user is admin
    if ($request->user()->role !== 'admin') {
      return response()->json([
        'success' => false,
        'message' => 'Access denied. Admin privileges required.',
      ], 403);
    }

    $event = Event::find($eventId);

    if (!$event) {
      return response()->json([
        'success' => false,
        'message' => 'Event not found.',
      ], 404);
    }

    $registrations = Registration::where('event_id', $eventId)
      ->orderBy('created_at', 'desc')
      ->get();

    return response()->json([
      'success' => true,
      'data' => [
        'event' => $event,
        'registrations' => $registrations,
      ],
    ]);
  }
}
