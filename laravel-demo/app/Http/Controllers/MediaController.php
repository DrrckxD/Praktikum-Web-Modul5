<?php

namespace App\Http\Controllers;

use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\Request;

/** Katalog publik: hanya baca. Pengelolaan konten ada di Creator Studio. */
class MediaController extends Controller
{
    /** GET /api/media?search=&type= */
    public function index(Request $request)
    {
        $media = Media::query()
            ->when($request->query('search'), fn ($query, $keyword) => $query->searchByTitle($keyword))
            ->when($request->query('type'), fn ($query, $type) => $query->where('type', $type))
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return MediaResource::collection($media);
    }

    /** GET /api/media/{media} */
    public function show(Media $media)
    {
        return new MediaResource($media);
    }
}
