# Telegram Notification — Setup & Testing Guide

## 📋 **Status: Implementation Complete, Configuration Needed**

Implementasi Telegram notification sudah **SELESAI**, tetapi perlu **configuration** di `.env` untuk aktifkan.

---

## ✅ **What's Already Done:**

### **1. Jobs Created:**
- ✅ `NotifyTelegramNewReservation` — For new reservations
- ✅ `NotifyTelegramVerificationJob` — For payment proof (already existed)

### **2. Dispatched in Controllers:**
- ✅ `ReservationController` — Dispatches on new reservation
- ✅ `PaymentUploadController` — Dispatches on proof upload (already existed)

### **3. Webhook Controller:**
- ✅ `TelegramWebhookController` — Handles verify/reject callbacks

### **4. Security:**
- ✅ Admin only (configured chat_id)
- ✅ Webhook secret token validation

---

## ⚙️ **Configuration Needed:**

### **Step 1: Get Telegram Bot Token**

1. **Open Telegram** and search for `@BotFather`
2. **Send command:** `/newbot`
3. **Follow instructions:**
   - Choose a name for your bot (e.g., "SIRESTEDUH Admin Bot")
   - Choose a username (e.g., `@siredudh_admin_bot`)
4. **Copy the bot token** (format: `1234567890:ABCdefGHIjklMNOpqrsTUVwxyz`)

### **Step 2: Get Admin Chat ID**

**Option A: Private Chat (Recommended for single admin)**
1. Search for `@userinfobot` in Telegram
2. Start a chat with the bot
3. Bot will reply with your chat ID (e.g., `123456789`)

**Option B: Group Chat (For multiple admins)**
1. Create a group in Telegram
2. Add your bot to the group
3. Send a message in the group
4. Visit: `https://api.telegram.org/bot<YOUR_BOT_TOKEN>/getUpdates`
5. Find `chat.id` in the response (e.g., `-1001234567890`)

### **Step 3: Configure `.env`**

```env
# Telegram Bot Configuration (Admin Only)
TELEGRAM_BOT_TOKEN=1234567890:ABCdefGHIjklMNOpqrsTUVwxyz
TELEGRAM_CHAT_ID=123456789
TELEGRAM_WEBHOOK_SECRET=your_random_secret_string_here
```

**Generate random secret:**
```bash
# Linux/Mac
openssl rand -hex 32

# Or use online generator
# https://randomkeygen.com/
```

### **Step 4: Set Webhook**

```bash
curl -X POST "https://api.telegram.org/bot<YOUR_BOT_TOKEN>/setWebhook" \
  -H "Content-Type: application/json" \
  -d '{
    "url": "https://yourdomain.com/api/telegram/webhook",
    "secret_token": "your_random_secret_string_here"
  }'
```

**For local testing (use ngrok or similar):**
```bash
# Install ngrok
# https://ngrok.com/download

# Run ngrok
ngrok http 8000

# Get your ngrok URL (e.g., https://abc123.ngrok.io)
# Use that URL in webhook setup
curl -X POST "https://api.telegram.org/bot<YOUR_BOT_TOKEN>/setWebhook" \
  -H "Content-Type: application/json" \
  -d '{
    "url": "https://abc123.ngrok.io/api/telegram/webhook",
    "secret_token": "your_random_secret_string_here"
  }'
```

### **Step 5: Verify Webhook**

```bash
curl -X GET "https://api.telegram.org/bot<YOUR_BOT_TOKEN>/getWebhookInfo"
```

**Expected response:**
```json
{
  "ok": true,
  "result": {
    "url": "https://yourdomain.com/api/telegram/webhook",
    "has_custom_certificate": false,
    "pending_update_count": 0,
    "max_connections": 40,
    "ip_address": "...",
    "last_error_date": ...,
    "last_error_message": "...",
    "last_synchronous_response_date": ...
  }
}
```

---

## 🧪 **Testing Guide:**

### **Test 1: New Reservation Notification**

**Steps:**
1. Configure `.env` with Telegram credentials
2. Restart Laravel server: `php artisan serve`
3. Go to checkout: `http://localhost:8000/checkout`
4. Fill form and submit
5. Check Telegram admin chat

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

Admin akan receives notification lagi setelah user upload bukti pembayaran.
```

**Troubleshooting:**
- Check Laravel logs: `tail -f storage/logs/laravel.log`
- Check if Telegram is configured: `php artisan tinker` → `config('services.telegram')`
- Check if job was dispatched: Look for "NotifyTelegramNewReservation" in logs

---

### **Test 2: Payment Proof Notification**

**Steps:**
1. Complete a reservation (from Test 1)
2. Upload payment proof via checkout page
3. Check Telegram admin chat

**Expected:**
```
🔔 Verifikasi Pembayaran Baru

📋 Order: SIRES-XXXX
👤 Nama: Test User
📱 WA: 6281234567890
🏷️ Unit: Tenda Premium Glamping
📅 Check-in: 10 Dec 2026
📅 Check-out: 11 Dec 2026
💰 Total: Rp 350.000

Silakan verifikasi atau tolak pembayaran ini.

