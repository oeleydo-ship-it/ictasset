<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * StorageController – PHP fallback for serving public storage files.
 *
 * This controller is used ONLY when the web server cannot serve
 * `public/storage` files directly (missing symlink or nginx symlink
 * restrictions). When the symlink exists and nginx is configured
 * correctly, nginx serves the files directly and this controller
 * is never reached.
 */
class StorageController extends Controller
{
    /**
     * Serve a file from the public storage disk.
     *
     * Security measures:
     *  - Rejects any path containing `..` (directory traversal)
     *  - Only serves files that actually exist on the public disk
     *  - Returns 404 for directories
     */
    public function serve(string $path): BinaryFileResponse
    {
        // Guard against directory traversal attacks
        if (str_contains($path, '..') || str_contains($path, "\0")) {
            abort(404);
        }

        // Normalise separators and strip leading slashes
        $path = ltrim(str_replace('\\', '/', $path), '/');

        // Confirm file exists on the public disk
        if (! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        $fullPath = storage_path('app/public/' . $path);

        if (! is_file($fullPath)) {
            abort(404);
        }

        return response()->file($fullPath, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
