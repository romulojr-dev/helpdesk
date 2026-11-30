<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

/**
 * Departments and categories every installation needs. Avoids factories and
 * Faker so it also runs in production, where dev packages are not installed.
 */
class CatalogSeeder extends Seeder
{
    private const array CATALOG = [
        'IT Support' => ['Hardware', 'Software', 'Network', 'Account access'],
        'Billing' => ['Invoices', 'Payments', 'Refunds'],
        'Facilities' => ['Maintenance', 'Office supplies'],
    ];

    public function run(): void
    {
        foreach (self::CATALOG as $departmentName => $categories) {
            $department = Department::query()->firstOrCreate(['name' => $departmentName]);

            foreach ($categories as $name) {
                $department->categories()->firstOrCreate(['name' => $name]);
            }
        }
    }
}
