<?php
/**
 * Receipt Printer Helper Class
 * Supports thermal receipt printers (ESC/POS compatible)
 * Works with USB receipt printers on Windows/Linux
 */

class ReceiptPrinter
{
    private $printerPort;
    private $paperWidth; // in characters (typically 32 for 80mm, 48 for 112mm)

    public function __construct($paperWidth = 40)
    {
        $this->paperWidth = $paperWidth;
        $this->printerPort = null;
    }

    /**
     * Generate ESC/POS commands for receipt
     */
    public function generateReceipt($saleData)
    {
        $receipt = "";

        // Initialize printer
        $receipt .= $this->initPrinter();

        // Header
        $receipt .= $this->centerText("SALES RECEIPT");
        $receipt .= $this->centerText("================================");
        $receipt .= "\n";

        // Store/Company info (customize as needed)
        $receipt .= $this->centerText("Store Name");
        $receipt .= $this->centerText("Address Line 1");
        $receipt .= $this->centerText("Phone: +256 XXX XXXXXX");
        $receipt .= $this->centerText("================================");
        $receipt .= "\n";

        // Receipt number and date
        $receipt .= "Receipt #: " . str_pad($saleData['sale_id'], 6, '0', STR_PAD_LEFT) . "\n";
        $receipt .= "Date: " . date('Y-m-d H:i:s', strtotime($saleData['sale_date'])) . "\n";
        $receipt .= "Cashier: " . htmlspecialchars($saleData['cashier_name']) . "\n";
        $receipt .= "--------------------------------\n";
        $receipt .= "\n";

        // Items header
        $receipt .= $this->formatLine("ITEM", "QTY", "PRICE", "TOTAL");
        $receipt .= "--------------------------------\n";

        // Items
        $subtotal = 0;
        foreach ($saleData['items'] as $item) {
            // Accept both 'qty' and 'quantity' coming from different parts of the app
            $qty = 0;
            if (isset($item['qty'])) {
                $qty = (int)$item['qty'];
            } elseif (isset($item['quantity'])) {
                $qty = (int)$item['quantity'];
            }

            $price = isset($item['selling_price']) ? (float)$item['selling_price'] : 0.0;
            $itemTotal = $qty * $price;
            $subtotal += $itemTotal;

            // Product name (wrapped if too long)
            $productName = isset($item['product_name']) ? $item['product_name'] : (isset($item['name']) ? $item['name'] : 'Item');
            $receipt .= wordwrap($productName, $this->paperWidth - 1, "\n") . "\n";

            // Qty, Price, Total
            $receipt .= $this->formatLine(
                "",
                (string)$qty,
                number_format($price, 2),
                number_format($itemTotal, 2)
            );
        }

        $receipt .= "--------------------------------\n";
        $receipt .= "\n";

        // Totals
        $tax = $saleData['tax_amount'];
        $total = $saleData['total_amount'];

        $receipt .= $this->formatLine("Subtotal:", "", "", number_format($subtotal, 2));
        $receipt .= $this->formatLine("Tax (18%):", "", "", number_format($tax, 2));
        $receipt .= "================================\n";
        $receipt .= $this->formatLine("TOTAL:", "", "", number_format($total, 2));
        $receipt .= "================================\n";
        $receipt .= "\n";

        // Payment method
        $paymentLabel = $this->getPaymentLabel($saleData['payment_method']);
        $receipt .= $this->centerText("Payment: " . $paymentLabel);
        $receipt .= $this->centerText("Amount Paid: " . number_format($total, 2));
        $receipt .= "\n";

        // Footer
        $receipt .= $this->centerText("================================");
        $receipt .= $this->centerText("Thank you for your purchase!");
        $receipt .= $this->centerText("Please visit again");
        $receipt .= $this->centerText("================================");
        $receipt .= "\n\n";

        // Cut paper command
        $receipt .= $this->cutPaper();

        return $receipt;
    }

