<?php

namespace App\Http\Controllers\Creator;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Support\Facades\Storage;

/** Creator Studio: CRUD konten beserta unggah thumbnail. */
class MediaController extends Controller
{
    /** GET /api/creator/media */
    public function index()
    {
        return MediaResource::collection(Media::latest('id')->paginate(10));
    }

    /** POST /api/creator/media */
    public function store(StoreMediaRequest $request)
    {
        $data = $this->data($request);

        try {
            $media = Media::create($data);
        } catch (Throwable $e) {
            $this->deleteUploaded($data);
            throw $e;
        }

        return (new MediaResource($media))->response()->setStatusCode(201);
    }

    /** GET /api/creator/media/{media} */
    public function show(Media $media)
    {
        return new MediaResource($media->load('users'));
    }

    /** PATCH /api/creator/media/{media} */
    public function update(StoreMediaRequest $request, Media $media)
    {
        $oldPath = $media->thumbnail_path;

        $data = $this->data($request);

        try {
            $media->update($data);
        } catch (Throwable $e) {
            $this->deleteUploaded($data);
            throw $e;
        }

        // Hapus file lama setelah thumbnail diganti
        if ($oldPath && $oldPath !== $media->thumbnail_path) {
            Storage::disk('public')->delete($oldPath);
        }

        return new MediaResource($media);
    }

    /** DELETE /api/creator/media/{media} */
    public function destroy(Media $media)
    {
        $media->delete();

        return response()->json(['message' => 'Media berhasil dihapus.']);
    }

    /** Data tervalidasi; file disimpan ke disk public dan hanya path-nya yang masuk database. */
    private function data(StoreMediaRequest $request): array
    {
        $data = $request->safe()->except('thumbnail');

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail_path'] = $request->file('thumbnail')->store('thumbnails', 'public');
        }

        return $data;
    }

    /** Buang file yang sudah tersimpan bila data gagal masuk database. */
    private function deleteUploaded(array $data): void
    {
        if (isset($data['thumbnail_path'])) {
            Storage::disk('public')->delete($data['thumbnail_path']);
        }
    }
}
