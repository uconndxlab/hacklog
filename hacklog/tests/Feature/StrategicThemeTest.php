<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\StrategicTheme;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StrategicThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_and_rename_derive_the_key_and_ignore_mass_assigned_keys(): void
    {
        $theme = StrategicTheme::create([
            'name' => "\u{00A0}Stra\u{00DF}e  A\n",
            'normalized_name' => 'forged',
        ])->refresh();
        $this->assertTrue($theme->active);
        $this->assertSame("Stra\u{00DF}e  A", $theme->name);
        $this->assertSame('strasse  a', $theme->normalized_name);
        $this->assertArrayNotHasKey('normalized_name', $theme->toArray());

        $theme->update(['name' => " \tNew Name ", 'normalized_name' => 'forged']);
        $this->assertSame('New Name', $theme->refresh()->name);
        $this->assertSame('new name', $theme->normalized_name);
    }

    public function test_inactive_theme_reserves_its_name_across_case_and_whitespace_variants(): void
    {
        StrategicTheme::create(['name' => "\u{00C9}quipe A", 'active' => false]);
        StrategicTheme::create(['name' => 'Equipe A']);
        StrategicTheme::create(['name' => "\u{00C9}quipe  A"]);

        $this->expectException(UniqueConstraintViolationException::class);
        StrategicTheme::create(['name' => " \t\u{00E9}QUIPE a\u{00A0}"]);
    }

    public function test_rename_cannot_collide_with_another_theme(): void
    {
        StrategicTheme::create(['name' => 'Alpha']);
        $theme = StrategicTheme::create(['name' => 'Beta']);

        $this->expectException(UniqueConstraintViolationException::class);
        $theme->update(['name' => ' ALPHA ']);
    }

    public static function invalidNames(): array
    {
        return [[''], [" \t\n\u{00A0}"], [null], [str_repeat('a', 256)]];
    }

    #[DataProvider('invalidNames')]
    public function test_invalid_names_are_rejected(?string $name): void
    {
        $this->expectException(ValidationException::class);
        StrategicTheme::create(['name' => $name]);
    }

    public function test_full_length_unicode_names_keep_the_entire_folded_key(): void
    {
        $name = str_repeat("\u{1F52}", 255);
        $theme = StrategicTheme::create(['name' => $name])->refresh();
        $this->assertSame(1530, strlen($theme->normalized_name));
        $this->assertSame(StrategicTheme::normalizeName($name), $theme->normalized_name);
    }

    public function test_projects_can_share_and_remove_a_theme(): void
    {
        $theme = StrategicTheme::create(['name' => 'Shared']);
        $first = Project::create(['name' => 'First']);
        $this->assertNull($first->strategicTheme);
        $first->strategicTheme()->associate($theme)->save();
        $second = Project::create(['name' => 'Second', 'strategic_theme_id' => $theme->id]);
        $this->assertTrue($first->fresh()->strategicTheme->is($theme));
        $this->assertEqualsCanonicalizing([$first->id, $second->id], $theme->projects->modelKeys());

        $second->strategicTheme()->dissociate()->save();
        $this->assertNull($second->fresh()->strategicTheme);
        $this->assertSame([$first->id], $theme->fresh()->projects->modelKeys());
    }
}
