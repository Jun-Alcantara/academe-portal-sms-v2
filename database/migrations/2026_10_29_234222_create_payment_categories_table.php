<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * How money reached the school: Cash, GCash, a bank transfer. Each school
 * keeps its own list, and both the cashier and the payment methods on
 * Payment Settings pick from it.
 *
 * Every school already here gets the starting list. The payment methods
 * that had one of the four fixed categories point at the matching row of
 * their school's list instead; E-Wallet, which the starting list splits
 * into GCash and Maya, becomes a category of its own for the schools that
 * used it, so nobody's method loses what it said.
 */
return new class extends Migration
{
    private const STARTING = ['Cash', 'Check', 'Bank Transfer', 'GCash', 'Maya', 'Maribank'];

    private const FROM_OLD = ['cash' => 'Cash', 'check' => 'Check', 'bank_transfer' => 'Bank Transfer', 'e_wallet' => 'E-Wallet'];

    public function up(): void
    {
        Schema::create('payment_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            // Cash is built in: it cannot be renamed or removed, and asks for no reference number.
            $table->boolean('is_cash')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
            // Removed by the school but already used, so kept for what used it.
            $table->timestamp('hidden_at')->nullable();
            $table->timestamps();

            /*
             * No unique index on the name. The list is saved whole, so two
             * categories swapping names in one save would trip it halfway
             * through; the request refuses repeats instead.
             */
            $table->index(['school_id', 'position']);
        });

        Schema::table('payment_instruction_methods', function (Blueprint $table) {
            $table->foreignId('payment_category_id')->nullable()->after('name')->constrained()->nullOnDelete();
        });

        $now = now();

        DB::table('schools')->orderBy('id')->each(function (object $school) use ($now) {
            $ids = [];

            foreach (self::STARTING as $position => $name) {
                $ids[$name] = DB::table('payment_categories')->insertGetId([
                    'school_id' => $school->id,
                    'name' => $name,
                    'is_cash' => $name === 'Cash',
                    'position' => $position,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $methods = DB::table('payment_instruction_methods')
                ->where('school_id', $school->id)
                ->whereNotNull('category')
                ->get(['id', 'category']);

            foreach ($methods as $method) {
                $name = self::FROM_OLD[$method->category] ?? null;

                if ($name === null) {
                    continue;
                }

                $ids[$name] ??= DB::table('payment_categories')->insertGetId([
                    'school_id' => $school->id,
                    'name' => $name,
                    'is_cash' => false,
                    'position' => count($ids),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('payment_instruction_methods')->where('id', $method->id)->update(['payment_category_id' => $ids[$name]]);
            }
        });

        Schema::table('payment_instruction_methods', function (Blueprint $table) {
            $table->dropColumn('category');
        });
    }

    public function down(): void
    {
        Schema::table('payment_instruction_methods', function (Blueprint $table) {
            $table->string('category', 20)->nullable()->after('name');
        });

        $back = array_flip(self::FROM_OLD);

        DB::table('payment_instruction_methods')
            ->join('payment_categories', 'payment_categories.id', '=', 'payment_instruction_methods.payment_category_id')
            ->get(['payment_instruction_methods.id', 'payment_categories.name'])
            ->each(fn (object $method) => DB::table('payment_instruction_methods')
                ->where('id', $method->id)
                ->update(['category' => $back[$method->name] ?? null]));

        Schema::table('payment_instruction_methods', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_category_id');
        });

        Schema::dropIfExists('payment_categories');
    }
};
