<?php

namespace App\Support;

use App\Models\ServiceJob;

/**
 * Lightweight zero-dependency A4 PDF generator for AdwumaCheck Ghana job receipts.
 */
class SimplePdfReceipt
{
    public static function render(ServiceJob $job): string
    {
        $job->loadMissing(['customer', 'artisan.artisanProfile', 'escrowTransactions', 'changeOrders']);

        $lines = [
            'ADWUMACHECK GHANA - OFFICIAL ESCROW JOB RECEIPT',
            '======================================================================',
            'Job Reference: '.$job->job_reference,
            'Status: '.$job->statusLabel(),
            'Issued: '.now()->format('d M Y, H:i').' GMT',
            '----------------------------------------------------------------------',
            'SERVICE & LOCATION DETAILS',
            'Trade Category: '.$job->trade,
            'Service Area: '.$job->area,
            'GhanaPostGPS: '.$job->ghanapost_gps,
            'Customer: '.$job->customer->name.' ('.$job->customer->phone.')',
            'Verified Artisan: '.$job->artisan->name.' ('.$job->artisan->phone.')',
            'Ghana Card ID: '.($job->artisan->artisanProfile?->ghana_card_number ?? 'Verified'),
            '----------------------------------------------------------------------',
            'ESCROW FINANCIAL SUMMARY (GHS)',
            'Base Workmanship Quote: GHS '.number_format((float) $job->quoted_amount_ghs, 2),
            'Platform Fee: GHS '.number_format((float) $job->platform_fee_ghs, 2),
            'Promo Code: '.($job->promo_code ?: 'None').' (Fee Waiver: GHS '.number_format((float) $job->fee_discount_ghs, 2).')',
            'Approved Spare-Parts Change Orders: GHS '.number_format((float) $job->approvedChangeOrdersTotalGhs(), 2),
            'Total Customer Escrow Locked: GHS '.number_format((float) $job->totalLockedEscrowGhs(), 2),
            'Net Artisan Payout: GHS '.number_format((float) $job->netWorkmanshipGhs(), 2),
            '----------------------------------------------------------------------',
            'WORKMANSHIP WARRANTY',
            $job->warranty_expires_at
                ? '7-Day Workmanship Warranty Valid Until: '.$job->warranty_expires_at->format('d M Y, H:i')
                : 'Warranty activates automatically for 7 days upon completion release.',
            '----------------------------------------------------------------------',
            'ESCROW TRANSACTION LEDGER',
        ];

        foreach ($job->escrowTransactions as $tx) {
            $lines[] = sprintf(
                '[%s] GHS %s | Ref: %s',
                strtoupper($tx->type),
                number_format((float) $tx->amount_ghs, 2),
                $tx->gateway_reference ?: 'N/A'
            );
        }

        $lines[] = '======================================================================';
        $lines[] = 'AdwumaCheck Ghana | Verified Local Artisans & Milestone Escrow';

        return self::buildMinimalPdf($lines);
    }

    /**
     * @param  list<string>  $lines
     */
    protected static function buildMinimalPdf(array $lines): string
    {
        $contentStream = "BT\n/F1 11 Tf\n48 790 Td\n16 TL\n";

        foreach ($lines as $index => $line) {
            $safe = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], preg_replace('/[^\x20-\x7E]/', ' ', $line) ?? '');
            $contentStream .= ($index === 0 ? '' : 'T* ')."({$safe}) Tj\n";
        }
        $contentStream .= "ET\n";

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            4 => '<< /Length '.strlen($contentStream)." >>\nstream\n{$contentStream}endstream",
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= 'xref'."\n".'0 '.(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }
}
