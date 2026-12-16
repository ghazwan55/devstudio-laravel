<?php

namespace App\Services;

use Cloudinary\Api\Upload\UploadApi;
use Cloudinary\Configuration\Configuration;
use RuntimeException;

class CloudinaryStorage
{
    public static function isConfigured(): bool
    {
        return self::missingEnvVars() === [];
    }

    /**
     * @return list<string>
     */
    public static function missingEnvVars(): array
    {
        $required = [
            'CLOUDINARY_CLOUD_NAME',
            'CLOUDINARY_API_KEY',
            'CLOUDINARY_API_SECRET',
        ];

        $missing = [];
        foreach ($required as $name) {
            $value = env($name);
            if (! is_string($value) || trim($value) === '') {
                $missing[] = $name;
            }
        }

        return $missing;
    }

    public function __construct()
    {
        if (! self::isConfigured()) {
            throw new RuntimeException('Cloudinary is not configured.');
        }

        Configuration::instance([
            'cloud' => [
                'cloud_name' => env('CLOUDINARY_CLOUD_NAME'),
                'api_key' => env('CLOUDINARY_API_KEY'),
                'api_secret' => env('CLOUDINARY_API_SECRET'),
            ],
            'url' => [
                'secure' => true,
            ],
        ]);
    }

    /**
     * @return array{
     *   publicId: string,
     *   url: string,
     *   secureUrl: string,
     *   format: string,
     *   resourceType: string,
     *   bytes: int,
     *   width: int,
     *   height: int,
     *   folder: string
     * }
     */
    public function uploadImage(string $absolutePath, string $folder = 'devstudio', ?string $originalFilename = null): array
    {
        $options = [
            'folder' => $folder,
            'resource_type' => 'image',
        ];

        if (is_string($originalFilename) && $originalFilename !== '') {
            $options['filename_override'] = pathinfo($originalFilename, PATHINFO_FILENAME);
        }

        $result = (new UploadApi)->upload($absolutePath, $options);
        $data = is_array($result) ? $result : $result->getArrayCopy();

        return [
            'publicId' => (string) ($data['public_id'] ?? ''),
            'url' => (string) ($data['url'] ?? ''),
            'secureUrl' => (string) ($data['secure_url'] ?? ''),
            'format' => (string) ($data['format'] ?? ''),
            'resourceType' => (string) ($data['resource_type'] ?? 'image'),
            'bytes' => (int) ($data['bytes'] ?? 0),
            'width' => (int) ($data['width'] ?? 0),
            'height' => (int) ($data['height'] ?? 0),
            'folder' => (string) ($data['folder'] ?? $folder),
        ];
    }

    public function deleteImage(string $publicId, string $resourceType = 'image'): void
    {
        (new UploadApi)->destroy($publicId, [
            'resource_type' => $resourceType ?: 'image',
        ]);
    }

    public function thumbnailUrl(string $publicId): string
    {
        $cloud = env('CLOUDINARY_CLOUD_NAME');

        return sprintf(
            'https://res.cloudinary.com/%s/image/upload/c_fill,w_400,h_300/%s',
            rawurlencode((string) $cloud),
            ltrim($publicId, '/'),
        );
    }
}
