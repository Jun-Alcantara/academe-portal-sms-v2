<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Every step of an application's back and forth: sent by the family, sent
 * back or waitlisted by staff with a note, changed by the family with the
 * answers that changed, approved or declined. Never edited.
 *
 * Applications already sent get what is known of their history from their
 * own columns. Which answers a family changed was never kept, so those
 * steps have none. A note left on an application decided since is only
 * known to have been a sending back when the family changed it after.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('kind');
            // Null when the family took the step.
            $table->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            // What the family changed: label, before, after, as read at the time.
            $table->json('changes')->nullable();
            $table->timestamp('happened_at');
            $table->timestamps();

            $table->index(['application_id', 'happened_at']);
        });

        $now = now();

        DB::table('applications')->orderBy('id')->each(function (object $application) use ($now) {
            $event = fn (string $kind, mixed $at, ?int $by = null, ?string $note = null) => [
                'school_id' => $application->school_id,
                'application_id' => $application->id,
                'kind' => $kind,
                'done_by' => $by,
                'note' => $note,
                'changes' => null,
                'happened_at' => $at,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $events = [$event('sent', $application->created_at)];

            if ($application->staff_note_at !== null) {
                $kind = match (true) {
                    $application->status === 'waiting_list' => 'waitlisted',
                    $application->status === 'needs_changes', $application->resubmitted_at !== null => 'sent_back',
                    default => null,
                };

                if ($kind !== null) {
                    $events[] = $event($kind, $application->staff_note_at, $application->staff_note_by, $application->staff_note);
                }
            }

            if ($application->resubmitted_at !== null) {
                $events[] = $event('changed', $application->resubmitted_at);
            }

            if (in_array($application->status, ['approved', 'declined'], true) && $application->decided_at !== null) {
                $events[] = $event($application->status, $application->decided_at, $application->decided_by, $application->decline_reason);
            }

            DB::table('application_events')->insert($events);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_events');
    }
};
