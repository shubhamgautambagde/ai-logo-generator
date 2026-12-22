<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Audit;
use App\Core\Request;
use App\Core\Validator;
use App\Models\PlanModel;

class PlansController extends Controller
{
    public function index(Request $req)
    {
        return $this->view('admin/plans', [
            'title' => 'Plans & entitlements',
            'nav'   => 'plans',
            'plans' => PlanModel::all(),
        ], 'admin');
    }

    public function save(Request $req, array $params)
    {
        $data = $req->input();
        $v = Validator::make($data, [
            'name'              => 'required|max:80',
            'price_monthly'     => 'required',
            'currency'          => 'required|max:3',
            'credits_per_month' => 'required|int',
            'sort_order'        => 'int',
        ]);
        if ($v->fails()) {
            \App\Core\Session::flash('errors', $v->errors());
            return $this->redirect('/admin/plans');
        }
        $price = is_numeric($data['price_monthly']) ? (float)$data['price_monthly'] : 0;
        $features = array_values(array_filter(array_map('trim', preg_split('/[,;\n]/', (string)($data['features'] ?? '')))));
        $payload = [
            'name'              => $data['name'],
            'price_monthly'    => number_format($price, 2, '.', ''),
            'currency'          => strtoupper(substr((string)$data['currency'], 0, 3)),
            'credits_per_month' => (int)$data['credits_per_month'],
            'features'          => json_encode($features, JSON_UNESCAPED_UNICODE),
            'export_svg'        => isset($data['export_svg']) ? 1 : 0,
            'export_png'        => isset($data['export_png']) ? 1 : 0,
            'export_zip'        => isset($data['export_zip']) ? 1 : 0,
            'sort_order'        => (int)($data['sort_order'] ?? 0),
            'is_active'        => isset($data['is_active']) ? 1 : 0,
            'updated_at'       => date('Y-m-d H:i:s'),
        ];
        $id = (int)$params['id'];
        if ($id > 0 && PlanModel::find($id)) {
            PlanModel::update($id, $payload);
        } else {
            $payload['slug'] = 'plan-' . substr(md5($data['name'] . time()), 0, 8);
            $payload['created_at'] = date('Y-m-d H:i:s');
            $id = PlanModel::create($payload);
        }
        Audit::log('admin.plan_saved', 'plan', $id);
        $this->flashOk('Plan saved. Prices and credits are enforced server-side.');
        return $this->redirect('/admin/plans');
    }
}
