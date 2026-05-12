# LG 100 Barcode/QR Code Reader Integration Guide

## Overview
This guide explains how to integrate the LG 100 barcode/QR code reader with your Supermarket POS exit verification system.

## System Flow

```
1. Customer completes payment at checkout
   ↓
2. QR code is generated (UID|TXN format)
   ↓
3. Customer scans QR at exit gate with LG 100 reader
   ↓
4. Data sent to exit_qr_scan.html validation page
   ↓
5. System verifies payment status and marks order as used
   ↓
6. Display "YOU CAN PASS" or denial message
```

## Hardware Setup

### LG 100 Scanner Configuration

1. **Connection Options:**
   - USB Connection: Connect to PC/Kiosk via USB port
   - RS-232: Connect via serial port (requires adapter)
   - Bluetooth: Wireless connection (if supported version)

2. **Driver Installation:**
   - Windows: Plug in USB, drivers should install automatically
   - If not, download from LG/Barcode Scanner manufacturer website

3. **Scanner Settings:**
   - Enable "Keyboard Wedge Mode" (appears as keyboard input)
   - Suffix: **ENTER** key (press Enter after each scan)
   - Prefix: None (optional)
   - Data Format: Default (supports QR codes)

## Software Setup

### 1. Create Exit Verification Page
The file `exit_qr_scan.html` has been created with:
- Live QR code scanning interface
- Real-time payment verification
- User-friendly status messages
- Audio feedback (success/error beeps)

### 2. Validation Endpoint
Uses existing `validate_exit.php` which:
- Validates QR code format (UID|TXN)
- Checks payment status (must be "PAID")
- Prevents duplicate exits (checks "used" flag)
- Returns customer info and permission status

### 3. Database Requirements
Your `orders` table needs these columns (should already exist):
```sql
- uid (VARCHAR) - User ID
- txn_id (VARCHAR) - Transaction ID
- payment_status (VARCHAR) - "PAID" or "PENDING"
- used (INT) - 0 or 1 (marks if QR already scanned)
- total (DECIMAL) - Payment amount
- created_at (TIMESTAMP)
```

## Usage Instructions

### Setting Up the Exit Gate Terminal

1. **Open the Exit Verification Page:**
   - Navigate to: `http://localhost/supermarket/exit_qr_scan.html`
   - Or from your server: `http://[YOUR_SERVER_IP]/supermarket/exit_qr_scan.html`

2. **Keep the Page Open:**
   - Full-screen recommended for exit gate display
   - Browser in kiosk mode (F11 for fullscreen)

3. **Scanner Ready:**
   - Page waits for scanner input
   - Input field is focused by default
   - Scanner will send data and press ENTER automatically

### Customer Exit Process

1. **Customer approaches exit gate**
2. **Scans QR code** from their phone or printed receipt
3. **System validates:**
   - ✓ QR code format correct
   - ✓ Transaction ID matches database
   - ✓ Payment status is "PAID"
   - ✓ QR not already used (prevent duplicate exits)

4. **Response:**
   - **✓ YOU CAN PASS** - Green screen, customer allowed to exit
   - **✗ DENIED** - Red screen, reason shown (already used, unpaid, invalid)

5. **Auto-Reset:**
   - Screen automatically resets after 5 seconds
   - Ready for next customer

## QR Code Format

Your `generate_qr.php` creates QR codes with format:
```
UID|TXN_ID

Example:
4566789234|TXN_5f6a7b8c9d
```

The system parses this and validates both values.

## Configuration & Customization

### Browser Full-Screen Setup (Recommended)

**Windows Kiosk Mode:**
```batch
"C:\Program Files\Google\Chrome\Application\chrome.exe" --kiosk "http://localhost/supermarket/exit_qr_scan.html"
```

**Disable Keyboard Shortcuts:**
- Add to keyboard settings to prevent Ctrl+Alt+Delete, Alt+F4, etc.
- Or use kiosk browser for locked-down environment

### Timeout & Debouncing

Current settings in `exit_qr_scan.html`:
```javascript
const SCAN_DEBOUNCE = 1000; // Prevents reading same QR twice in 1 second
```

Adjust if needed for faster processing.

### Audio Feedback

Optional beeping sounds on success/error:
- Success: 800Hz tone for 0.5 seconds
- Error: 300Hz tone for 0.5 seconds

Disable by commenting out `playSound()` calls if not wanted.

## Troubleshooting

### Scanner Not Sending Data
1. Check USB connection
2. Verify driver installation
3. Test scanner in Notepad (should type data)
4. Confirm "keyboard wedge" mode enabled

### "Invalid QR Code Format"
- QR must contain exactly one "|" separator
- Format must be: `UID|TXN_ID`
- Verify `generate_qr.php` creating correctly

### "Payment Not Verified"
1. Check order exists in database
2. Verify `payment_status = 'PAID'` in orders table
3. Check `validate_exit.php` logs

### "Already Used"
- QR code scanned previously
- `used` flag set to 1 in database
- Customer can't exit twice with same QR

## Database Testing

To test before live deployment:

```sql
-- Check if order exists and status
SELECT * FROM orders WHERE txn_id = 'TXN_YOUR_ID';

-- Verify payment status
SELECT uid, txn_id, payment_status, used FROM orders LIMIT 5;

-- Reset a used QR for testing (admin only)
UPDATE orders SET used = 0 WHERE txn_id = 'TXN_YOUR_ID';
```

## Security Considerations

1. **QR Code Uniqueness:**
   - Each transaction has unique TXN_ID
   - Prevents counterfeit QR codes

2. **One-Time Use:**
   - `used` flag prevents duplicate exits
   - If customer loses QR, must regenerate from receipt

3. **Payment Validation:**
   - Only "PAID" status allows exit
   - Prevents unpaid customer exits

4. **HTTPS Recommended:**
   - For live deployment, use HTTPS
   - Encrypts transaction data in transit

## API Response Format

When scanner triggers, the system calls `validate_exit.php` with:

```json
{
  "txn": "TXN_5f6a7b8c9d"
}
```

Success Response:
```json
{
  "status": "allow",
  "message": "YOU CAN PASS",
  "txn": "TXN_5f6a7b8c9d",
  "uid": "4566789234",
  "total": 100,
  "name": "John Doe",
  "phone": "9876543210",
  "email": "john@example.com",
  "address": "123 Main St",
  "login_time": "2026-05-12 10:00:00",
  "logout_time": "2026-05-12 10:15:00"
}
```

Denial Response:
```json
{
  "status": "deny",
  "message": "ALREADY USED"
}
```

## Next Steps

1. ✅ Place `exit_qr_scan.html` in supermarket directory
2. ✅ Verify `validate_exit.php` is working
3. ✅ Connect LG 100 scanner to exit gate terminal
4. ✅ Test with sample QR codes
5. ✅ Deploy to production

## Support

For issues:
1. Check browser console (F12) for JavaScript errors
2. Verify network connectivity
3. Check PHP error logs
4. Test scanner with Notepad first
5. Verify database has correct table structure

---

**Created:** 2026-05-12  
**System:** Supermarket POS with LG 100 QR/Barcode Scanner