[✅ Verifikasi] [❌ Tolak]
```

**Plus:** Photo bukti transfer dilampirkan! 📸

**Troubleshooting:**
- Check if proof_image exists in database
- Check if file is accessible: `storage/app/private/reservations/proofs/`
- Check Telegram logs in Laravel logs

---

### **Test 3: Verify from Telegram**

**Steps:**
1. Upload payment proof (from Test 2)
2. In Telegram, click `[✅ Verifikasi]` button
3. Check reservation status in database
4. Check user WhatsApp for e-ticket

**Expected:**
- Reservation status changes to `paid`
- E-ticket sent to user's WhatsApp
- Telegram message updated: "Pembayaran diverifikasi ✅"

**Troubleshooting:**
- Check webhook is set correctly
- Check webhook secret matches
- Check Telegram webhook logs: `https://api.telegram.org/bot<TOKEN>/getWebhookInfo`

---

### **Test 4: Reject from Telegram**

**Steps:**
1. Upload payment proof
2. In Telegram, click `[❌ Tolak]` button
3. Check reservation status

**Expected:**
- Reservation status changes to `cancelled`
- Telegram message updated: "Pesanan ditolak ❌"

---

## 📊 **Verification Checklist:**

- [ ] Telegram bot created (@BotFather)
- [ ] Bot token obtained
- [ ] Admin chat ID obtained
- [ ] `.env` configured with credentials
- [ ] Webhook secret generated
- [ ] Webhook set up
- [ ] Webhook verified
- [ ] Test 1: New reservation notification works
- [ ] Test 2: Payment proof notification works
- [ ] Test 3: Verify from Telegram works
- [ ] Test 4: Reject from Telegram works
- [ ] E-ticket sent after verification
- [ ] Logs show notifications sent

---

## 🔍 **Debugging:**

### **Check if Telegram is Configured:**
```bash
php artisan tinker
>>> config('services.telegram')
```

**Expected:**
```php
[
  'bot_token' => '1234567890:ABC...',
  'chat_id' => '123456789',
  'webhook_secret' => 'your_secret',
]
```

### **Check if Job is Dispatched:**
```bash
tail -f storage/logs/laravel.log | grep -i telegram
```

**Look for:**
- "NotifyTelegramNewReservation"
- "NotifyTelegramVerificationJob"
- "Telegram sendMessage"
- "Telegram sendPhoto"

### **Check Webhook Status:**
```bash
curl -X GET "https://api.telegram.org/bot<TOKEN>/getWebhookInfo"
```

### **Test Telegram API Directly:**
```bash
curl -X POST "https://api.telegram.org/bot<TOKEN>/sendMessage" \
  -H "Content-Type: application/json" \
  -d '{
    "chat_id": "<YOUR_CHAT_ID>",
    "text": "Test message from SIRESTEDUH"
  }'
```

**Expected:**
```json
{
  "ok": true,
  "result": {
    "message_id": 123,
    "from": {...},
    "chat": {...},
    "date": 1234567890,
    "text": "Test message from SIRESTEDUH"
  }
}
```

---

## 🎯 **Common Issues & Solutions:**

### **Issue 1: "Telegram not configured"**
**Solution:** Add credentials to `.env` and restart server

### **Issue 2: "Chat not found"**
**Solution:** Verify chat ID is correct, bot is in the chat/group

### **Issue 3: "Webhook not receiving updates"**
**Solution:** 
- Check webhook URL is accessible (public)
- Check webhook secret matches
- Use ngrok for local testing

### **Issue 4: "Photo not attaching"**
**Solution:** 
- Check file exists in `storage/app/private/`
- Check file is readable
- Check file size (max 2MB for Telegram)

### **Issue 5: "Buttons not working"**
**Solution:** 
- Check webhook is set
- Check webhook secret matches
- Check callback_data format: `v:<id>` or `r:<id>`

---

## 📝 **Summary:**

| Component | Status | Notes |
|-----------|--------|-------|
| **NotifyTelegramNewReservation** | ✅ Code Ready | Needs `.env` config |
| **NotifyTelegramVerificationJob** | ✅ Code Ready | Needs `.env` config |
| **TelegramWebhookController** | ✅ Code Ready | Needs webhook setup |
| **Order Code in Notifications** | ✅ Implemented | Both notifications |
| **Admin Only** | ✅ Implemented | Configured chat_id |
| **Photo Attachment** | ✅ Implemented | Payment proof |
| **Verify/Reject Buttons** | ✅ Implemented | Webhook handles |

---

## 🚀 **Quick Start:**

### **1. Configure `.env`:**
```env
TELEGRAM_BOT_TOKEN=your_bot_token_here
TELEGRAM_CHAT_ID=your_admin_chat_id_here
TELEGRAM_WEBHOOK_SECRET=your_random_secret_here
```

### **2. Restart Server:**
```bash
php artisan config:clear
php artisan serve
```

### **3. Test:**
1. Create reservation → Check Telegram
2. Upload proof → Check Telegram
3. Click verify → Check e-ticket

---

**IMPLEMENTASI SELESAI!**

**TINGGAL CONFIGURE `.env` DAN TEST!** 🚀

**Mau saya bantu configure atau ada pertanyaan?** 💬
