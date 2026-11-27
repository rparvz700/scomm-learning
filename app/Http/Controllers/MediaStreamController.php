<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Services\MediaService;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Streams private media (videos, documents). The URL is created by media_file_uri() only for
 * pages the user was allowed to open, is signed, expires and is bound to that user, so a copied
 * link is useless to anybody else. Range requests (seeking in videos) are handled by Laravel.
 */
class MediaStreamController extends Controller
{
    public function show(int $media, MediaService $service): BinaryFileResponse
    {
        abort_unless((int) request('user') === Auth::id(), 403);

        $item = Media::findOrFail($media);
        $path = $service->path($item);
        abort_unless($path, 404);

        $headers = ['Content-Type' => $item->mime_type, 'Cache-Control' => 'private, max-age=3600'];

        return $service->isInlineType($item)
            ? response()->file($path, $headers)
            : response()->download($path, $item->name, $headers);
    }
}
