<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class LocalDemoSeeder extends Seeder
{
    public function run(): void
    {
        $connection = DB::connection();
        if (
            !app()->environment('local') ||
            $connection->getDatabaseName() !== 'remote_qbx_local' ||
            config('database.connections.mysql.host') !== '127.0.0.1' ||
            (string) config('database.connections.mysql.port') !== '3307'
        ) {
            throw new RuntimeException('LocalDemoSeeder may only run against the isolated local demo database.');
        }

        $credentialPath = base_path('.local/demo-login.json');
        $credentialDir = dirname($credentialPath);
        if (!is_dir($credentialDir) && !mkdir($credentialDir, 0700, true) && !is_dir($credentialDir)) {
            throw new RuntimeException('Cannot create the local demo credentials directory.');
        }
        if (is_file($credentialPath)) {
            $credentials = json_decode((string) file_get_contents($credentialPath), true);
            $password = $credentials['password'] ?? null;
        } else {
            $password = Str::random(24);
            file_put_contents($credentialPath, json_encode([
                'email' => 'local.admin@example.test',
                'password' => $password,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL);
        }
        if (!is_string($password) || strlen($password) < 12) {
            throw new RuntimeException('Local demo password is missing or invalid.');
        }

        $now = now()->toDateTimeString();
        DB::transaction(function () use ($now, $password): void {
            foreach ([1 => 'super', 2 => 'admin', 3 => 'user'] as $id => $name) {
                DB::table('roles')->updateOrInsert(['id' => $id], [
                    'name' => $name,
                    'guard_name' => 'web',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::table('facilities')->updateOrInsert(['id' => 1], [
                'name' => 'Local Demo Facility',
                'description' => 'Synthetic data for local development',
                'timezone' => 'Asia/Jakarta',
                'user_id' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('workgroups')->updateOrInsert(['id' => 1], [
                'name' => 'Demo Workgroup',
                'facility_id' => 1,
                'user_id' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('workstations')->updateOrInsert(['id' => 1], [
                'name' => 'Demo Workstation',
                'workstation_key' => 'LOCAL-DEMO-WS-001',
                'workgroup_id' => 1,
                'computer_name' => 'LOCAL-DEMO',
                'last_connected' => $now,
                'user_id' => 1,
                'app' => 'perfectlum',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('displays')->updateOrInsert(['id' => 1], [
                'model' => 'Demo Monitor',
                'manufacturer' => 'Local Demo',
                'serial' => 'LOCAL-DEMO-DISPLAY-001',
                'width' => '1920',
                'height' => '1080',
                'active' => 1,
                'connected' => 1,
                'workstation_id' => 1,
                'user_id' => 1,
                'errors' => '{}',
                'status' => 1,
                'app' => 'perfectlum',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('display_preferences')->updateOrInsert(['id' => 1], [
                'name' => 'exclude',
                'value' => '0',
                'display_id' => '1',
                'user_id' => 1,
                'visible' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('users')->updateOrInsert(['id' => 1], [
                'name' => 'local_admin',
                'fullname' => 'Local Demo Admin',
                'email' => 'local.admin@example.test',
                'platform' => 'perfectlum',
                'password' => Hash::make($password),
                'enabled' => 1,
                'status' => 1,
                'facility_id' => 1,
                'timezone' => 'Asia/Jakarta',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('model_has_roles')->insertOrIgnore([
                'role_id' => 1,
                'model_type' => 'App\\Models\\User',
                'model_id' => 1,
            ]);
            DB::table('settings')->updateOrInsert(['title' => 'Site name'], [
                'name' => 'site_name',
                'value' => 'Remote QBX Local Demo',
                'type' => 'text',
                'description' => 'Local demo site label',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach (glob(database_path('migrations/*.php')) ?: [] as $path) {
                $migration = pathinfo($path, PATHINFO_FILENAME);
                DB::table('migrations')->updateOrInsert(['migration' => $migration], ['batch' => 1]);
            }
        });
    }
}
