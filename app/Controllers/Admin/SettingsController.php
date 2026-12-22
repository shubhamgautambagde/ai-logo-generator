<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Audit;
use App\Core\Request;
use App\Core\Security;
use App\Core\Settings;
use App\Core\Validator;

class SettingsController extends Controller
{
    public function index(Request $req)
    {
        $all = Settings::all();
        $key = (string)($all['provider.api_key'] ?? '');
        return $this->view('admin/settings', [
            'title'      => 'Settings',
            'nav'        => 'settings',
            'settings'   => $all,
            'keyMasked'  => $key === '' ? '' : '••••' . substr($key, -4),
            'gatewayOn'  => (string)($all['provider.payment_gateway'] ?? 'none') !== 'none',
        ], 'admin');
    }

    public function save(Request $req)
    {
        $data = $req->input();
        $v = Validator::make($data, [
            'site_name'               => 'required|max:80',
            'site_tagline'            => 'max:160',
            'site_brand_color'         => 'hex',
            'site_support_email'      => 'email',
            'quota_guest_generations' => 'int',
            'quota_guest_exports'       => 'int',
            'provider_endpoint'        => 'url',
            'provider_model'            => 'max:80',
            'mail_from'                => 'email',
        ]);
        if ($v->fails()) {
            \App\Core\Session::flash('errors', $v->errors());
            return $this->redirect('/admin/settings');
        }
        $map = [
            'site.name'                => trim((string)$data['site_name']),
            'site.tagline'             => trim((string)$data['site_tagline']),
            'site.brand_color'         => Security::hexColor((string)$data['site_brand_color']) ?: '#4f46e5',
            'site.support_email'      => trim((string)($data['site_support_email'] ?? '')),
            'quota.guest_generations' => (string)(int)($data['quota_guest_generations'] ?? 0),
            'quota.guest_exports'       => (string)(int)($data['quota_guest_exports'] ?? 0),
            'provider.image_engine'   => in_array($data['provider_image_engine'] ?? 'local', ['local', 'external'], true) ? $data['provider_image_engine'] : 'local',
            'provider.endpoint'         => trim((string)($data['provider_endpoint'] ?? '')),
            'provider.model'            => trim((string)($data['provider_model'] ?? '')),
            'mail.driver'              => in_array($data['mail_driver'] ?? 'log', ['log', 'mail'], true) ? $data['mail_driver'] : 'log',
            'mail.from'                 => trim((string)($data['mail_from'] ?? '')),
            'maintenance.enabled'       => isset($data['maintenance_enabled']) ? '1' : '0',
        ];
        if (!empty($data['provider_api_key'])) {
            $map['provider.api_key'] = trim((string)$data['provider_api_key']);
        }
        foreach ($map as $key => $value) {
            Settings::set($key, $value);
        }
        Audit::log('admin.settings_saved', 'setting', null, ['keys' => array_keys($map)]);
        $this->flashOk('Settings saved. Secrets are stored in the settings table and never rendered back in full.');
        return $this->redirect('/admin/settings');
    }

    /**
     * Provider connectivity test. A disabled/unconfigured provider returns an
     * explicit disabled state; a configured one performs a lightweight HTTPS check.
     * The API key is never included in the response.
     */
    public function providerTest(Request $req)
    {
        $engine = (string)Settings::get('provider.image_engine', 'local');
        if ($engine !== 'external') {
            return $this->json(['data' => [
                'configured' => true,
                'engine'     => 'local',
                'message'    => 'Local procedural SVG engine is active and requires no external credentials.',
            ]]);
        }
        $endpoint = (string)Settings::get('provider.endpoint', '');
        $key = (string)Settings::get('provider.api_key', '');
        if ($endpoint === '' || $key === '') {
            return $this->json(['data' => [
                'configured' => false,
                'engine'     => 'external',
                'message'    => 'External engine not connected: endpoint or API key missing. Local generation remains active.',
            ]]);
        }
        if (!function_exists('curl_init')) {
            return $this->json(['error' => ['code' => 'unavailable', 'message' => 'PHP cURL extension is not available on this host.']], 503);
        }
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_NOBODY          => true,
            CURLOPT_TIMEOUT         => (int)Settings::get('provider.timeout', 20),
            CURLOPT_HTTPHEADER      => ['Authorization: Bearer ' . $key, 'Accept: application/json'],
        ]);
        curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        Audit::log('admin.provider_test', 'setting', null, ['http' => $code]);
        return $this->json(['data' => [
            'configured' => $code > 0,
            'engine'     => 'external',
            'http_status' => $code ?: null,
            'message'    => $code > 0 ? 'Provider reachable.' : 'Connection failed: ' . $error,
        ]], $code > 0 ? 200 : 502);
    }
}
