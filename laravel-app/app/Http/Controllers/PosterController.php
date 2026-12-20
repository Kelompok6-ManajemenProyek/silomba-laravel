<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PosterController extends Controller
{
    public function show(string $filename): BinaryFileResponse
    {
        abort_unless(
            preg_match('/\A[a-zA-Z0-9._-]+\.(jpg|jpeg|png|webp)\z/i', $filename) === 1,
            404
        );

        $path = dirname(base_path())
            .DIRECTORY_SEPARATOR.'uploads'
            .DIRECTORY_SEPARATOR.'poster'
            .DIRECTORY_SEPARATOR.$filename;
        abort_unless(File::isFile($path), 404);

        return response()->file($path, ['X-Content-Type-Options' => 'nosniff']);
    }
}
