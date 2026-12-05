<?php

namespace Database\Seeds;

use Illuminate\Database\Seeder;
use App\Tenant;

class TenantSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Tenant::create([
            'name' => 'Laravel',
            'domain' => 'larave.wip',
            'database' => 'laravel_tenant'
        ]);
    }
}
