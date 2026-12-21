<?php

namespace App\Services\Invoice;

use App\Models\Booking;
use Carbon\Carbon;

class InvoiceService
{
    protected string $companyName = 'Sakhi Sevak Technologies Private Limited';

    protected string $companyGstin = '24AAACS1234F1Z5'; // Gujarat GSTIN

    protected string $companyAddress = 'A-402, Titanium City Centre, Prahlad Nagar, Ahmedabad, Gujarat - 380015';

    protected string $companyPan = 'AAACS1234F';

    /**
     * Generate or retrieve official GST Tax Invoice details for a completed booking.
     */
    public function generateInvoice(Booking $booking): Booking
    {
        if (! $booking->invoice_number) {
            $year = now()->format('Y');
            $rand = strtoupper(substr(uniqid(), -6));
            $invoiceNumber = "INV-{$year}-{$rand}";

            $grossTotal = (float) $booking->total_amount;
            $taxRate = 18.00; // 18% standard GST

            // Prices in service marketplace are inclusive of GST
            $taxableValue = round($grossTotal / (1 + ($taxRate / 100)), 2);
            $totalGst = round($grossTotal - $taxableValue, 2);

            $isGujarat = str_contains(strtolower($booking->state ?? 'gujarat'), 'gujarat');

            if ($isGujarat) {
                $cgst = round($totalGst / 2, 2);
                $sgst = round($totalGst / 2, 2);
                $igst = 0.00;
            } else {
                $cgst = 0.00;
                $sgst = 0.00;
                $igst = $totalGst;
            }

            // Section 194-O TDS (1% on gross gig-worker payout)
            $tdsRate = 1.00;
            $tdsAmount = round($grossTotal * ($tdsRate / 100), 2);

            $sacCode = '9987'; // Maintenance, repair and installation services

            $booking->update([
                'invoice_number' => $invoiceNumber,
                'invoice_date' => $booking->completed_at ?? now(),
                'tax_rate' => $taxRate,
                'tax_amount' => $totalGst,
                'cgst_amount' => $cgst,
                'sgst_amount' => $sgst,
                'igst_amount' => $igst,
                'sac_code' => $sacCode,
                'tds_rate' => $tdsRate,
                'tds_amount' => $tdsAmount,
            ]);
        }

        return $booking;
    }

    /**
     * Formatted invoice data array for JSON API & Frontend.
     */
    public function getInvoiceData(Booking $booking): array
    {
        $booking = $this->generateInvoice($booking);

        $gross = (float) $booking->total_amount;
        $taxable = round($gross / (1 + ((float) $booking->tax_rate / 100)), 2);

        return [
            'invoice_number' => $booking->invoice_number,
            'invoice_date' => $booking->invoice_date ? Carbon::parse($booking->invoice_date)->format('d M Y') : now()->format('d M Y'),
            'booking_number' => $booking->booking_number,
            'sac_code' => $booking->sac_code ?? '9987',
            'company' => [
                'name' => $this->companyName,
                'gstin' => $this->companyGstin,
                'pan' => $this->companyPan,
                'address' => $this->companyAddress,
            ],
            'customer' => [
                'name' => $booking->customer?->name,
                'phone' => $booking->customer?->maskedPhone(),
                'address' => $booking->address,
                'city' => $booking->city,
                'state' => $booking->state,
                'pincode' => $booking->pincode,
            ],
            'items' => $booking->items->isNotEmpty() ? $booking->items->map(fn ($item) => [
                'name' => $item->service_name,
                'quantity' => $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'total' => (float) $item->total_price,
            ]) : [
                [
                    'name' => $booking->service?->name ?? 'Doorstep Service',
                    'quantity' => 1,
                    'unit_price' => (float) $booking->service_amount,
                    'total' => (float) $booking->service_amount,
                ],
            ],
            'tax_breakdown' => [
                'taxable_value' => $taxable,
                'cgst_rate' => '9%',
                'cgst_amount' => (float) $booking->cgst_amount,
                'sgst_rate' => '9%',
                'sgst_amount' => (float) $booking->sgst_amount,
                'igst_rate' => (float) $booking->igst_amount > 0 ? '18%' : '0%',
                'igst_amount' => (float) $booking->igst_amount,
                'total_tax' => (float) $booking->tax_amount,
                'grand_total' => $gross,
            ],
            'tds_section_194_o' => [
                'applicable' => true,
                'tds_rate' => '1%',
                'tds_withheld' => (float) $booking->tds_amount,
                'provider_pan' => $booking->provider?->pan_number ?? 'PAN_NOT_PROVIDED',
                'description' => '1% TDS deducted under Section 194-O on e-commerce gig operator payout',
            ],
        ];
    }
}
