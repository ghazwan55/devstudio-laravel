<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreQaAnswerRequest;
use App\Http\Requests\StoreQaCommentRequest;
use App\Http\Requests\StoreQaQuestionRequest;
use App\Http\Requests\StoreQaVoteRequest;
use App\Http\Resources\QaAnswerResource;
use App\Http\Resources\QaCommentResource;
use App\Http\Resources\QaQuestionResource;
use App\Models\QaAnswer;
use App\Models\QaQuestion;
use App\Models\QaVote;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $category = is_string($request->query('category')) ? trim($request->query('category')) : '';
        $sort = is_string($request->query('sort')) ? trim($request->query('sort')) : 'latest';
        if (! in_array($sort, ['latest', 'most-viewed', 'most-answered'], true)) {
            $sort = 'latest';
        }

        $query = QaQuestion::query()->withCount('answers');

        if ($category !== '' && $category !== 'All') {
            $query->where('category', $category);
        }

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function ($inner) use ($like): void {
                $inner->where('title', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('tags', 'like', $like);
            });
        }

        switch ($sort) {
            case 'most-viewed':
                $query->orderByDesc('views')->orderByDesc('created_at');
                break;
            case 'most-answered':
                $query->orderByDesc('answers_count')->orderByDesc('created_at');
                break;
            case 'latest':
            default:
                $query->orderByDesc('created_at');
                break;
        }

        $items = $query->limit(100)->get();

        return response()->json([
            'success' => true,
            'data' => QaQuestionResource::collection($items)->resolve(),
            'filters' => [
                'search' => $search,
                'category' => $category === '' ? 'All' : $category,
                'sort' => $sort,
            ],
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $question = $this->findQuestion($id);
        $question->increment('views');
        $question->refresh();
        $question->load(['answers.comments']);

        return response()->json([
            'success' => true,
            'data' => (new QaQuestionResource($question))->resolve(),
        ]);
    }

    public function store(StoreQaQuestionRequest $request): JsonResponse
    {
        $data = $request->validated();

        $question = QaQuestion::query()->create([
            'title' => $data['title'],
            'description' => $data['description'],
            'category' => $data['category'],
            'tags' => array_values($data['tags']),
            'author' => filled($data['author'] ?? null) ? $data['author'] : 'Guest',
            'is_demo' => false,
        ]);

        $question->loadCount('answers');

        return response()->json([
            'success' => true,
            'data' => (new QaQuestionResource($question))->resolve(),
        ], 201);
    }

    public function storeAnswer(StoreQaAnswerRequest $request, string $id): JsonResponse
    {
        $question = $this->findQuestion($id);
        $data = $request->validated();

        $answer = $question->answers()->create([
            'author' => filled($data['author'] ?? null) ? $data['author'] : 'Guest',
            'body' => $data['body'],
        ]);
        $answer->load('comments');

        return response()->json([
            'success' => true,
            'data' => (new QaAnswerResource($answer))->resolve(),
        ], 201);
    }

    public function storeComment(StoreQaCommentRequest $request, string $id, string $answerId): JsonResponse
    {
        $question = $this->findQuestion($id);
        $answer = $question->answers()->whereKey($answerId)->first();
        if (! $answer) {
            return response()->json([
                'success' => false,
                'message' => 'Answer not found',
            ], 404);
        }

        $data = $request->validated();
        $comment = $answer->comments()->create([
            'author' => filled($data['author'] ?? null) ? $data['author'] : 'Guest',
            'body' => $data['body'],
        ]);

        return response()->json([
            'success' => true,
            'data' => (new QaCommentResource($comment))->resolve(),
        ], 201);
    }

    public function voteQuestion(StoreQaVoteRequest $request, string $id): JsonResponse
    {
        $question = $this->findQuestion($id);
        $this->applyVote(
            $request->validated('voterKey'),
            'question',
            (int) $question->id,
            $request->validated('direction'),
            $question,
        );

        $question->refresh()->load(['answers.comments'])->loadCount('answers');

        return response()->json([
            'success' => true,
            'data' => (new QaQuestionResource($question))->resolve(),
        ]);
    }

    public function voteAnswer(StoreQaVoteRequest $request, string $id, string $answerId): JsonResponse
    {
        $question = $this->findQuestion($id);
        $answer = $question->answers()->whereKey($answerId)->first();
        if (! $answer) {
            return response()->json([
                'success' => false,
                'message' => 'Answer not found',
            ], 404);
        }

        $this->applyVote(
            $request->validated('voterKey'),
            'answer',
            (int) $answer->id,
            $request->validated('direction'),
            $answer,
        );

        $question->refresh()->load(['answers.comments'])->loadCount('answers');

        return response()->json([
            'success' => true,
            'data' => (new QaQuestionResource($question))->resolve(),
        ]);
    }

    private function findQuestion(string $id): QaQuestion
    {
        $question = QaQuestion::query()->whereKey($id)->first();
        if (! $question) {
            abort(response()->json([
                'success' => false,
                'message' => 'Question not found',
            ], 404));
        }

        return $question;
    }

    /**
     * @param  QaQuestion|QaAnswer  $model
     */
    private function applyVote(string $voterKey, string $type, int $id, string $direction, $model): void
    {
        DB::transaction(function () use ($voterKey, $type, $id, $direction, $model): void {
            $existing = QaVote::query()
                ->where('voter_key', $voterKey)
                ->where('votable_type', $type)
                ->where('votable_id', $id)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->direction === $direction) {
                // Toggle off
                if ($direction === 'up') {
                    $model->upvotes = max(0, (int) $model->upvotes - 1);
                } else {
                    $model->downvotes = max(0, (int) $model->downvotes - 1);
                }
                $model->save();
                $existing->delete();

                return;
            }

            if ($existing) {
                if ($existing->direction === 'up') {
                    $model->upvotes = max(0, (int) $model->upvotes - 1);
                } else {
                    $model->downvotes = max(0, (int) $model->downvotes - 1);
                }
                $existing->direction = $direction;
                $existing->save();
            } else {
                QaVote::query()->create([
                    'voter_key' => $voterKey,
                    'votable_type' => $type,
                    'votable_id' => $id,
                    'direction' => $direction,
                ]);
            }

            if ($direction === 'up') {
                $model->upvotes = (int) $model->upvotes + 1;
            } else {
                $model->downvotes = (int) $model->downvotes + 1;
            }
            $model->save();
        });
    }
}