    /**
     * Print to USB receipt printer (Windows/Linux compatible)
     */
    public function printDirect($receiptContent)
    {
        $isWindows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';

        if ($isWindows) {
            return $this->printWindows($receiptContent);
        } else {
            return $this->printLinux($receiptContent);
        }
    }

    /**
     * Print on Windows using LPT or USB printer
     */
    private function printWindows($receiptContent)
    {
        // Try common printer port names
        $printerPorts = ['PRN', 'LPT1', 'LPT2', 'COM1'];
        
        foreach ($printerPorts as $port) {
            $handle = @fopen("//./globalroot/device/printer/{$port}", 'wb');
            if ($handle) {
                fwrite($handle, $receiptContent);
                fclose($handle);
                return ['success' => true, 'message' => "Receipt printed to {$port}"];
            }
        }

        // Fallback: write to temp file and use print command
        $tempFile = tempnam(sys_get_temp_dir(), 'receipt_');
        file_put_contents($tempFile, $receiptContent);
        
        $printerName = $this->getDefaultWindowsPrinter();
        if ($printerName) {
            exec("print /D:\\\\.\\{$printerName} {$tempFile}");
            unlink($tempFile);
            return ['success' => true, 'message' => "Receipt sent to {$printerName}"];
        }

        unlink($tempFile);
        return ['success' => false, 'message' => 'No printer found'];
    }

    /**
     * Print on Linux using lp or lpr command
     */
    private function printLinux($receiptContent)
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'receipt_');
        file_put_contents($tempFile, $receiptContent);

        // Try lp first (CUPS)
        $output = shell_exec("lp {$tempFile} 2>&1");
        if (strpos($output, 'request id') !== false) {
            unlink($tempFile);
            return ['success' => true, 'message' => 'Receipt printed successfully'];
        }

        // Try lpr (older systems)
        $output = shell_exec("lpr {$tempFile} 2>&1");
        unlink($tempFile);

        if (shell_exec("lpstat -p") !== null) {
            return ['success' => true, 'message' => 'Receipt sent to printer'];
        }

        return ['success' => false, 'message' => 'No printer available'];
    }

    /**
     * Get default Windows printer name
     */
    private function getDefaultWindowsPrinter()
    {
        $output = shell_exec("wmic printerconfig list brief");
        preg_match('/^(\S+)/m', $output, $matches);
        return $matches[1] ?? null;
    }

    /**
     * Helper: Format a line with left-aligned and right-aligned text
     */
    private function formatLine($left, $qty, $price, $total)
    {
        $line = $left;
        if ($qty) {
            $line = str_pad($line, $this->paperWidth - strlen($qty) - strlen($price) - strlen($total) - 3);
            $line .= str_pad($qty, 3) . " ";
            $line .= str_pad($price, strlen($price)) . " ";
            $line .= str_pad($total, strlen($total), " ", STR_PAD_LEFT);
        } else {
            $line = str_pad($line, $this->paperWidth - strlen($total) - 1);
            $line .= str_pad($total, strlen($total), " ", STR_PAD_LEFT);
        }
        return $line . "\n";
    }

    /**
     * Center text based on paper width
     */
    private function centerText($text)
    {
        $padding = floor(($this->paperWidth - strlen($text)) / 2);
        return str_repeat(" ", max(0, $padding)) . $text . "\n";
    }

    /**
     * Get payment method label
     */
    private function getPaymentLabel($method)
    {
        $labels = [
            'CASH' => 'Cash Payment',
            'CARD' => 'Card Payment',
            'MOBILE_MONEY' => 'Mobile Money'
        ];
        return $labels[$method] ?? $method;
    }

    /**
     * ESC/POS: Initialize printer
     */
    private function initPrinter()
    {
        return "\x1B\x40"; // ESC @
    }

    /**
     * ESC/POS: Cut paper
     */
    private function cutPaper()
    {
        return "\x1D\x56\x41\x00"; // GS V A
    }
}

?>
