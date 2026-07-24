<?php
/**
 * Dependency-free PDF invoice generator. Implements just enough of the PDF
 * spec (standard Helvetica font, text positioning, multi-page) to render a
 * clean tax invoice that any PDF reader can open. No external library.
 *
 * Usage:
 *   $pdf = InvoicePdf::forOrder($order, $items);
 *   header('Content-Type: application/pdf'); echo $pdf;
 */

declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;

final class InvoicePdf
{
    /** @var array<int,string> raw PDF content-stream commands for the current page */
    private array $ops = [];
    /** @var array<int,string> finished page content streams */
    private array $pages = [];
    private float $y = 800.0;
    private const PAGE_HEIGHT = 842.0; // A4 in points
    private const PAGE_WIDTH  = 595.0;
    private const MARGIN      = 40.0;

    private function text(float $x, float $y, string $s, int $size = 10, bool $bold = false): void
    {
        $font = $bold ? '/F2' : '/F1';
        $s = $this->escape($s);
        $this->ops[] = sprintf("BT %s %d Tf %.2f %.2f Td (%s) Tj ET", $font, $size, $x, $y, $s);
    }

    private function line(float $x1, float $y1, float $x2, float $y2): void
    {
        $this->ops[] = sprintf("%.2f %.2f m %.2f %.2f l S", $x1, $y1, $x2, $y2);
    }

    private function newLine(float $delta = 16): void
    {
        $this->y -= $delta;
        if ($this->y < self::MARGIN + 40) {
            $this->finishPage();
        }
    }

    private function finishPage(): void
    {
        $this->pages[] = implode("\n", $this->ops);
        $this->ops = [];
        $this->y = self::PAGE_HEIGHT - self::MARGIN;
    }

