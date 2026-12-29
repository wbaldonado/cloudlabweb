<?php

namespace App\Http\Controllers;

use App\Models\CRM\CampaignRecipient;
use App\Models\CRM\EmailMessage;
use App\Support\CampaignMailer;
use App\Support\CrmEmailTracker;
use App\Support\EmailDeliverability;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CrmTrackingController extends Controller
{
    public function open(string $token): Response
    {
        $message = EmailMessage::query()->where('token', $token)->where('direction', 'outbound')->first();
        if ($message) {
            CrmEmailTracker::recordOpen($message, request()->userAgent());
        } else {
            $recipient = CampaignRecipient::query()->where('token', $token)->first();
            if ($recipient && $recipient->status === 'sent') {
                CampaignMailer::recordOpen(
                    $recipient,
                    request()->ip(),
                    request()->userAgent()
                );
            }
        }

        // 1x1 transparent GIF
        $gif = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');

        return response($gif, 200, [
            'Content-Type' => 'image/gif',
            'Content-Length' => (string) strlen($gif),
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public function click(Request $request, string $token)
    {
        $message = EmailMessage::query()->where('token', $token)->where('direction', 'outbound')->first();
        if ($message) {
            $url = CrmEmailTracker::allowedClickUrl(
                CampaignMailer::decodeUrl((string) $request->query('u', '')),
                $message
            );
            if (! $url) {
                abort(403, 'Enlace de seguimiento no autorizado.');
            }

            CrmEmailTracker::recordClick($message, $url, $request->userAgent());

            return redirect()->away($url);
        }

        $recipient = CampaignRecipient::query()->with('campaign')->where('token', $token)->firstOrFail();
        $url = CampaignMailer::allowedClickUrl(
            CampaignMailer::decodeUrl((string) $request->query('u', '')),
            $recipient->campaign
        );
        if (! $url) {
            abort(403, 'Enlace de seguimiento no autorizado.');
        }

        if ($recipient->status === 'sent' || $recipient->status === 'unsubscribed') {
            CampaignMailer::recordClick(
                $recipient,
                $url,
                $request->ip(),
                $request->userAgent()
            );
        }

        return redirect()->away($url);
    }

    public function unsubscribe(string $token)
    {
        $recipient = CampaignRecipient::query()->where('token', $token)->firstOrFail();
        CampaignMailer::unsubscribe($recipient, request()->ip(), request()->userAgent());

        return response()->view('emails.unsubscribed', [
            'email' => $recipient->email,
        ]);
    }

    public function unsubscribeOneClick(string $token)
    {
        $recipient = CampaignRecipient::query()->where('token', $token)->firstOrFail();
        CampaignMailer::unsubscribe($recipient, request()->ip(), request()->userAgent());
        EmailDeliverability::suppress((string) $recipient->email, 'unsubscribe', null, 'one_click');

        return response('OK', 200);
    }
}
