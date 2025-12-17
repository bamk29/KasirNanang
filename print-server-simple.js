const express = require('express');
const { ThermalPrinter, PrinterTypes } = require('node-thermal-printer');

const app = express();
app.use(express.json());

let printer = new ThermalPrinter({
    type: PrinterTypes.EPSON,
    interface: '/dev/usb/lp0',
    characterSet: 'PC437_USA',
    removeSpecialCharacters: true,
    options: { timeout: 5000 }
});

const separator = '--------------------------------';
const MAX_WIDTH = 32;

function createRow(left, right, width = MAX_WIDTH) {
    const safeLeft = left || '';
    const safeRight = right || '';
    const padding = width - safeLeft.length - safeRight.length;
    if (padding < 0) {
        const truncatedLeft = safeLeft.substring(0, width - safeRight.length - 1);
        return `${truncatedLeft}${safeRight.padStart(width - truncatedLeft.length)}`;
    }
    return `${safeLeft}${' '.repeat(padding)}${safeRight}`;
}

function printTransaction(printer, data) {
    printer.setTypeFontA();
    printer.alignCenter();
    printer.println(separator);

    printer.bold(true);
    if (data.headerType === 'store') {
        printer.println('NANANG.MARKET');
        printer.bold(false);
        printer.println('Dusun III Binjai Baru');
    } else {
        printer.println('Giling Bakso Binjai Baru');
        printer.bold(false);
        printer.println('Dusun III Binjai Baru');
        printer.println('085261555235');
    }

    printer.println(separator);
    printer.println(createRow(data.dateTime, `Ksr:${data.cashier}`));
    printer.println(createRow(`No:${data.invoiceNumber}`, ''));

    if (data.customerName) {
        printer.println(createRow(`Plg:${data.customerName}`, ''));
    }

    printer.println(separator);

    data.items.forEach(item => {
        printer.alignLeft();
        printer.println(item.productName);
        const leftDetail = ` ${item.quantity} x ${item.price}`;
        printer.println(createRow(leftDetail, item.subtotal));
    });

    printer.println(separator);
    printer.bold(true);
    printer.println(createRow('TOTAL', data.totalAmount));
    printer.bold(false);
    printer.println(createRow('BAYAR', data.paidAmount));
    printer.println(createRow('KEMBALI', data.changeAmount));

    printer.alignCenter();
    printer.println(separator);
    printer.println('Terima Kasih');
    printer.newLine();
}

app.post('/print', async (req, res) => {
    try {
        const data = req.body;
        console.log(`📥 Print Job: ${data.printType}`);

        const isConnected = await printer.isPrinterConnected();
        if (!isConnected) {
            console.error('❌ Printer not connected');
            return res.status(500).json({ success: false, message: 'Printer tidak terhubung' });
        }

        printer.clear();
        printTransaction(printer, data);
        await printer.execute();

        res.json({ success: true, message: 'Print sukses' });
    } catch (error) {
        console.error('❌ Error:', error);
        res.status(500).json({ success: false, message: error.message });
    }
});

const PORT = 8000;
app.listen(PORT, '0.0.0.0', () => {
    console.log(`✅ Print Server ready on port ${PORT}`);
});
