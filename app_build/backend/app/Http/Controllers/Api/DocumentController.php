<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class DocumentController extends Controller
{
    /**
     * Display a listing of the trip's documents.
     */
    public function index(Trip $trip)
    {
        if (!$trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $documents = $trip->documents()
            ->with(['uploader', 'category'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $documents
        ]);
    }

    /**
     * Store a newly uploaded document.
     */
    public function store(Request $request, Trip $trip)
    {
        if (!$trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'document' => 'required|file|max:10240', // 10MB limit
            'category_id' => 'nullable|exists:categories,id',
            'type' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false, 
                'message' => 'Validation error.',
                'errors' => $validator->errors()
            ], 422);
        }

        $file = $request->file('document');
        $path = $file->store('trip_documents/'.$trip->id, 'private');

        $document = $trip->documents()->create([
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'size_bytes' => $file->getSize(),
            'file_type' => $file->getMimeType(),
            'category_id' => $request->input('category_id') ?: null,
            'uploaded_by_user_id' => Auth::id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Document uploaded successfully.',
            'data' => $document->load(['uploader', 'category'])
        ], 201);
    }

    /**
     * Download the document.
     */
    public function download(Document $document)
    {
        if (!$document->trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        if (!Storage::disk('private')->exists($document->file_path)) {
            return response()->json(['success' => false, 'message' => 'File not found.'], 404);
        }

        return response()->download(
            Storage::disk('private')->path($document->file_path), 
            $document->file_name
        );
    }

    /**
     * Remove the document.
     */
    public function destroy(Document $document)
    {
        if (!$document->trip->users()->where('user_id', Auth::id())->exists()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        Storage::disk('private')->delete($document->file_path);
        $document->delete();

        return response()->json([
            'success' => true,
            'message' => 'Document removed successfully.'
        ]);
    }
}
