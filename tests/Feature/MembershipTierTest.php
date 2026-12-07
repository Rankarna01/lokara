<?php

namespace Tests\Feature;

use App\Livewire\Pos\Terminal;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MembershipTierTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_membership_tier_follows_points_from_bronze_to_platinum(): void
    {
        $this->assertSame('bronze', Customer::membershipTierForPoints(0));
        $this->assertSame('bronze', Customer::membershipTierForPoints(199));
        $this->assertSame('silver', Customer::membershipTierForPoints(200));
        $this->assertSame('gold', Customer::membershipTierForPoints(500));
        $this->assertSame('platinum', Customer::membershipTierForPoints(1000));
    }

    public function test_cashier_can_register_bronze_member_from_pos(): void
    {
        $dina = User::where('email', 'dina@kopiruangpagi.id')->firstOrFail();

        Livewire::actingAs($dina)
            ->test(Terminal::class)
            ->call('openNewMemberForm')
            ->assertSet('newMemberTier', 'bronze')
            ->set('newMemberName', 'Bayu Bronze')
            ->set('newMemberPhone', '081288880000')
            ->call('saveNewMember')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('customers', [
            'tenant_id' => $dina->tenant_id,
            'phone' => '081288880000',
            'membership_tier' => 'bronze',
        ]);
    }

    public function test_pos_rejects_tier_outside_membership_ladder(): void
    {
        $dina = User::where('email', 'dina@kopiruangpagi.id')->firstOrFail();

        Livewire::actingAs($dina)
            ->test(Terminal::class)
            ->call('openNewMemberForm')
            ->set('newMemberName', 'Member Salah Tier')
            ->set('newMemberPhone', '081277700000')
            ->set('newMemberTier', 'diamond')
            ->call('saveNewMember')
            ->assertHasErrors(['newMemberTier']);
    }
}
