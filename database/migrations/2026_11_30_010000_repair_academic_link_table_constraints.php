<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Restores missing indexes and foreign keys on two link tables.
 *
 * On databases where 2026_05_18_080000_create_academic_core_tables and
 * 2026_05_18_110000_link_ganti_go_replacements_to_academic_core first failed on an
 * auto-generated foreign key name longer than MySQL's 64-character limit, the tables had
 * already been created. The migrations were then re-run and skipped table creation
 * (hasTable guards), leaving the tables without some or all of their indexes and keys.
 *
 * Only what is missing is added, using the same names the (now fixed) original migrations
 * use, so fresh databases, where everything already exists, are left untouched. No data is
 * changed.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->repair(
            'academic_subject_offering_class_groups',
            uniqueName: 'academic_offering_class_unique',
            uniqueColumns: ['academic_subject_offering_id', 'academic_class_group_id'],
            indexes: [
                'academic_offering_class_offering_index' => 'academic_subject_offering_id',
                'academic_offering_class_group_index' => 'academic_class_group_id',
            ],
            foreignKeys: [
                ['column' => 'academic_subject_offering_id', 'on' => 'academic_subject_offerings', 'onDelete' => 'cascade', 'name' => 'academic_offering_class_offering_fk'],
                ['column' => 'academic_class_group_id', 'on' => 'academic_class_groups', 'onDelete' => 'restrict', 'name' => 'academic_offering_class_group_fk'],
            ],
        );

        $this->repair(
            'ganti_go_replacement_class_groups',
            uniqueName: 'ganti_go_replacement_academic_class_unique',
            uniqueColumns: ['class_replacement_id', 'academic_class_group_id'],
            indexes: [
                'ganti_go_replacement_academic_class_index' => 'academic_class_group_id',
            ],
            foreignKeys: [
                ['column' => 'class_replacement_id', 'on' => 'class_replacements', 'onDelete' => 'cascade', 'name' => 'ganti_go_replacement_class_groups_class_replacement_id_foreign'],
                ['column' => 'academic_class_group_id', 'on' => 'academic_class_groups', 'onDelete' => 'restrict', 'name' => 'ganti_go_replacement_class_group_fk'],
            ],
        );
    }

    /**
     * Intentionally empty: on fresh databases these keys belong to the original create
     * migrations, so rolling back this repair must not remove them.
     */
    public function down(): void {}

    /**
     * @param  list<string>  $uniqueColumns
     * @param  array<string, string>  $indexes  index name => column
     * @param  list<array{column: string, on: string, onDelete: string, name: string}>  $foreignKeys
     */
    private function repair(string $table, string $uniqueName, array $uniqueColumns, array $indexes, array $foreignKeys): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }

        $existingForeignKeyColumns = collect(Schema::getForeignKeys($table))
            ->map(fn (array $foreignKey): string => implode(',', $foreignKey['columns']))
            ->all();

        $needsUnique = ! Schema::hasIndex($table, $uniqueName) && ! Schema::hasIndex($table, $uniqueColumns, 'unique');
        $missingIndexes = array_filter(
            $indexes,
            fn (string $column, string $name): bool => ! Schema::hasIndex($table, $name),
            ARRAY_FILTER_USE_BOTH
        );
        $missingForeignKeys = array_filter(
            $foreignKeys,
            fn (array $foreignKey): bool => ! in_array($foreignKey['column'], $existingForeignKeyColumns, true)
        );

        if (! $needsUnique && $missingIndexes === [] && $missingForeignKeys === []) {
            return;
        }

        // Indexes first, so MySQL backs the new foreign keys with them instead of creating extra ones.
        Schema::table($table, function (Blueprint $blueprint) use ($needsUnique, $uniqueColumns, $uniqueName, $missingIndexes, $missingForeignKeys): void {
            if ($needsUnique) {
                $blueprint->unique($uniqueColumns, $uniqueName);
            }

            foreach ($missingIndexes as $name => $column) {
                $blueprint->index($column, $name);
            }

            foreach ($missingForeignKeys as $foreignKey) {
                $definition = $blueprint->foreign($foreignKey['column'], $foreignKey['name'])
                    ->references('id')
                    ->on($foreignKey['on']);

                $foreignKey['onDelete'] === 'cascade' ? $definition->cascadeOnDelete() : $definition->restrictOnDelete();
            }
        });
    }
};
