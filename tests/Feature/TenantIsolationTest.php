<?php

namespace Tests\Feature;

use App\Models\DonationCase;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_cannot_see_another_institutions_cases(): void
    {
        $mine = Institution::factory()->create();
        $other = Institution::factory()->create();

        $me = User::factory()->admin()->create(['institution_id' => $mine->id]);

        $myCase = DonationCase::create([
            'institution_id' => $mine->id,
            'title' => 'حالة جهتي',
            'status' => DonationCase::STATUS_OPEN,
        ]);

        $otherCase = DonationCase::create([
            'institution_id' => $other->id,
            'title' => 'حالة جهة تانية',
            'status' => DonationCase::STATUS_OPEN,
        ]);

        $this->actingAs($me)
            ->get(route('cases.index'))
            ->assertOk()
            ->assertSee($myCase->title)
            ->assertDontSee($otherCase->title);

        $this->actingAs($me)
            ->get(route('cases.show', $otherCase))
            ->assertNotFound();
    }

    public function test_a_user_cannot_edit_a_case_from_another_institution(): void
    {
        $mine = Institution::factory()->create();
        $other = Institution::factory()->create();

        $me = User::factory()->admin()->create(['institution_id' => $mine->id]);

        $otherCase = DonationCase::create([
            'institution_id' => $other->id,
            'title' => 'حالة جهة تانية',
            'status' => DonationCase::STATUS_OPEN,
        ]);

        $this->actingAs($me)
            ->get(route('cases.edit', $otherCase))
            ->assertNotFound();
    }

    public function test_entry_user_cannot_create_cases(): void
    {
        $institution = Institution::factory()->create();
        $entry = User::factory()->create(['institution_id' => $institution->id]);

        $this->actingAs($entry)
            ->get(route('cases.create'))
            ->assertForbidden();
    }
}
