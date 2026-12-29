<?php

namespace App\Http\Controllers;

use App\Models\CRM\CampaignRecipient;
use App\Models\CRM\Contact;
use App\Support\CampaignMailer;
use App\Support\EmailDeliverability;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class UnsubscribeController extends Controller
{
    public function show(Request $request, Contact $contact)
    {
        if ($this->isOneClick($request)) {
            return $this->confirm($request, $contact);
        }

        return response()->view('emails.unsubscribe_confirm', [
            'email' => $contact->email,
            'action' => URL::signedRoute('campaigns.unsubscribe.confirm', ['contact' => $contact->id]),
        ]);
    }

    public function confirm(Request $request, Contact $contact)
    {
        $email = (string) $contact->email;
        if ($email !== '') {
            EmailDeliverability::suppress($email, 'unsubscribe', null, 'signed_unsubscribe');
            $recipient = CampaignRecipient::query()
                ->where('contact_id', $contact->id)
                ->orderByDesc('id')
                ->first();
            if ($recipient && $recipient->status !== 'unsubscribed') {
                CampaignMailer::unsubscribe($recipient, $request->ip(), $request->userAgent());
            }
        }

        if ($this->isOneClick($request)) {
            return response('OK', 200);
        }

        return response()->view('emails.unsubscribed', [
            'email' => $email,
        ]);
    }

    protected function isOneClick(Request $request): bool
    {
        return $request->isMethod('post')
            && str_contains(strtolower((string) $request->getContent().' '.$request->input('List-Unsubscribe')), 'one-click');
    }
}
