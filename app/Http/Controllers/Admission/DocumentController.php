<?php

namespace App\Http\Controllers\Admission;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admission\UploadDocumentRequest;
use App\Models\ApplicationDocument;
use App\Models\School;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

/**
 * Takes a file the moment a parent chooses it on the admission form, and
 * holds it until the form is sent.
 *
 * Uploading on choose is what lets a refused send keep its files: the page
 * holds only a token for each, and sends the tokens again. A held file that
 * is never sent is cleaned up after a day (see PruneHeldDocuments).
 *
 * The file goes on the private disk under a random name inside the school's
 * own folder. The parent's file name is kept only to show back to people.
 */
class DocumentController extends Controller
{
    public function store(UploadDocumentRequest $request): JsonResponse
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $file = $request->file('file');

        $document = ApplicationDocument::create([
            'school_id' => $school->id,
            'field_key' => $request->validated('field'),
            'token' => Str::random(40),
            'path' => $file->store(School::uploadFolder($school->subdomain, 'admission-documents'), ApplicationDocument::DISK),
            'original_name' => Str::limit($file->getClientOriginalName(), 200, ''),
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size' => $file->getSize(),
        ]);

        return response()->json([
            'token' => $document->token,
            'name' => $document->original_name,
            'size' => $document->size,
        ], 201);
    }
}
