<?php

use App\Services\OrganizationChartRoster;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('organization_chart_assignments')) {
            Schema::create('organization_chart_assignments', function (Blueprint $table): void {
                $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
                $table->string('placement', 20);
            });
        }

        $staff = DB::table('users')->where('is_super_admin', false)->get(['id', 'name']);
        $rows = app(OrganizationChartRoster::class)->initialPlacements($staff)
            ->map(fn (string $placement, int $id) => ['user_id' => $id, 'placement' => $placement])
            ->values()
            ->all();

        if ($rows !== []) {
            DB::table('organization_chart_assignments')->upsert($rows, ['user_id'], ['user_id']);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_chart_assignments');
    }
};
