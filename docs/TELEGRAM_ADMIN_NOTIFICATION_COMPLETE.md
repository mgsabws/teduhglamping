# Telegram Notification for Admin — Complete

## ✅ **Telegram Notification SUDAH DITAMBAH!**

Admin sekarang akan menerima **2 jenis notifikasi** via Telegram:

1. **Pesanan Baru** — Saat user membuat reservation
2. **Verifikasi Pembayaran** — Saat user upload bukti transfer

---

## 📱 **Notification Types:**

### **1. Pesanan Baru (New Reservation)**

**Kapan:** Saat user submit checkout form

**File:** `app/Jobs/NotifyTelegramNewReservation.php`

**Dispatched from:** `app/Http/Controllers/Api/ReservationController.php` (line 342)

**Message Format:**
```
🔔 PESANAN BARU

📋 Order: SIRES-XDRRU3DG
👤 Nama: Budi Santoso
📱 WA: 6281234567890
🏷️ Unit: Tenda Premium Glamping
📅 Check-in: 10 Dec 2026
📅 Check-out: 11 Dec 2026
💰 Total: Rp 350.000

⏳ Status: Menunggu Pembayaran

Admin akan receives notification lagi setelah user upload bukti pembayaran.
```

**Purpose:** Inform admin tentang pesanan baru yang menunggu pembayaran

---

### **2. Verifikasi Pembayaran (Payment Proof Upload)**

**Kapan:** Saat user upload bukti transfer

**File:** `app/Jobs/NotifyTelegramVerificationJob.php`

**Dispatched from:** `app/Http/Controllers/Api/PaymentUploadController.php` (line 178)

**Message Format:**
```
🔔 Verifikasi Pembayaran Baru

📋 Order: SIRES-XDRRU3DG
👤 Nama: Budi Santoso
📱 WA: 6281234567890
🏷️ Unit: Tenda Premium Glamping
📅 Check-in: 10 Dec 2026
📅 Check-out: 11 Dec 2026
💰 Total: Rp 350.000

Silakan verifikasi atau tolak pembayaran ini.

[✅ Verifikasi] [❌ Tolak]
```

**Purpose:** Admin bisa langsung verify/reject dari Telegram

**Bonus:** photo bukti transfer dilampirkan!

---

## 🔧 **Implementation:**

### **1. New Job Created:**
```php
// app/Jobs/NotifyTelegramNewReservation.php
class NotifyTelegramNewReservation implements ShouldQueue
{
    public function handle(TelegramBotService $telegram): void
    {
        // Only send if Telegram is configured (admin chat)
        if (! $telegram->isConfigured()) {
            return;
        }
        
        // Build caption with order details
        $caption = $this->buildCaption($reservation);
        
        // Send to admin's Telegram
        $telegram->sendMessage($caption);
    }
}
```

### **2. Dispatched in ReservationController:**
```php
// app/Http/Controllers/Api/ReservationController.php
// Line 342

Log::info('Reservasi dibuat', [...]);

// Notify admin via Telegram about new reservation
NotifyTelegramNewReservation::dispatch($reservation->id);

AuditLogger::log(...);
```

---

## ⚙️ **Configuration:**

### **`.env` Setup:**
```env
# Telegram Bot Configuration (Admin Only)
TELEGRAM_BOT_TOKEN=1234567890:ABCdefGHIjklMNOpqrsTUVwxyz
TELEGRAM_CHAT_ID=-1001234567890
TELEGRAM_WEBHOOK_SECRET=your_random_secret_here
```

**Note:** 
- `TELEGRAM_BOT_TOKEN` — Dari @BotFather
- `TELEGRAM_CHAT_ID` — Chat ID admin (group atau private)
- `TELEGRAM_WEBHOOK_SECRET` — Random string untuk security

### **Get Chat ID:**

**For Private Chat:**
1. Message @userinfobot di Telegram
2. Bot akan reply dengan your chat ID

**For Group:**
1. Add bot to group
2. Send message in group
3. Visit: `https://api.telegram.org/bot<YOUR_BOT_TOKEN>/getUpdates`
4. Find `chat.id` in response

---

## 🔒 **Security:**

### **Admin Only:**
- Notification hanya dikirim ke `TELEGRAM_CHAT_ID` yang dikonfigurasi
- Hanya admin yang punya akses ke chat ID tersebut
- User biasa tidak akan menerima notifikasi

### **Webhook Security:**
```php
// app/Http/Controllers/Api/TelegramWebhookController.php
$secret = config('services.telegram.webhook_secret');

if ($secret && $request->header('X-Telegram-Bot-Api-Secret-Token') !== $secret) {
    return response()->json(['error' => 'Unauthorized'], 403);
}
```

---

## 📊 **Notification Flow:**

