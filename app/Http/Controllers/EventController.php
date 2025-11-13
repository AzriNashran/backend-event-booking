<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Event;

class EventController extends Controller
{
  public function index() {
    return response()->json(Event::all());
  }

  public function store(Request $request)
  {
    // Check if user is admin
    if ($request->user()->role !== 'admin') {
      return response()->json([
        'success' => false,
        'message' => 'Access denied. Admin privileges required.',
      ], 403);
    }

    $data = $request->validate([
      'title' => 'required|string|max:255',
      'date' => 'required|date|after_or_equal:today',
      'max_attendees' => 'required|integer|min:1',
    ]);

    $event = Event::create([
      'title' => $data['title'],
      'date' => $data['date'],
      'max_attendees' => $data['max_attendees'],
      'current_attendees' => 0,
    ]);

    return response()->json([
      'success' => true,
      'message' => 'Event created successfully.',
      'data' => $event,
    ], 201);
  }

  public function destroy(Request $request, $id)
  {
    // Check if user is admin
    if ($request->user()->role !== 'admin') {
      return response()->json([
        'success' => false,
        'message' => 'Access denied. Admin privileges required.',
      ], 403);
    }

    $event = Event::find($id);

    if (!$event) {
      return response()->json([
        'success' => false,
        'message' => 'Event not found.',
      ], 404);
    }

    // Check if there are registrations
    if ($event->current_attendees > 0) {
      return response()->json([
        'success' => false,
        'message' => 'Cannot delete event with existing registrations.',
      ], 400);
    }

    $event->delete();

    return response()->json([
      'success' => true,
      'message' => 'Event deleted successfully.',
    ]);
  }
}
