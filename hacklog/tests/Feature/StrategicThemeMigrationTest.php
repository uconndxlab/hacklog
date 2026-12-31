<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StrategicThemeMigrationTest extends TestCase
{
    public function test_theme_constraints_and_rollback_preserve_existing_projects(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('sqlite', DB::getDriverName());
        $this->assertSame(':memory:', DB::getDatabaseName());
        $this->assertSame('', DB::selectOne('PRAGMA database_list')->file);
        $this->assertSame(1, DB::selectOne('PRAGMA foreign_keys')->foreign_keys);

        $create = database_path('migrations/2026_12_31_140613_create_strategic_themes_table.php');
        $assign = database_path('migrations/2026_12_31_140807_add_strategic_theme_id_to_projects_table.php');
        $prior = array_filter(glob(database_path('migrations/*.php')), fn ($file) => basename($file) < basename($create));
        $migrator = app('migrator');
        $migrator->getRepository()->createRepository();
        $migrator->run($prior);

        $id = DB::table('projects')->insertGetId(['name' => 'Existing']);
        $before = DB::table('projects')->find($id);
        $themes = require $create;
        $projects = require $assign;
        $themes->up();
        $projects->up();
        $index = 'projects_strategic_theme_id_index';
        $this->assertTrue(Schema::hasIndex('projects', $index));
        $this->assertCount(1, array_filter(Schema::getIndexes('projects'),
            fn ($item) => $item['columns'] === ['strategic_theme_id']
        ));
        $this->assertEquals((object) array_merge((array) $before, ['strategic_theme_id' => null]), DB::table('projects')->find($id));

        $theme = DB::table('strategic_themes')->insertGetId(['name' => 'Team', 'normalized_name' => 'team']);
        $this->assertConstraint('NOT NULL', fn () => DB::table('strategic_themes')->insert(['name' => 'Missing']));
        $this->assertConstraint('UNIQUE', fn () => DB::table('strategic_themes')->insert([
            'name' => 'TEAM', 'normalized_name' => 'team', 'active' => false,
        ]));

        $second = DB::table('projects')->insertGetId(['name' => 'New']);
        $this->assertNull(DB::table('projects')->find($second)->strategic_theme_id);
        $this->assertConstraint('FOREIGN KEY', fn () => DB::table('projects')->where('id', $id)->update(['strategic_theme_id' => 999999]));
        $this->assertSame(2, DB::table('projects')->whereIn('id', [$id, $second])->update(['strategic_theme_id' => $theme]));
        $this->assertConstraint('FOREIGN KEY', fn () => DB::table('strategic_themes')->where('id', $theme)->delete());

        $projects->down();
        $this->assertFalse(Schema::hasIndex('projects', $index));
        $themes->down();
        $this->assertFalse(Schema::hasColumn('projects', 'strategic_theme_id'));
        $this->assertFalse(Schema::hasTable('strategic_themes'));
        $this->assertEquals($before, DB::table('projects')->find($id));
        $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
    }

    private function assertConstraint(string $constraint, callable $operation): void
    {
        try {
            $operation();
            $this->fail("Expected a $constraint constraint violation.");
        } catch (QueryException $exception) {
            $this->assertStringContainsString("$constraint constraint failed", $exception->getMessage());
        }
    }
}
