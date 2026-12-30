<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workspaces', function (Blueprint $table) {
            $table->char('default_currency', 3)->default('USD');
            $table->string('default_language', 5)->default('en');
            $table->decimal('default_tax_rate', 5, 2)->default(0);
        });

        Schema::table('proposals', function (Blueprint $table) {
            $table->char('currency', 3)->default('USD');
            $table->string('language', 5)->default('en');
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_total', 10, 2)->default(0);
            $table->timestamp('decided_at')->nullable()->index();
            $table->string('decided_by_name')->nullable();
            $table->text('decision_note')->nullable();
        });

        Schema::table('proposal_items', function (Blueprint $table) {
            $table->decimal('quantity', 10, 2)->default(1)->change();
        });

        $this->fillDecisionDates();
    }

    /**
     * Older answers have no date of their own: the activity log knows it.
     */
    private function fillDecisionDates(): void
    {
        DB::table('proposals')
            ->whereIn('status', ['accepted', 'rejected'])
            ->orderBy('id')
            ->select(['id', 'status', 'updated_at'])
            ->each(function (object $proposal) {
                $loggedAt = DB::table('proposal_activities')
                    ->where('proposal_id', $proposal->id)
                    ->where('type', 'proposal_'.$proposal->status)
                    ->max('created_at');

                DB::table('proposals')
                    ->where('id', $proposal->id)
                    ->update(['decided_at' => $loggedAt ?? $proposal->updated_at]);
            });
    }

    public function down(): void
    {
        Schema::table('proposal_items', function (Blueprint $table) {
            $table->unsignedInteger('quantity')->default(1)->change();
        });

        Schema::table('proposals', function (Blueprint $table) {
            $table->dropIndex(['decided_at']);
            $table->dropColumn([
                'currency', 'language', 'tax_rate', 'tax_total', 'decided_at', 'decided_by_name', 'decision_note',
            ]);
        });

        Schema::table('workspaces', function (Blueprint $table) {
            $table->dropColumn(['default_currency', 'default_language', 'default_tax_rate']);
        });
    }
};
