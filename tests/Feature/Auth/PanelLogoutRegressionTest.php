<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PanelLogoutRegressionTest extends TestCase
{
    public function test_panel_logout_redirects_to_login_and_clears_session(): void
    {
        // Only the user schema is needed; no live database or unrelated migrations.
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:', 'session.driver'=>'array']);
        DB::purge('sqlite');
        (require database_path('migrations/2014_10_12_000000_create_users_table.php'))->up();
        (require database_path('migrations/2026_08_30_000001_add_role_and_security_columns_to_users_table.php'))->up();

        foreach ([User::factory()->superAdmin()->create(), User::factory()->packageEditor()->create()] as $user) {
            $this->actingAs($user)->withSession(['logout_test'=>'old session'])
                ->post(route('logout'))->assertRedirect(route('login'))->assertSessionMissing('logout_test');
            $this->assertGuest();
        }
    }
}
