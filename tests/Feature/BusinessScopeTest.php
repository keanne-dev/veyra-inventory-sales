<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Concerns\BelongsToBusiness;
use App\Support\CurrentBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

/**
 * The tenant scope is the app's single most important safety property: no
 * request may ever read another business's rows. It is tested against a
 * throwaway probe model so the guarantee is verified before any real tenant
 * table exists.
 */
class BusinessScopeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('tenant_probes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id');
            $table->string('name');
            $table->timestamps();
        });
    }

    private function actAs(Business $business): void
    {
        app(CurrentBusiness::class)->set($business);
    }

    public function test_queries_only_return_rows_from_the_current_business(): void
    {
        $mine = Business::factory()->create();
        $theirs = Business::factory()->create();

        $this->actAs($mine);
        TenantProbe::create(['name' => 'Mine']);

        $this->actAs($theirs);
        TenantProbe::create(['name' => 'Theirs']);

        $this->assertSame(['Theirs'], TenantProbe::pluck('name')->all());

        $this->actAs($mine);
        $this->assertSame(['Mine'], TenantProbe::pluck('name')->all());
        $this->assertSame(1, TenantProbe::count());
    }

    public function test_business_id_is_filled_from_the_current_context(): void
    {
        $business = Business::factory()->create();

        $this->actAs($business);
        $probe = TenantProbe::create(['name' => 'Auto-assigned']);

        $this->assertSame($business->id, $probe->business_id);
        $this->assertTrue($probe->business->is($business));
    }

    public function test_the_scope_fails_closed_without_a_business(): void
    {
        $business = Business::factory()->create();

        // Write outside any tenant context using the explicit escape hatch.
        TenantProbe::withoutTenancy()->create([
            'business_id' => $business->id,
            'name' => 'Exists but unscoped',
        ]);

        app(CurrentBusiness::class)->clear();

        $this->assertSame(0, TenantProbe::count());
    }

    public function test_creating_without_a_business_throws(): void
    {
        $this->expectException(LogicException::class);

        app(CurrentBusiness::class)->clear();
        TenantProbe::create(['name' => 'Orphan']);
    }

    public function test_a_specific_business_can_be_queried_explicitly(): void
    {
        $mine = Business::factory()->create();
        $theirs = Business::factory()->create();

        $this->actAs($mine);
        TenantProbe::create(['name' => 'Mine']);

        $this->actAs($theirs);
        TenantProbe::create(['name' => 'Theirs']);

        // The escape hatch used by seeders and reporting jobs.
        $this->assertSame(['Theirs'], TenantProbe::forBusiness($theirs)->pluck('name')->all());
        $this->assertSame(2, TenantProbe::withoutTenancy()->count());
    }
}

/**
 * Stand-in tenant model. Using the real trait means the test exercises the
 * production code path, not a copy of it.
 */
class TenantProbe extends Model
{
    use BelongsToBusiness;

    protected $table = 'tenant_probes';

    protected $guarded = [];
}
