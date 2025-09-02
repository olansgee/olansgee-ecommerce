// Thermal printer functionality
document.addEventListener('DOMContentLoaded', function() {
    initThermalPrint();
});

function initThermalPrint() {
    const printBtn = document.querySelector('button[name="print_receipt"]');
    
    if (printBtn) {
        printBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Get receipt data
            const receiptElement = document.getElementById('receipt');
            const receiptText = generateReceiptText(receiptElement);
            
            // Send to printer
            printToThermalPrinter(receiptText);
        });
    }
}

function generateReceiptText(receiptElement) {
    // Extract text content from receipt element
    const lines = [];
    
    // Company header
    const header = receiptElement.querySelector('.receipt-header');
    if (header) {
        lines.push('='.repeat(42));
        lines.push(header.querySelector('h2').textContent.trim());
        Array.from(header.querySelectorAll('p')).forEach(p => {
            lines.push(p.textContent.trim());
        });
        lines.push('='.repeat(42));
        lines.push('');
    }
    
    // Receipt details
    const details = receiptElement.querySelector('.receipt-details');
    if (details) {
        Array.from(details.querySelectorAll('p')).forEach(p => {
            lines.push(p.textContent.trim());
        });
        lines.push('-'.repeat(42));
    }
    
    // Items header
    lines.push('ITEM'.padEnd(20) + 'QTY'.padStart(6) + 'PRICE'.padStart(8) + 'TOTAL'.padStart(8));
    lines.push('-'.repeat(42));
    
    // Items
    const items = receiptElement.querySelectorAll('.receipt-items tbody tr');
    items.forEach(item => {
        const cols = item.querySelectorAll('td');
        if (cols.length >= 4) {
            const itemName = cols[0].textContent.trim().substring(0, 20);
            const quantity = cols[1].textContent.trim();
            const price = cols[2].textContent.trim();
            const total = cols[3].textContent.trim();
            
            lines.push(
                itemName.padEnd(20) +
                quantity.padStart(6) +
                price.padStart(8) +
                total.padStart(8)
            );
        }
    });
    
    lines.push('-'.repeat(42));
    
    // Total
    const total = receiptElement.querySelector('.receipt-total');
    if (total) {
        Array.from(total.querySelectorAll('p')).forEach(p => {
            lines.push(p.textContent.trim());
        });
    }
    
    lines.push('='.repeat(42));
    
    // Footer
    const footer = receiptElement.querySelector('.receipt-footer');
    if (footer) {
        Array.from(footer.querySelectorAll('p')).forEach(p => {
            lines.push(p.textContent.trim());
        });
    }
    
    lines.push('='.repeat(42));
    
    return lines.join('\n');
}

function printToThermalPrinter(receiptText) {
    // This is a simulated print function
    // In production, you would use actual printer commands
    
    console.log('Printing receipt:\n' + receiptText);
    
    // Simulate printing to file (for testing)
    const blob = new Blob([receiptText], { type: 'text/plain' });
    const url = URL.createObjectURL(blob);
    
    const a = document.createElement('a');
    a.href = url;
    a.download = 'receipt_' + new Date().getTime() + '.txt';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
    
    App.showNotification('Receipt printed successfully', 'success');
    
    // Real implementation would look like:
    /*
    fetch('../api/print.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            text: receiptText,
            printer: 'thermal_printer'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            App.showNotification('Receipt printed successfully', 'success');
        } else {
            App.showNotification('Printing failed: ' + data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Printing error:', error);
        App.showNotification('Printing error occurred', 'error');
    });
    */
}

// Export for global use
window.ThermalPrint = {
    printToThermalPrinter,
    generateReceiptText
};