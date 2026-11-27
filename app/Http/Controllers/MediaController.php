<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** File manager / media library. Users only see and delete their own uploads; admins see everything. */
class MediaController extends Controller
{
    public function loadFileManager(Request $request)
    {
        abort_unless($request->ajax(), 404);

        $medias = Auth::user()->medias()
            ->when($request->filter_name, fn ($q, $name) => $q->where('name', 'like', '%'.addcslashes($name, '%_\\').'%'))
            ->orderByDesc('id')
            ->paginate(30);

        return view('inc.filemanager_content', ['medias' => $medias]);
    }

    public function store(Request $request, MediaService $media): array
    {
        $request->validate([
            'files' => ['required', 'array', 'max:20'],
            'files.*' => ['file', 'max:'.$media->maxSizeKb()],
        ]);

        try {
            foreach ($request->file('files') as $file) {
                if ($error = $media->rejectionReason($file)) {
                    return ['success' => false, 'msg' => $error];
                }
                $media->store($file, Auth::user());
            }
        } catch (\Throwable $e) {
            report($e);

            return ['success' => false, 'msg' => __a('media_upload_failed')];
        }

        return ['success' => true, 'msg' => __a('media_uploaded')];
    }

    public function delete(Request $request, MediaService $media): array
    {
        $ids = array_filter(explode(',', (string) $request->media_ids));
        $user = Auth::user();

        $items = Media::whereIn('id', $ids)
            ->when(! $user->isAdmin(), fn ($q) => $q->where('user_id', $user->id))
            ->get();

        foreach ($items as $item) {
            $media->delete($item);
        }

        return ['success' => true, 'msg' => __a('media_deleted')];
    }

    public function mediaManager(Request $request)
    {
        $user = Auth::user();

        $medias = ($user->can('content.manage') ? Media::query() : $user->medias())
            ->when($request->q, fn ($q, $term) => $q->where('name', 'like', '%'.addcslashes($term, '%_\\').'%'))
            ->orderByDesc('id')
            ->paginate(30);

        return admin_view('media_manager', ['title' => __a('media_manager'), 'medias' => $medias]);
    }

    public function mediaManagerUpdate(Request $request): array
    {
        $request->validate([
            'media_id' => ['required', 'integer'],
            'title' => ['nullable', 'string', 'max:191'],
            'alt_text' => ['nullable', 'string', 'max:191'],
        ]);

        $user = Auth::user();
        $item = Media::whereKey($request->media_id)
            ->when(! $user->can('content.manage'), fn ($q) => $q->where('user_id', $user->id))
            ->firstOrFail();

        $item->update(['title' => $request->title, 'alt_text' => $request->alt_text]);

        return ['success' => true];
    }
}