    private function escape(string $s): string
    {
        // PDF standard fonts are Latin-1; transliterate anything else and escape.
        $s = (string) @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s);
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $s);
    }

    /** Assemble the final PDF document as a binary string. */
    private function render(): string
    {
        if ($this->ops !== []) {
            $this->finishPage();
        }

        $objects = [];
        // 1 Catalog, 2 Pages, 3 F1, 4 F2, then per page: page obj + content obj.
        $pageCount = count($this->pages);
        $kids = [];
        $objId = 5;
        $pageObjs = [];
        $contentObjs = [];
        for ($i = 0; $i < $pageCount; $i++) {
            $pageObjs[$i] = $objId++;
            $contentObjs[$i] = $objId++;
            $kids[] = $pageObjs[$i] . ' 0 R';
        }

        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[2] = "<< /Type /Pages /Kids [" . implode(' ', $kids) . "] /Count {$pageCount} >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>";

        for ($i = 0; $i < $pageCount; $i++) {
            $content = $this->pages[$i];
            $len = strlen($content);
            $objects[$contentObjs[$i]] = "<< /Length {$len} >>\nstream\n{$content}\nendstream";
            $objects[$pageObjs[$i]] =
                "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 " . self::PAGE_WIDTH . " " . self::PAGE_HEIGHT . "] " .
                "/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$contentObjs[$i]} 0 R >>";
        }

        // Serialise with an xref table.
        ksort($objects);
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }
        $xrefPos = strlen($pdf);
        $maxId = max(array_keys($objects));
        $pdf .= "xref\n0 " . ($maxId + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($id = 1; $id <= $maxId; $id++) {
            if (isset($offsets[$id])) {
                $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
            } else {
                $pdf .= "0000000000 65535 f \n";
            }
        }
        $pdf .= "trailer\n<< /Size " . ($maxId + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";
        return $pdf;
    }

    /** Build an invoice PDF for an order + its items. */
    public static function forOrder(array $order, array $items): string
    {
        $pdf = new self();
        $site = (string) Setting::get('site_name', 'S.M.');
        $address = (string) Setting::get('address', '');
        $gst = (string) Setting::get('gst_number', '');
        $symbol = (string) Setting::get('currency_symbol', 'Rs.');
        // Rupee glyph is not in the base font; use "Rs." in the PDF.
        $money = static fn($v) => 'Rs.' . number_format((float) $v, 2);

        $x = self::MARGIN;
        $pdf->y = self::PAGE_HEIGHT - self::MARGIN;

        $pdf->text($x, $pdf->y, $site, 20, true);
        $pdf->text(400, $pdf->y, 'TAX INVOICE', 16, true);
        $pdf->newLine(22);
        if ($address !== '') {
            $pdf->text($x, $pdf->y, $address, 9);
            $pdf->newLine(12);
        }
        if ($gst !== '') {
            $pdf->text($x, $pdf->y, 'GSTIN: ' . $gst, 9);
            $pdf->newLine(12);
        }
        $pdf->newLine(6);
        $pdf->line($x, $pdf->y, self::PAGE_WIDTH - self::MARGIN, $pdf->y);
        $pdf->newLine(18);

        // Order + customer meta.
        $pdf->text($x, $pdf->y, 'Invoice No: ' . ($order['order_number'] ?? ''), 10, true);
        $pdf->text(340, $pdf->y, 'Date: ' . date('d M Y', strtotime($order['created_at'] ?? 'now')), 10);
        $pdf->newLine(14);
        $pdf->text($x, $pdf->y, 'Bill To: ' . ($order['customer_name'] ?? ''), 10);
        $pdf->newLine(12);
        $pdf->text($x, $pdf->y, 'Phone: ' . ($order['customer_phone'] ?? ''), 9);
        $pdf->newLine(12);
        foreach (explode("\n", (string) ($order['shipping_address'] ?? '')) as $line) {
            if (trim($line) !== '') {
                $pdf->text($x, $pdf->y, $line, 9);
                $pdf->newLine(11);
            }
        }
        $pdf->newLine(8);

        // Table header.
        $pdf->line($x, $pdf->y, self::PAGE_WIDTH - self::MARGIN, $pdf->y);
        $pdf->newLine(14);
        $pdf->text($x, $pdf->y, 'Item', 10, true);
        $pdf->text(330, $pdf->y, 'Qty', 10, true);
        $pdf->text(380, $pdf->y, 'Rate', 10, true);
        $pdf->text(480, $pdf->y, 'Amount', 10, true);
        $pdf->newLine(6);
        $pdf->line($x, $pdf->y, self::PAGE_WIDTH - self::MARGIN, $pdf->y);
        $pdf->newLine(16);

        foreach ($items as $it) {
            $name = (string) $it['product_name'];
            if (!empty($it['variant_label'])) {
                $name .= ' (' . $it['variant_label'] . ')';
            }
            $pdf->text($x, $pdf->y, mb_substr($name, 0, 45), 9);
            $pdf->text(330, $pdf->y, (string) $it['qty'], 9);
            $pdf->text(380, $pdf->y, $money($it['unit_price']), 9);
            $pdf->text(480, $pdf->y, $money($it['line_total']), 9);
            $pdf->newLine(14);

            // Show customization details so the buyer sees what was ordered.
            if (!empty($it['customization'])) {
                $custom = is_array($it['customization']) ? $it['customization'] : json_decode((string) $it['customization'], true);
                if (is_array($custom)) {
                    foreach ($custom as $k => $v) {
                        if (is_scalar($v) && $v !== '') {
                            $pdf->text($x + 10, $pdf->y, '- ' . $k . ': ' . $v, 8);
                            $pdf->newLine(11);
                        }
                    }
                }
            }
        }

        $pdf->newLine(4);
        $pdf->line($x, $pdf->y, self::PAGE_WIDTH - self::MARGIN, $pdf->y);
        $pdf->newLine(16);

        // Totals.
        $rows = [
            ['Subtotal', $order['subtotal'] ?? 0],
            ['Discount', -1 * (float) ($order['discount'] ?? 0)],
            ['Tax (GST)', $order['tax_total'] ?? 0],
            ['Shipping', $order['shipping_charge'] ?? 0],
        ];
        foreach ($rows as [$label, $val]) {
            $pdf->text(380, $pdf->y, $label, 10);
            $pdf->text(480, $pdf->y, $money($val), 10);
            $pdf->newLine(13);
        }
        $pdf->newLine(2);
        $pdf->text(380, $pdf->y, 'GRAND TOTAL', 11, true);
        $pdf->text(480, $pdf->y, $money($order['grand_total'] ?? 0), 11, true);
        $pdf->newLine(24);
        $pdf->text($x, $pdf->y, 'Payment: ' . strtoupper((string) ($order['payment_method'] ?? 'cod')) . ' / ' . ($order['payment_status'] ?? 'pending'), 9);
        $pdf->newLine(20);
        $pdf->text($x, $pdf->y, 'Thank you for shopping with ' . $site . '!', 10, true);

        return $pdf->render();
    }
}
