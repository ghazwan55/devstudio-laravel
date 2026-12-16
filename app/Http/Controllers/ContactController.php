<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactRequest;
use App\Http\Resources\ContactMessageResource;
use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ContactController extends Controller
{
    private const DEFAULT_PAGE_SIZE = 20;

    private const MAX_PAGE_SIZE = 50;

    public function store(StoreContactRequest $request): JsonResponse
    {
        $data = $request->validated();

        $message = ContactMessage::query()->create([
            'full_name' => $data['fullName'],
            'email' => $data['email'],
            'subject' => $data['subject'],
            'message' => $data['message'],
            'ip_address' => $request->ip(),
        ]);

        $this->notifyInbox($message);

        return response()->json([
            'success' => true,
            'message' => 'Message received. We will get back to you soon.',
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        [$page, $limit] = $this->pagination($request);
        $unreadOnly = filter_var($request->query('unread'), FILTER_VALIDATE_BOOLEAN);

        $query = ContactMessage::query()->orderByDesc('created_at');
        if ($unreadOnly) {
            $query->whereNull('read_at');
        }

        $total = (clone $query)->count();
        $totalPages = $total === 0 ? 0 : (int) ceil($total / $limit);
        $safePage = $totalPages === 0 ? 1 : min(max(1, $page), $totalPages);
        $items = $query->forPage($safePage, $limit)->get();

        return response()->json([
            'success' => true,
            'data' => ContactMessageResource::collection($items)->resolve(),
            'pagination' => [
                'page' => $safePage,
                'limit' => $limit,
                'totalItems' => $total,
                'totalPages' => $totalPages,
                'hasNextPage' => $safePage < $totalPages,
                'hasPreviousPage' => $safePage > 1,
            ],
            'counts' => [
                'total' => ContactMessage::query()->count(),
                'unread' => ContactMessage::query()->whereNull('read_at')->count(),
            ],
        ]);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new ContactMessageResource($this->findMessage($id)),
        ]);
    }

    public function markRead(string $id): JsonResponse
    {
        $message = $this->findMessage($id);
        if ($message->read_at === null) {
            $message->read_at = now();
            $message->save();
        }

        return response()->json([
            'success' => true,
            'data' => new ContactMessageResource($message),
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $message = $this->findMessage($id);
        $snapshot = new ContactMessageResource($message);
        $message->delete();

        return response()->json([
            'success' => true,
            'message' => 'Message deleted',
            'data' => $snapshot,
        ]);
    }

    private function findMessage(string $id): ContactMessage
    {
        $message = ContactMessage::query()->whereKey($id)->first();
        if (! $message) {
            abort(response()->json([
                'success' => false,
                'message' => 'Message not found',
            ], 404));
        }

        return $message;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function pagination(Request $request): array
    {
        $page = (int) $request->query('page', 1);
        $limit = (int) $request->query('limit', self::DEFAULT_PAGE_SIZE);
        if ($page < 1) {
            $page = 1;
        }
        if ($limit < 1) {
            $limit = self::DEFAULT_PAGE_SIZE;
        }
        if ($limit > self::MAX_PAGE_SIZE) {
            $limit = self::MAX_PAGE_SIZE;
        }

        return [$page, $limit];
    }

    private function notifyInbox(ContactMessage $message): void
    {
        $inbox = trim((string) env('CONTACT_INBOX_EMAIL', ''));
        if ($inbox === '') {
            return;
        }

        try {
            Mail::to($inbox)->send(new ContactMessageReceived($message));
        } catch (Throwable $e) {
            Log::warning('Contact email notification failed', [
                'message_id' => $message->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
