<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Models\Post;
use App\Services\CloudinaryStorage;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Throwable;
use Tymon\JWTAuth\Facades\JWTAuth;

class MediaController extends Controller
{
    private const DEFAULT_FOLDER = 'devstudio';

    private const DEFAULT_PAGE_SIZE = 24;

    private const MAX_PAGE_SIZE = 60;

    private const MAX_UPLOAD_BYTES = 5 * 1024 * 1024;

    private const ALLOWED_MIME = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
    ];

    public function index(Request $request): JsonResponse
    {
        [$page, $limit] = $this->pagination($request);
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $folder = is_string($request->query('folder')) ? trim($request->query('folder')) : '';
        $format = is_string($request->query('format')) ? strtolower(trim($request->query('format'))) : '';

        $query = Media::query()->orderByDesc('created_at');

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function ($inner) use ($like): void {
                $inner->where('original_filename', 'like', $like)
                    ->orWhere('display_name', 'like', $like);
            });
        }

        if ($folder !== '') {
            $query->where('folder', $folder);
        }

        if ($format !== '') {
            $query->where('format', $format);
        }

        $total = (clone $query)->count();
        $totalPages = max(1, (int) ceil($total / $limit));
        $items = $query->forPage($page, $limit)->get();

        return response()->json([
            'items' => $items->map(fn (Media $media) => $this->serialize($media))->values(),
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'totalPages' => $totalPages,
            ],
            'storageConfigured' => CloudinaryStorage::isConfigured(),
        ]);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json($this->serialize($this->findMedia($id)));
    }

    public function upload(Request $request): JsonResponse
    {
        if (! CloudinaryStorage::isConfigured()) {
            return $this->storageUnavailable();
        }

        $file = $request->file('file') ?? $request->file('image');
        if (! $file || ! $file->isValid()) {
            return response()->json([
                'success' => false,
                'message' => 'An image file is required.',
            ], 400);
        }

        if ($file->getSize() > self::MAX_UPLOAD_BYTES) {
            return response()->json([
                'success' => false,
                'message' => 'Image exceeds the maximum size of 5 MB.',
            ], 400);
        }

        $mime = (string) $file->getMimeType();
        if (! in_array($mime, self::ALLOWED_MIME, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Unsupported image type. Use JPEG, PNG, WebP, or GIF.',
            ], 400);
        }

        $folder = is_string($request->input('folder')) && trim($request->input('folder')) !== ''
            ? mb_substr(trim($request->input('folder')), 0, Media::MAX_FOLDER)
            : self::DEFAULT_FOLDER;

        $altText = is_string($request->input('altText'))
            ? mb_substr(trim($request->input('altText')), 0, Media::MAX_ALT)
            : '';
        $caption = is_string($request->input('caption'))
            ? mb_substr(trim($request->input('caption')), 0, Media::MAX_CAPTION)
            : '';

        $originalFilename = $this->sanitizeFilename((string) $file->getClientOriginalName());
        $displayName = is_string($request->input('displayName')) && trim($request->input('displayName')) !== ''
            ? mb_substr(trim($request->input('displayName')), 0, Media::MAX_DISPLAY_NAME)
            : $originalFilename;

        try {
            $storage = new CloudinaryStorage;
            $uploaded = $storage->uploadImage($file->getRealPath(), $folder, $originalFilename);
        } catch (Throwable) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload image.',
            ], 502);
        }

        $adminId = null;
        try {
            $admin = JWTAuth::parseToken()->authenticate();
            $adminId = $admin?->getKey();
        } catch (Throwable) {
            $adminId = null;
        }

        try {
            $media = Media::query()->create([
                'public_id' => $uploaded['publicId'],
                'url' => $uploaded['url'],
                'secure_url' => $uploaded['secureUrl'],
                'original_filename' => $originalFilename,
                'display_name' => $displayName,
                'format' => $uploaded['format'],
                'resource_type' => $uploaded['resourceType'] ?: 'image',
                'bytes' => $uploaded['bytes'] ?: (int) $file->getSize(),
                'width' => $uploaded['width'],
                'height' => $uploaded['height'],
                'alt_text' => $altText,
                'caption' => $caption,
                'folder' => $uploaded['folder'] ?: $folder,
                'uploaded_by' => $adminId,
            ]);
        } catch (Throwable) {
            try {
                (new CloudinaryStorage)->deleteImage($uploaded['publicId'], $uploaded['resourceType'] ?: 'image');
            } catch (Throwable) {
                // Best-effort cleanup only.
            }

            return response()->json([
                'success' => false,
                'message' => 'Failed to save media metadata. Please try again.',
            ], 500);
        }

        return response()->json($this->serialize($media), 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $media = $this->findMedia($id);
        $payload = $request->all();

        $validator = Validator::make($payload, [
            'displayName' => ['sometimes', 'string', 'max:'.Media::MAX_DISPLAY_NAME],
            'altText' => ['sometimes', 'string', 'max:'.Media::MAX_ALT],
            'caption' => ['sometimes', 'string', 'max:'.Media::MAX_CAPTION],
            'folder' => ['sometimes', 'string', 'max:'.Media::MAX_FOLDER],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first() ?: 'Invalid media metadata.',
            ], 400);
        }

        if (array_key_exists('displayName', $payload)) {
            $media->display_name = trim((string) $payload['displayName']);
        }
        if (array_key_exists('altText', $payload)) {
            $media->alt_text = trim((string) $payload['altText']);
        }
        if (array_key_exists('caption', $payload)) {
            $media->caption = trim((string) $payload['caption']);
        }
        if (array_key_exists('folder', $payload)) {
            $folder = trim((string) $payload['folder']);
            $media->folder = $folder !== '' ? $folder : self::DEFAULT_FOLDER;
        }

        $media->save();

        return response()->json($this->serialize($media));
    }

    public function destroy(string $id): JsonResponse
    {
        $media = $this->findMedia($id);
        $references = $this->findReferences($media);

        if ($references !== []) {
            return response()->json([
                'success' => false,
                'message' => 'This image is currently used by one or more articles. Replace or remove those references before deleting it.',
                'references' => $references,
            ], 409);
        }

        if (CloudinaryStorage::isConfigured()) {
            try {
                (new CloudinaryStorage)->deleteImage(
                    $media->public_id,
                    $media->resource_type ?: 'image',
                );
            } catch (Throwable) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to delete the image from storage. The media record was not removed.',
                ], 502);
            }
        }

        $media->delete();

        return response()->json([
            'success' => true,
            'message' => 'Media deleted successfully.',
        ]);
    }

    private function findMedia(string $id): Media
    {
        if (! preg_match('/^[1-9][0-9]*$/', $id)) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'Invalid media ID.',
            ], 400));
        }

        $media = Media::query()->find($id);
        if (! $media) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'Media not found.',
            ], 404));
        }

        return $media;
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
        $limit = min(self::MAX_PAGE_SIZE, $limit);

        return [$page, $limit];
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(Media $media): array
    {
        $thumbnail = $media->secure_url;
        if (CloudinaryStorage::isConfigured() && $media->public_id !== '') {
            try {
                $thumbnail = (new CloudinaryStorage)->thumbnailUrl($media->public_id);
            } catch (Throwable) {
                $thumbnail = $media->secure_url ?: $media->url;
            }
        }

        return [
            'id' => (string) $media->id,
            'publicId' => $media->public_id,
            'url' => $media->url,
            'secureUrl' => $media->secure_url,
            'originalFilename' => $media->original_filename,
            'displayName' => $media->display_name,
            'format' => $media->format,
            'resourceType' => $media->resource_type,
            'bytes' => $media->bytes,
            'width' => $media->width,
            'height' => $media->height,
            'altText' => $media->alt_text,
            'caption' => $media->caption,
            'folder' => $media->folder,
            'uploadedBy' => $media->uploaded_by !== null ? (string) $media->uploaded_by : null,
            'createdAt' => optional($media->created_at)?->toISOString(),
            'updatedAt' => optional($media->updated_at)?->toISOString(),
            'thumbnailUrl' => $thumbnail,
        ];
    }

    /**
     * @return list<array{id: string, title: string, slug: string}>
     */
    private function findReferences(Media $media): array
    {
        $urls = array_values(array_filter([
            $media->secure_url,
            $media->url,
            $media->public_id,
        ]));

        if ($urls === []) {
            return [];
        }

        $posts = Post::query()
            ->select(['id', 'title', 'slug', 'cover_image', 'content', 'content_json'])
            ->orderByDesc('id')
            ->limit(500)
            ->get();

        $refs = [];
        foreach ($posts as $post) {
            $haystack = strtolower(
                ($post->cover_image ?? '').' '.
                ($post->content ?? '').' '.
                json_encode($post->content_json ?? [], JSON_UNESCAPED_SLASHES)
            );

            foreach ($urls as $needle) {
                if ($needle !== '' && str_contains($haystack, strtolower($needle))) {
                    $refs[] = [
                        'id' => (string) $post->id,
                        'title' => (string) $post->title,
                        'slug' => (string) $post->slug,
                    ];
                    break;
                }
            }
        }

        return $refs;
    }

    private function sanitizeFilename(string $name): string
    {
        $base = basename(str_replace(["\0", '\\'], '', $name));
        $base = preg_replace('/[^A-Za-z0-9._-]+/', '-', $base) ?: 'image';

        return mb_substr($base, 0, 255);
    }

    private function storageUnavailable(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Image storage is not configured. Set CLOUDINARY_CLOUD_NAME, CLOUDINARY_API_KEY, and CLOUDINARY_API_SECRET on the API server.',
            'missingEnv' => CloudinaryStorage::missingEnvVars(),
        ], 503);
    }
}
