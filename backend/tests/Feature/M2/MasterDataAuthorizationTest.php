<?php

namespace Tests\Feature\M2;

use App\Models\Breed;
use App\Models\Item;
use App\Models\Pond;
use App\Models\Product;
use App\Models\Shed;
use App\Models\Species;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesM1Users;
use Tests\TestCase;

class MasterDataAuthorizationTest extends TestCase
{
    use CreatesM1Users, RefreshDatabase;

    /**
     * @return array<string, array{string, class-string<Model>}>
     */
    public static function modules(): array
    {
        return [
            'species' => ['species', Species::class],
            'breeds' => ['breeds', Breed::class],
            'sheds' => ['sheds', Shed::class],
            'ponds' => ['ponds', Pond::class],
            'suppliers' => ['suppliers', Supplier::class],
            'items' => ['items', Item::class],
            'products' => ['products', Product::class],
        ];
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('modules')]
    public function test_owner_and_manager_can_open_master_data_pages(string $path, string $model): void
    {
        $owner = $this->userWithRole('owner');
        $manager = $this->userWithRole('manager');
        $record = $model::factory()->create();

        foreach ([$owner, $manager] as $user) {
            $this->actingAs($user)->get('/'.$path)->assertOk();
            $this->actingAs($user)->get('/'.$path.'/create')->assertOk();
            $this->actingAs($user)->get('/'.$path.'/'.$record->getKey().'/edit')->assertOk();
        }
    }

    /**
     * @param  class-string<Model>  $model
     */
    #[DataProvider('modules')]
    public function test_cashier_and_worker_can_view_but_not_manage_master_data(string $path, string $model): void
    {
        $record = $model::factory()->create();

        foreach (['cashier', 'worker'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)->get('/'.$path)->assertOk();
            $this->actingAs($user)->get('/'.$path.'/create')->assertForbidden();
            $this->actingAs($user)->post('/'.$path, [])->assertForbidden();
            $this->actingAs($user)->put('/'.$path.'/'.$record->getKey(), [])->assertForbidden();
            $this->actingAs($user)->delete('/'.$path.'/'.$record->getKey())->assertForbidden();
        }
    }

    public function test_guests_are_redirected_to_login(): void
    {
        foreach (['species', 'breeds', 'sheds', 'ponds', 'suppliers', 'items', 'products'] as $path) {
            $this->get('/'.$path)->assertRedirect(route('login'));
            $this->post('/'.$path, [])->assertRedirect(route('login'));
        }
    }

    public function test_missing_master_data_record_returns_not_found(): void
    {
        $owner = $this->userWithRole('owner');

        $this->actingAs($owner)->get('/species/999999/edit')->assertNotFound();
        $this->actingAs($owner)->delete('/suppliers/999999')->assertNotFound();
    }

    public function test_sidebar_shows_master_data_links_for_view_roles(): void
    {
        $cashier = $this->userWithRole('cashier');

        $response = $this->actingAs($cashier)->get('/dashboard');

        $response->assertOk();
        $response->assertSee(route('species.index'));
        $response->assertSee(route('products.index'));
        $response->assertDontSee(route('users.index'));
    }
}