### **Flow 1: User Creates Reservation**
```
User submit checkout
  ↓
Reservation created (status: pending)
  ↓
NotifyTelegramNewReservation::dispatch()
  ↓
Admin receives: "🔔 PESANAN BARU"
  ↓
Admin sees: Order code, name, unit, date, total
  ↓
Status: "Menunggu Pembayaran"
```

### **Flow 2: User Uploads Payment Proof**
```
User uploads proof
  ↓
Payment record created
  ↓
NotifyTelegramVerificationJob::dispatch()
  ↓
Admin receives: "🔔 Verifikasi Pembayaran Baru" + photo
  ↓
Admin sees: Order code, details, proof image
  ↓
Admin clicks: [✅ Verifikasi] or [❌ Tolak]
  ↓
Webhook handles action
  ↓
If verified: E-ticket sent to user
If rejected: Reservation cancelled
```

---

## 🎯 **Order Code Visibility:**

| Notification | Order Code Format | Visible? |
|--------------|-------------------|----------|
| **Pesanan Baru** | `<code>SIRES-XXXX</code>` | ✅ Yes (monospace) |
| **Verifikasi Pembayaran** | `<code>SIRES-XXXX</code>` | ✅ Yes (monospace) |

**Order code selalu terlihat dengan format monospace!** ✅

---

## ✅ **Testing:**

### **Test 1: New Reservation Notification**

```bash
# 1. Configure .env
TELEGRAM_BOT_TOKEN=your_token
TELEGRAM_CHAT_ID=your_chat_id

# 2. Create reservation via checkout
# http://localhost:8000/checkout

# 3. Check Telegram
# Should receive: "🔔 PESANAN BARU"
```

**Expected:**
```
🔔 PESANAN BARU

📋 Order: SIRES-XXXX
👤 Nama: Test User
📱 WA: 6281234567890
🏷️ Unit: Tenda Premium Glamping
📅 Check-in: 10 Dec 2026
📅 Check-out: 11 Dec 2026
💰 Total: Rp 350.000

⏳ Status: Menunggu Pembayaran
```

### **Test 2: Payment Proof Notification**

```bash
# 1. Upload payment proof via checkout
# 2. Check Telegram
# Should receive: "🔔 Verifikasi Pembayaran Baru" + photo
```

**Expected:**
```
🔔 Verifikasi Pembayaran Baru

📋 Order: SIRES-XXXX
👤 Nama: Test User
...

[✅ Verifikasi] [❌ Tolak]
```

**Plus:** Photo bukti transfer dilampirkan!

### **Test 3: Verify from Telegram**

```bash
# 1. Click [✅ Verifikasi] in Telegram
# 2. Check reservation status
# Should be: paid
# 3. Check user WhatsApp
# Should receive: E-ticket
```

---

## 📝 **Summary:**

| Feature | Status | Notes |
|---------|--------|-------|
| **New Reservation Notification** | ✅ Added | `NotifyTelegramNewReservation` |
| **Payment Proof Notification** | ✅ Already exists | `NotifyTelegramVerificationJob` |
| **Order Code in Notifications** | ✅ Yes | Both notifications |
| **Admin Only** | ✅ Yes | Configured chat_id |
| **Photo Attachment** | ✅ Yes | Payment proof only |
| **Verify/Reject Buttons** | ✅ Yes | Payment proof notification |
| **Webhook Security** | ✅ Ready | Secret token validation |

---

## 🚀 **Next Steps:**

### **1. Configure `.env`:**
```env
TELEGRAM_BOT_TOKEN=your_bot_token
TELEGRAM_CHAT_ID=your_admin_chat_id
TELEGRAM_WEBHOOK_SECRET=your_secret
```

### **2. Set Up Webhook:**
```bash
curl -X POST "https://api.telegram.org/bot<YOUR_BOT_TOKEN>/setWebhook" \
  -H "Content-Type: application/json" \
  -d '{
    "url": "https://yourdomain.com/api/telegram/webhook",
    "secret_token": "your_secret"
  }'
```

### **3. Test:**
1. Create reservation → Check Telegram
2. Upload proof → Check Telegram
3. Click verify → Check e-ticket sent

---

## ✅ **Checklist:**

- [x] NotifyTelegramNewReservation job created
- [x] Dispatched in ReservationController
- [x] NotifyTelegramVerificationJob already exists
- [x] Order code in both notifications
- [x] Admin only (configured chat_id)
- [x] Photo attachment for proof
- [x] Verify/Reject buttons
- [x] Webhook security

---

**TELEGRAM NOTIFICATION UNTUK ADMIN SUDAH LENGKAP!**

**2 JENIS NOTIFIKASI:**
1. Pesanan Baru (menunggu pembayaran)
2. Verifikasi Pembayaran (dengan photo & buttons)

**ORDER CODE SELALU TERLIHAT!** ✅

**ADMIN ONLY — USER BIASA TIDAK MENERIMA NOTIFIKASI!** 🔒
