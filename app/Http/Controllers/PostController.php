<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Support\PublishedPostFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostController extends Controller
{
    private const SLUG_CONFLICT_MESSAGE = 'A post with this slug already exists';

    private const DEFAULT_PAGE_SIZE = 12;

    private const MAX_PAGE_SIZE = 50;

    public function published(Request $request): JsonResponse
    {
        $query = Post::query()
            ->where('published', true)
            ->orderByDesc('published_at')
            ->orderByDesc('created_at');

        [$query, $filters] = PublishedPostFilters::apply($query, $request);

        return $this->paginated($query, $request, [
            'filters' => $filters,
        ]);
    }

    public function showBySlug(string $slug): PostResource|JsonResponse
    {
        $post = Post::query()
            ->where('slug', $slug)
            ->where('published', true)
            ->first();

        if (! $post) {
            return response()->json([
                'success' => false,
                'message' => 'Post not found',
            ], 404);
        }

        return new PostResource($post);
    }

    public function index(Request $request): JsonResponse
    {
        $query = Post::query()->orderByDesc('created_at');

        return $this->paginated($query, $request, [
            'counts' => [
                'total' => Post::query()->count(),
                'published' => Post::query()->where('published', true)->count(),
                'draft' => Post::query()->where('published', false)->count(),
            ],
        ]);
    }

    public function show(string $id): PostResource
    {
        return new PostResource($this->findPost($id));
    }

    public function store(StorePostRequest $request): JsonResponse
    {
        $post = new Post;
        $this->fillPost($post, $request->validated(), true);
        $this->savePost($post);

        return (new PostResource($post))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdatePostRequest $request, string $id): PostResource
    {
        $post = $this->findPost($id);
        $this->fillPost($post, $request->validated(), false);
        $this->savePost($post);

        return new PostResource($post->fresh());
    }

    public function destroy(string $id): PostResource
    {
        $post = $this->findPost($id);
        $snapshot = $post->replicate();
        $snapshot->id = $post->id;
        $snapshot->created_at = $post->created_at;
        $snapshot->updated_at = $post->updated_at;
        $snapshot->exists = true;
        $post->delete();

        return new PostResource($snapshot);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function paginated(Builder $query, Request $request, array $extra = []): JsonResponse
    {
        [$page, $limit] = $this->pagination($request);
        $totalItems = (clone $query)->toBase()->getCountForPagination();
        $totalPages = $totalItems === 0 ? 0 : (int) ceil($totalItems / $limit);
        $safePage = $totalPages === 0 ? 1 : min(max(1, $page), $totalPages);

        $posts = $query->forPage($safePage, $limit)->get();

        $payload = [
            'success' => true,
            'data' => $posts
                ->map(fn (Post $post) => (new PostResource($post))->resolve($request))
                ->values(),
            'pagination' => [
                'page' => $safePage,
                'limit' => $limit,
                'totalItems' => $totalItems,
                'totalPages' => $totalPages,
                'hasNextPage' => $totalPages > 0 && $safePage < $totalPages,
                'hasPreviousPage' => $totalPages > 0 && $safePage > 1,
            ],
            // Legacy Expo/mobile shape (kept for backward compatibility).
            'total' => $totalItems,
            'page' => $safePage,
            'pages' => $totalPages,
        ];

        foreach ($extra as $key => $value) {
            $payload[$key] = $value;
        }

        return response()->json($payload);
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function pagination(Request $request): array
    {
        $page = filter_var($request->query('page'), FILTER_VALIDATE_INT);
        $limit = filter_var($request->query('limit'), FILTER_VALIDATE_INT);

        $page = is_int($page) && $page > 0 ? $page : 1;
        $limit = is_int($limit) && $limit > 0 ? $limit : self::DEFAULT_PAGE_SIZE;

        if ($limit > self::MAX_PAGE_SIZE) {
            $limit = self::MAX_PAGE_SIZE;
        }

        return [$page, $limit];
    }

    private function findPost(string $id): Post
    {
        if (! preg_match('/^[1-9][0-9]*$/', $id)) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'Invalid post ID',
            ], 400));
        }

        $post = Post::query()->find($id);

        if (! $post) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'Post not found',
            ], 404));
        }

        return $post;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function fillPost(Post $post, array $data, bool $creating): void
    {
        $wasPublished = $creating ? false : (bool) $post->published;

        foreach (['title', 'slug', 'excerpt', 'content', 'category', 'author'] as $field) {
            if ($creating || array_key_exists($field, $data)) {
                $post->{$field} = $data[$field];
            }
        }

        if ($creating || array_key_exists('contentJson', $data)) {
            $json = $data['contentJson'] ?? null;
            $post->content_json = $json === null || $json === '' ? null : $json;
        }

        if ($creating || array_key_exists('coverImage', $data)) {
            $cover = $data['coverImage'] ?? '';
            $post->cover_image = $cover === null ? '' : $cover;
        }

        if ($creating || array_key_exists('tags', $data)) {
            $post->tags = $data['tags'] ?? [];
        }

        $nextPublished = array_key_exists('published', $data)
            ? (bool) $data['published']
            : $wasPublished;

        $post->published = $nextPublished;

        if ($nextPublished === false) {
            $post->published_at = null;

            return;
        }

        if ($wasPublished === false) {
            $sentPublishedAt = array_key_exists('publishedAt', $data) && $data['publishedAt'] !== null;
            $post->published_at = $sentPublishedAt ? $data['publishedAt'] : now();
        }
    }

    private function savePost(Post $post): void
    {
        if ($this->slugTaken($post)) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => self::SLUG_CONFLICT_MESSAGE,
            ], 409));
        }

        try {
            $post->save();
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062 && str_contains($exception->getMessage(), 'slug')) {
                throw new HttpResponseException(response()->json([
                    'success' => false,
                    'message' => self::SLUG_CONFLICT_MESSAGE,
                ], 409));
            }

            throw $exception;
        }
    }

    private function slugTaken(Post $post): bool
    {
        $query = Post::query()->where('slug', $post->slug);

        if ($post->exists) {
            $query->whereKeyNot($post->getKey());
        }

        return $query->exists();
    }
}
