<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Db;
use App\Core\Request;
use App\Core\Validator;
use App\Models\ContactModel;
use App\Models\PaletteModel;
use App\Models\PlanModel;
use App\Services\MailService;

class PublicController extends Controller
{
    public function home(Request $req)
    {
        $plans = PlanModel::active();
        $palettes = PaletteModel::system();
        return $this->view('public/home', [
            'title'    => 'AI Logo Generator — original SVG brand concepts in minutes',
            'nav'      => 'home',
            'plans'    => $plans,
            'palettes' => $palettes,
        ], 'public');
    }

    public function features(Request $req)
    {
        return $this->view('public/features', ['title' => 'Features', 'nav' => 'features'], 'public');
    }

    public function pricing(Request $req)
    {
        return $this->view('public/pricing', [
            'title' => 'Pricing',
            'nav'   => 'pricing',
            'plans' => PlanModel::active(),
        ], 'public');
    }

    public function faq(Request $req)
    {
        return $this->view('public/faq', ['title' => 'Frequently asked questions', 'nav' => 'faq'], 'public');
    }

    public function contact(Request $req)
    {
        return $this->view('public/contact', ['title' => 'Contact us', 'nav' => 'contact'], 'public');
    }

    public function contactSubmit(Request $req)
    {
        $data = $req->input();
        $v = Validator::make($data, [
            'name'    => 'required|max:120|alpha',
            'email'   => 'required|email|max:190',
            'subject' => 'required|max:160',
            'body'    => 'required|min:10|max:4000',
        ]);
        if ($v->fails()) {
            \App\Core\Session::keepOld($data);
            \App\Core\Session::flash('errors', $v->errors());
            return $this->redirect('/contact');
        }
        ContactModel::create([
            'name'    => $data['name'],
            'email'   => strtolower(trim($data['email'])),
            'subject' => $data['subject'],
            'body'    => $data['body'],
            'status'  => 'new',
            'ip'      => \App\Core\Security::clientIp(),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        MailService::send(
            \App\Core\Settings::get('site.support_email', 'support@example.test'),
            'Contact: ' . $data['subject'],
            "Name: {$data['name']}\nEmail: {$data['email']}\n\n{$data['body']}"
        );
        Audit::log('contact.submit', 'contact_message', null, ['email' => $data['email']]);
        $this->flashOk('Thanks — your message has been received. We reply within two business days (mail delivery is logged locally until an SMTP provider is configured).');
        return $this->redirect('/contact');
    }

    public function privacy(Request $req)
    {
        return $this->view('public/privacy', ['title' => 'Privacy policy (draft for owner review)', 'nav' => 'privacy'], 'public');
    }

    public function terms(Request $req)
    {
        return $this->view('public/terms', ['title' => 'Terms of service (draft for owner review)', 'nav' => 'terms'], 'public');
    }
}
