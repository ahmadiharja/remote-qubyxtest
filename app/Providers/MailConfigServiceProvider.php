<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Storage;
use DB;
use Config;
use App\Models\Setting;

class MailConfigServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the application services.
     *
     * @return void
     */
    public function boot()
    {
        //
    }

    private function getSetting($name) {
        $s = DB::table('settings')->where('name', $name)->first();
        return $s?$s->value:'';
    }
    /**
     * Register the application services.
     *
     * @return void
     */
    public function register()
    {
        try {
            if (\Schema::hasTable('settings')) {
                $config = Config::get('app');   

                $settings = DB::table('settings')->get();
                foreach ($settings as $setting) {
                    if ($setting->value) {
                        if ($setting->type == 'file') {
                            $config[$setting->name] = Storage::url($setting->value);
                        } else {
                            $config[$setting->name] = $setting->value;
                        }
                    }
                }
                        
                Config::set('app', $config);
            }
            
            if (\Schema::hasTable('smtp_settings')) {
                $smtp_settings = DB::table('smtp_settings')->first();
                if ($smtp_settings) {
                    $config = Config::get('mail');
                    $driver = trim((string) ($smtp_settings->driver ?? ''));

                    if ($driver !== '') {
                        if ($driver === 'sendmail') {
                            $config['default'] = 'sendmail';
                        } elseif ($driver === 'log') {
                            $config['default'] = 'log';
                        } elseif ($driver === 'smtp' && $smtp_settings->host && $smtp_settings->port) {
                            $config['default'] = 'smtp';
                            $config['mailers']['smtp']['host'] = $smtp_settings->host;
                            $config['mailers']['smtp']['port'] = $smtp_settings->port;
                            $config['mailers']['smtp']['encryption'] = $smtp_settings->encryption ?: null;
                            $config['mailers']['smtp']['username'] = $smtp_settings->username ?: null;
                            $config['mailers']['smtp']['password'] = $smtp_settings->password ?: null;
                        }
                    }

                    if ($smtp_settings->senderemail != '') {
                        $config['from']['address'] = $smtp_settings->senderemail;
                    }

                    if ($smtp_settings->sendername != '') {
                        $config['from']['name'] = $smtp_settings->sendername;
                    } else {
                        $appConfig = Config::get('app');
                        $config['from']['name'] = $appConfig['name'] . ' Administrator';
                    }

                    Config::set('mail', $config);
                }
            }

            
        } catch (\PDOException $ex) {
            // do nothing
        }
    }
}
