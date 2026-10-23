<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * A file a parent attached to an admission form, such as a PSA birth
 * certificate.
 *
 * A file is uploaded the moment it is chosen, before the application
 * exists, so a refused send never makes the parent upload it again. Until
 * the application is sent, application_id is null and the file is "held";
 * held files left behind are cleaned up after a day. The browser only ever
 * knows a file by its token.
 *
 * The file itself is on the private disk under a random name. The parent's
 * own file name is kept only to show back to people.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('application_id')->nullable()->constrained()->cascadeOnDelete();

            // The question it answers.
            $table->string('field_key');

            $table->string('token', 40)->unique();
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type');
            $table->unsignedInteger('size');
            $table->timestamps();

            $table->index(['application_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_documents');
    }
};
