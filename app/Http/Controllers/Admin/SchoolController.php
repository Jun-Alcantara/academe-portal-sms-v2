<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SchoolStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSchoolRequest;
use App\Mail\SchoolAdminInvitation;
use App\Models\School;
use App\Models\SchoolInvite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Super Admin's school list and the form that creates one.
 *
 * This is the Super Admin's landing screen: until schools exist there is
 * nothing else for the account that sits above all of them to do.
 */
class SchoolController extends Controller
{
    public function index(): Response
    {
        $schools = School::query()
            ->withCount(['invites as outstanding_invites_count' => fn ($q) => $q->outstanding()])
            ->latest()
            ->get()
            ->map(fn (School $school) => [
                'id' => $school->id,
                'name' => $school->name,
                'prefix' => $school->prefix,
                'host' => $school->host(),
                'url' => $school->url(),
                'logoUrl' => $school->logoUrl(),
                'status' => $school->status->value,
                'statusLabel' => $school->status->label(),
                'createdAt' => $school->created_at?->toDayDateTimeString(),
                /*
                 * Whether an invite is still outstanding is what the row's
                 * resend action reads — and, until someone accepts, the only
                 * thing the list can say about the school's admin. The Super
                 * Admin never typed a name; the person types their own.
                 */
                'hasOutstandingInvite' => $school->outstanding_invites_count > 0,
                'resendUrl' => route('admin.schools.invite', $school),
            ]);

        return Inertia::render('Admin/Schools/Index', [
            'schools' => $schools,
            'createUrl' => route('admin.schools.create'),
            'dashboardUrl' => route('admin.dashboard'),
            'logoutUrl' => route('admin.logout'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Schools/Create', [
            'submitUrl' => route('admin.schools.store'),
            'cancelUrl' => route('admin.dashboard'),
            'dashboardUrl' => route('admin.dashboard'),
            'logoutUrl' => route('admin.logout'),
            /*
             * The form shows the full address as the short part is typed, so
             * there is no doubt what it will be. The base comes from the
             * server so the screen never has to know it.
             */
            'baseDomain' => config('schools.base_domain'),
            'maxLogoKilobytes' => config('schools.max_logo_kilobytes'),
        ]);
    }

    public function store(StoreSchoolRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        /*
         * The logo is stored before the transaction so a failed upload never
         * leaves a half-made school behind. A file with no school is harmless
         * by comparison — nothing points at it.
         */
        $logoPath = $request->file('logo')->store('school-logos', 'public');

        [$school, $invite, $token] = DB::transaction(function () use ($validated, $logoPath) {
            $school = School::create([
                'subdomain' => $validated['subdomain'],
                'name' => $validated['name'],
                'prefix' => $validated['prefix'],
                'logo_path' => $logoPath,
                'status' => SchoolStatus::PendingSetup,
            ]);

            [$invite, $token] = SchoolInvite::issueFor($school, $validated['admin_email']);

            return [$school, $invite, $token];
        });

        Mail::to($invite->email)->send(new SchoolAdminInvitation($school, $token));

        return redirect()
            ->route('admin.dashboard')
            ->with('status', "{$school->name} has been created and an invite sent to {$invite->email}.");
    }
}
