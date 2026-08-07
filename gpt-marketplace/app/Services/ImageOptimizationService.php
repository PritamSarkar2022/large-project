<?php

namespace App\Services;

use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;

/**
 * Image Optimization Service using FREE Intervention Image library
 * Auto-resize, compress, and convert to WebP
 */
class ImageOptimizationService
{
    protected ImageManager $manager;

    public function __construct()
    {
        $this->manager = new ImageManager(new Driver());
    }

    /**
     * Optimize and resize uploaded image.
     */
    public function optimize(UploadedFile $file, array $options = []): string
    {
        $defaults = [
            'max_width' => 1920,
            'max_height' => 1080,
            'quality' => 85,
            'format' => 'webp',
            'prefix' => 'uploads',
        ];

        $options = array_merge($defaults, $options);

        // Read the image
        $image = $this->manager->read($file);

        // Resize if needed (maintain aspect ratio)
        $image->scaleDown($options['max_width'], $options['max_height']);

        // Generate unique filename
        $filename = uniqid() . '.' . $options['format'];
        $path = $options['prefix'] . '/' . date('Y') . '/' . date('m') . '/' . date('d');
        $fullPath = $path . '/' . $filename;

        // Ensure directory exists
        Storage::disk('public')->makeDirectory($path);

        // Encode and save
        $encoded = match($options['format']) {
            'webp' => $image->toWebp($options['quality']),
            'jpeg', 'jpg' => $image->toJpeg($options['quality']),
            'png' => $image->toPng($options['quality']),
            default => $image->toWebp($options['quality']),
        };

        $encoded->save(Storage::disk('public')->path($fullPath));

        return $fullPath;
    }

    /**
     * Create thumbnail from image.
     */
    public function createThumbnail(string $imagePath, int $width = 300, int $height = 300): string
    {
        $image = $this->manager->read(Storage::disk('public')->path($imagePath));
        
        // Crop to square then resize
        $image->cover($width, $height);
        
        $filename = 'thumb_' . basename($imagePath, '.webp') . '.webp';
        $directory = dirname($imagePath);
        $thumbnailPath = $directory . '/' . $filename;

        $image->toWebp(80)->save(Storage::disk('public')->path($thumbnailPath));

        return $thumbnailPath;
    }

    /**
     * Optimize multiple images (for gig galleries, etc.).
     */
    public function optimizeMultiple(array $files, string $prefix = 'uploads'): array
    {
        $optimizedPaths = [];

        foreach ($files as $file) {
            if ($file instanceof UploadedFile) {
                $path = $this->optimize($file, ['prefix' => $prefix]);
                $optimizedPaths[] = $path;
            }
        }

        return $optimizedPaths;
    }

    /**
     * Delete image from storage.
     */
    public function deleteImage(string $path): bool
    {
        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->delete($path);
        }
        return false;
    }

    /**
     * Get image URL.
     */
    public function imageUrl(string $path): string
    {
        return Storage::disk('public')->url($path);
    }
}
