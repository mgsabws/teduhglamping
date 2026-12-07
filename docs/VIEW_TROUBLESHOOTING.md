# View Troubleshooting Guide

## Current Status

✅ Server running: http://localhost:8000
✅ Database: SQLite (migrated & seeded)
✅ Assets: Built and loading
✅ API: Working (/api/units returns 3 units)

## If Views Appear Broken

### Step 1: Hard Refresh Browser
- Windows/Linux: Ctrl+Shift+R or Ctrl+F5
- Mac: Cmd+Shift+R

### Step 2: Check Browser Console
1. Open Developer Tools (F12)
2. Go to Console tab
3. Look for red errors
4. Copy any error messages

### Step 3: Check Network Tab
1. Developer Tools → Network tab
2. Refresh page
3. Look for failed requests (404, 500, etc.)
4. Check if assets are loading

### Step 4: Clear Browser Cache
1. Developer Tools → Application tab
2. Clear Storage → Clear site data
3. Refresh page

### Step 5: Test Different Browsers
- Chrome
- Firefox
- Safari
- Edge

## Common Issues

### Issue: Page is Blank/White
**Possible causes:**
- JavaScript error
- Alpine.js not loading
- CSS not loading

**Fix:**
```bash
php artisan view:clear
php artisan cache:clear
npm run build
```

### Issue: Data Not Loading
**Possible causes:**
- API endpoint failing
- CORS issue
- Database connection issue

**Fix:**
```bash
# Test API directly
curl http://localhost:8000/api/units

# Check database
sqlite3 database/database.sqlite "SELECT * FROM units;"
```

### Issue: Images Not Showing
**Possible causes:**
- Storage symlink missing
- File permissions
- Wrong path

**Fix:**
```bash
php artisan storage:link
ls -la public/storage
```

### Issue: Styles Not Applied
**Possible causes:**
- CSS not built
- Vite manifest missing
- Cache issue

**Fix:**
```bash
npm run build
php artisan asset:publish
php artisan view:clear
```

## Debug Commands

```bash
# Check server status
curl -I http://localhost:8000

# Check API
curl http://localhost:8000/api/units

# Check assets
curl -I http://localhost:8000/build/assets/app-Dd1a_Xth.js

# Check database
sqlite3 database/database.sqlite "SELECT COUNT(*) FROM units;"

# View logs
tail -f storage/logs/laravel.log

# Restart server
# Ctrl+C to stop, then:
php artisan serve --host=0.0.0.0 --port=8000
```

## Expected Data

After seeding, you should have:
- 3 Units (Tenda Premium Glamping, Aula Bugar Baca, Set Alat Pendakian)
- 45 Products
- 2 Glamping Packages
- 13 Images
- Users, Visitors, etc.

## View Files Location

- Homepage: `resources/views/home.blade.php`
- Checkout: `resources/views/public/checkout.blade.php`
- Status Search: `resources/views/guest/status-search.blade.php`
- Login: `resources/views/auth/login.blade.php`

## Alpine.js Components

Checkout page uses:
- `checkoutPage()` - Main checkout logic
- `unitList()` - Unit selection
- `formatIDR()` - Currency formatting
- `typeEmoji()` - Unit type icons

## API Endpoints

- `GET /api/units` - List units
- `GET /api/products` - List products
- `POST /api/reservations` - Create reservation
- `POST /api/payments/upload` - Upload payment proof

