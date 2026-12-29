<?php

namespace App\Http\Controllers\Admin\CRM;

use App\Http\Controllers\Controller;
use App\Mail\CrmOutboundEmail;
use App\Models\CRM\Deal;
use App\Models\CRM\Quote;
use App\Services\QuoteCalculator;
use App\Services\TimelineLogger;
use App\Support\CrmEmail;
use App\Support\EmailDeliverability;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class QuoteController extends Controller
{
    public function index(Deal $deal)
    {
        $this->authorize('view', $deal);
        $quotes = $deal->quotes()->with('items')->latest()->get();

        return response()->json([
            'success' => true,
            'quotes' => $quotes->map(fn (Quote $quote) => $this->present($quote)),
        ]);
    }

    public function store(Request $request, Deal $deal, QuoteCalculator $calculator)
    {
        $this->authorize('create', Quote::class);
        $this->normalizeItems($request, $deal);

        $validated = $request->validate([
            'currency' => 'required|in:USD,COP',
            'discount_total' => 'nullable|numeric|min:0',
            'tax_rate' => 'nullable|numeric|min:0|max:1',
            'valid_until' => 'nullable|date',
            'exchange_rate_snapshot' => 'nullable|numeric|min:0',
            'external_invoice_ref' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string|max:255',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
        ], [
            'items.*.description.required' => 'Escribe la descripción del ítem.',
        ]);

        $taxRate = array_key_exists('tax_rate', $validated)
            ? (float) $validated['tax_rate']
            : ($validated['currency'] === 'COP' ? 0.19 : 0);
        $calc = $calculator->calculate(
            $validated['items'],
            (float) ($validated['discount_total'] ?? 0),
            $taxRate
        );

        $quote = Quote::query()->create([
            'opportunity_id' => $deal->id,
            'quote_number' => Quote::nextNumber(),
            'currency' => $validated['currency'],
            'exchange_rate_snapshot' => $validated['exchange_rate_snapshot'] ?? \App\Support\ExchangeRate::snapshot($validated['currency']),
            'external_invoice_ref' => $validated['external_invoice_ref'] ?? null,
            'subtotal' => $calc['subtotal'],
            'discount_total' => $calc['discount_total'],
            'tax_total' => $calc['tax_total'],
            'grand_total' => $calc['grand_total'],
            'valid_until' => $validated['valid_until'] ?? now()->addDays(15)->toDateString(),
            'status' => 'draft',
        ]);

        foreach ($calc['items'] as $item) {
            $quote->items()->create($item);
        }

        $this->storePdf($quote->fresh(['items', 'opportunity.company', 'opportunity.contact']));

        return response()->json([
            'success' => true,
            'message' => 'Cotización '.$quote->quote_number.' creada.',
            'quote' => $this->present($quote->fresh('items')),
        ]);
    }

    public function pdf(Quote $quote)
    {
        $this->authorize('view', $quote);
        $path = $this->storePdf($quote->load(['items', 'opportunity.company', 'opportunity.contact']));

        return Storage::disk('local')->download($path, $quote->quote_number.'.pdf');
    }

    public function send(Request $request, Quote $quote)
    {
        $this->authorize('send', $quote);
        $quote->load(['items', 'opportunity.contact', 'opportunity.company']);
        $contact = $quote->opportunity?->contact;
        if (! $contact || ! $contact->email) {
            return response()->json(['success' => false, 'message' => 'La oportunidad no tiene un contacto con email.'], 422);
        }
        if (! EmailDeliverability::canSend($contact->email, $contact)) {
            return response()->json(['success' => false, 'message' => 'Este correo está dado de baja o suprimido.'], 422);
        }

        $smtpHost = (string) config('mail.mailers.smtp.host');
        $smtpPass = (string) config('mail.mailers.smtp.password');
        if ($smtpHost === '' || $smtpHost === 'mailpit' || $smtpPass === '' || $smtpPass === 'null') {
            return response()->json(['success' => false, 'message' => 'SMTP no configurado.'], 422);
        }

        $path = $this->storePdf($quote);
        $absolute = Storage::disk('local')->path($path);
        $subject = 'Cotización '.$quote->quote_number.' — CloudLab Latam';
        $body = '<p>Hola '.e($contact->first_name).',</p><p>Adjuntamos la cotización <strong>'.e($quote->quote_number).'</strong> por '.$quote->currency.' '.number_format((float) $quote->grand_total, 2).'.</p>';

        Mail::mailer('smtp')->to($contact->email)->send(
            (new CrmOutboundEmail($contact, $subject, $body, CrmEmail::messageId()))
                ->attach($absolute, ['as' => $quote->quote_number.'.pdf', 'mime' => 'application/pdf'])
        );

        $quote->update(['status' => 'sent']);
        app(TimelineLogger::class)->log(
            $quote->opportunity,
            'email_sent',
            'Cotización enviada: '.$quote->quote_number,
            ['quote_id' => $quote->id, 'quote_number' => $quote->quote_number],
            auth()->id()
        );

        return response()->json([
            'success' => true,
            'message' => 'Cotización enviada a '.$contact->email,
            'quote' => $this->present($quote->fresh('items')),
        ]);
    }

    protected function normalizeItems(Request $request, Deal $deal): void
    {
        $items = $request->input('items');
        if (! is_array($items) || $items === []) {
            $items = [[
                'description' => $request->input('item_description', $request->input('description')),
                'quantity' => $request->input('quantity', 1),
                'unit_price' => $request->input('unit_price', $deal->amount),
            ]];
        }

        foreach ($items as $index => $item) {
            $description = trim((string) ($item['description'] ?? $item['item_description'] ?? ''));
            if ($description === '') {
                $description = trim((string) ($deal->title ?: 'Servicio CloudLab Latam'));
            }
            $items[$index]['description'] = $description;
            $items[$index]['quantity'] = $item['quantity'] ?? 1;
            $items[$index]['unit_price'] = $item['unit_price'] ?? $deal->amount;
        }

        $request->merge(['items' => $items]);
    }

    protected function storePdf(Quote $quote): string
    {
        $logo = public_path('images/logo-brand.png');
        $pdf = Pdf::loadView('admin.crm.quotes.pdf', [
            'quote' => $quote,
            'logoPath' => is_file($logo) ? $logo : null,
        ])->setPaper('letter');

        $path = 'crm-quotes/'.$quote->quote_number.'.pdf';
        Storage::disk('local')->put($path, $pdf->output());

        return $path;
    }

    protected function present(Quote $quote): array
    {
        return [
            'id' => $quote->id,
            'quote_number' => $quote->quote_number,
            'currency' => $quote->currency,
            'subtotal' => (float) $quote->subtotal,
            'discount_total' => (float) $quote->discount_total,
            'tax_total' => (float) $quote->tax_total,
            'grand_total' => (float) $quote->grand_total,
            'valid_until' => $quote->valid_until?->format('Y-m-d'),
            'status' => $quote->status,
            'pdf_url' => route('admin.crm.quotes.pdf', $quote),
            'send_url' => route('admin.crm.quotes.send', $quote),
            'items' => $quote->items->map(fn ($item) => [
                'description' => $item->description,
                'quantity' => (float) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'line_total' => (float) $item->line_total,
            ])->values(),
        ];
    }
}
