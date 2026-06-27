<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AnnouncementResource;
use App\Jobs\SendSmsJob;
use App\Models\Announcement;
use App\Models\Student;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function index()
    {
        return AnnouncementResource::collection(
            Announcement::with('sender:id,name')->latest()->paginate(20)
        );
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->isSchoolAdmin() || $request->user()->isSuperAdmin(), 403);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:140'],
            'body' => ['required', 'string', 'max:1000'],
            'channel' => ['required', 'in:In-app,SMS,SMS + In-app'],
            'audience' => ['nullable', 'string', 'max:60'],
        ]);

        // Recipient phone list (parents). Pulled once; used for count + SMS.
        $phones = Student::query()->whereNotNull('parent_phone')->pluck('parent_phone')->unique()->values();

        $announcement = Announcement::create([
            'title' => $data['title'], 'body' => $data['body'], 'channel' => $data['channel'],
            'audience' => $data['audience'] ?? 'all', 'sent_by' => $request->user()->id,
            'recipients_count' => $phones->count(),
        ]);

        // Fan out SMS via the queue, chunked so each job is small.
        if (str_contains($data['channel'], 'SMS')) {
            foreach ($phones->chunk(100) as $chunk) {
                SendSmsJob::dispatch($chunk->all(), $data['title'] . ': ' . $data['body']);
            }
        }

        return (new AnnouncementResource($announcement->load('sender')))->response()->setStatusCode(201);
    }
}
