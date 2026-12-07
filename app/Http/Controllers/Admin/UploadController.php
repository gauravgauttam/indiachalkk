<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class UploadController extends Controller
{
    /**
     * Image upload used by CKEditor (field "upload") and the image fields (field "file").
     * Returns {url, path}; CKEditor's SimpleUploadAdapter reads "url".
     */
    public function store(Request $request)
    {
        $field = $request->hasFile('upload') ? 'upload' : 'file';
        $request->validate([$field => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,avif,pdf,mp4', 'max:12288']], [
            $field.'.max' => 'That file is over 12 MB. Export a smaller version and upload again.',
            $field.'.mimes' => 'Upload a JPG, PNG, WebP, AVIF, GIF, PDF or MP4 file. SVG is not accepted because it can carry scripts.',
        ]);

        $file = $request->file($field);
        $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'image';
        $path = $file->storeAs('uploads/'.now()->format('Y/m'), $name.'-'.Str::lower(Str::random(6)).'.'.$file->extension(), 'public');

        $media = Media::create([
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);

        return response()->json(['url' => $media->url(), 'path' => $path]);
    }

    /** Media library listing for the image picker. */
    public function index(Request $request)
    {
        return response()->json(
            Media::latest()->where('mime', 'like', 'image/%')->take(120)->get()->map(fn ($m) => ['path' => $m->path, 'url' => $m->url(), 'name' => $m->original_name])
        );
    }
}
