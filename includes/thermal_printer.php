<?php
require_once 'config.php';

class ThermalPrinter {
    public function printReceipt($order, $items) {
        // This is a simulated thermal printer implementation
        // In production, you would use actual printer commands for your thermal printer
        
        $receipt = $this->generateReceiptText($order, $items);
        
        // For now, we'll save to a text file and simulate printing
        $filename = 'receipts/receipt_' . $order['id'] . '_' . time() . '.txt';
        
        if (!file_exists('receipts')) {
            mkdir('receipts', 0777, true);
        }
        
        file_put_contents($filename, $receipt);
        
        // In real implementation, you would send commands to thermal printer
        // Example: $this->sendToPrinter($receipt);
        
        return true;
    }
    
    private function generateReceiptText($order, $items) {
        $width = PRINTER_WIDTH;
        $receipt = str_repeat('=', $width) . "\n";
        $receipt .= str_pad(PRINTER_COMPANY, $width, ' ', STR_PAD_BOTH) . "\n";
        $receipt .= str_pad(PRINTER_ADDRESS, $width, ' ', STR_PAD_BOTH) . "\n";
        $receipt .= str_pad(PRINTER_PHONE, $width, ' ', STR_PAD_BOTH) . "\n";
        $receipt .= str_repeat('=', $width) . "\n\n";
        
        $receipt .= "Receipt #: " . $order['id'] . "\n";
        $receipt .= "Date: " . date('M j, Y H:i', strtotime($order['created_at'])) . "\n";
        $receipt .= "Cashier: " . $order['cashier_name'] . "\n";
        
        if ($order['customer_name']) {
            $receipt .= "Customer: " . $order['customer_name'] . "\n";
        }
        
        $receipt .= str_repeat('-', $width) . "\n";
        $receipt .= str_pad('ITEM', 20) . str_pad('QTY', 6) . str_pad('PRICE', 8) . str_pad('TOTAL', 8) . "\n";
        $receipt .= str_repeat('-', $width) . "\n";
        
        foreach ($items as $item) {
            $itemName = substr($item['product_name'], 0, 20);
            $receipt .= str_pad($itemName, 20) . 
                       str_pad($item['quantity'], 6) . 
                       str_pad(CURRENCY . number_format($item['price'], 2), 8) . 
                       str_pad(CURRENCY . number_format($item['total'], 2), 8) . "\n";
        }
        
        $receipt .= str_repeat('-', $width) . "\n";
        $receipt .= "Total: " . str_pad(CURRENCY . number_format($order['total_amount'], 2), $width - 7, ' ', STR_PAD_LEFT) . "\n";
        $receipt .= "Payment: " . ucfirst($order['payment_method']) . "\n";
        $receipt .= str_repeat('=', $width) . "\n";
        $receipt .= str_pad('Thank you for your purchase!', $width, ' ', STR_PAD_BOTH) . "\n";
        $receipt .= str_pad(date('Y') . ' © ' . SITE_NAME, $width, ' ', STR_PAD_BOTH) . "\n";
        $receipt .= str_repeat('=', $width) . "\n";
        
        return $receipt;
    }
    
    private function sendToPrinter($text) {
        // This is where you would implement actual printer communication
        // Example for ESC/POS printers:
        /*
        $printer = fopen("php://print", "w");
        fwrite($printer, $text);
        fclose($printer);
        */
    }
}
?>