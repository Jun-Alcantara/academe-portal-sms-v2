<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Opening a file a parent sent with an application.
 *
 * These are minors' papers, so a file is never at a public address and
 * never at a link that lasts. Asking to see one (show) checks who is asking
 * and hands back a fresh link that works for five minutes. That link (file)
 * checks again: it has to be signed, unexpired, on this school's address,
 * and opened by someone signed in here who may review applicants. A link
 * copied into a chat, or opened from another school, gets nothing.
 *
 * Both routes sit behind the Review applicants permission and the school
 * membership check; the file is matched to the application and the
 * application to the school here as well.
 */
class ApplicationDocumentController extends Controller
{
    /** How long a link to a file works, in minutes. */
    public const LINK_MINUTES = 5;

    public function show(Application $application, ApplicationDocument $document): RedirectResponse
    {
        $this->ensureBelongs($application, $document);

        return redirect()->to(URL::temporarySignedRoute(
            'school.applicants.document.file',
            now()->addMinutes(self::LINK_MINUTES),
            ['application' => $application, 'document' => $document],
        ));
    }

    public function file(Application $application, ApplicationDocument $document): StreamedResponse
    {
        $this->ensureBelongs($application, $document);

        $response = Storage::disk(ApplicationDocument::DISK)->response(
            $document->path,
            $document->original_name,
            ['Content-Type' => $document->mime_type, 'Cache-Control' => 'private, no-store'],
            'inline',
        );

        // A file uploaded as an image or a PDF must never be read by the browser as anything else.
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    private function ensureBelongs(Application $application, ApplicationDocument $document): void
    {
        $school = app(CurrentSchool::class)->getOrFail();

        abort_unless(
            $application->school_id === $school->id
                && $document->school_id === $school->id
                && $document->application_id === $application->id
                && Storage::disk(ApplicationDocument::DISK)->exists($document->path),
            404,
        );
    }
}
