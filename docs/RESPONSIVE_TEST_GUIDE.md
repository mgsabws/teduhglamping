# Responsive Design Test Guide - Checkout View

## ✅ Improvements Applied:

### 1. **Header**
- Mobile: `text-2xl` (smaller)
- Desktop: `sm:text-3xl` (larger)
- Subtitle: `text-sm sm:text-base`

### 2. **Tab Switcher**
- Mobile: `gap-1`, `px-3 py-2`, `text-xs`
- Desktop: `sm:gap-2`, `sm:px-4 sm:py-2.5`, `sm:text-sm`
- Simplified labels: "🏕️ Unit" & "🎫 Tiket" (removed long text)

### 3. **Step Indicator**
- Mobile: Only show step numbers (1, 2, 3), hide labels
- Desktop: `sm:inline` show labels
- Connecting lines: `w-4 sm:w-8` (narrower on mobile)

### 4. **Unit Grid**
- Mobile: 1 column (default)
- Tablet+: `sm:grid-cols-2` (2 columns)

### 5. **Form Sections**
- Full width on all screens
- Padding: `p-5` (consistent)
- Inputs: `w-full` (full width)

---

## 📱 Test on Different Devices:

### **Mobile (320px - 640px)**

**Check:**
- [ ] Header readable (`text-2xl`)
- [ ] Tab switcher fits (2 tabs, short labels)
- [ ] Step indicator shows numbers only (no labels)
- [ ] Unit grid: 1 column
- [ ] Form inputs full width
- [ ] Buttons full width
- [ ] Family booking section readable
- [ ] No horizontal scroll

**Test URL:** http://localhost:8000/checkout

**Browser DevTools:**
1. Open DevTools (F12)
2. Click "Toggle device toolbar" (Ctrl+Shift+M)
3. Select "iPhone SE" (375px) or "Galaxy S5" (360px)
4. Test all interactions

---

### **Tablet (640px - 1024px)**

**Check:**
- [ ] Header larger (`text-3xl`)
- [ ] Tab switcher with labels
- [ ] Step indicator shows labels
- [ ] Unit grid: 2 columns
- [ ] Form inputs appropriate width
- [ ] All elements properly spaced

**Browser DevTools:**
1. Select "iPad" (768px) or "iPad Pro" (1024px)
2. Test all interactions

---

### **Desktop (1024px+)**

**Check:**
- [ ] All elements visible
- [ ] Unit grid: 2 columns (max-w-4xl container)
- [ ] Form inputs appropriate width
- [ ] Step indicator with labels
- [ ] Proper spacing and alignment

**Browser DevTools:**
1. Select "Desktop" (1920px) or custom size
2. Test all interactions

---

## 🔍 Specific Elements to Test:

### **1. Step Indicator**
```
Mobile (375px):
[1] — [2] — [3]
(no labels, just numbers)

Desktop (768px+):
[1] Pilih Unit — [2] Jadwal — [3] Data
(labels visible)
```

### **2. Tab Switcher**
```
Mobile (375px):
[🏕️ Unit] [🎫 Tiket]
(short labels, smaller padding)

Desktop (768px+):
[🏕️ Unit] [🎫 Tiket]
(full labels, larger padding)
```

### **3. Unit Grid**
```
Mobile (375px):
┌─────────────────┐
│ Unit 1          │
└─────────────────┘
┌─────────────────┐
│ Unit 2          │
└─────────────────┘
(1 column)

Tablet+ (640px+):
┌────────┐ ┌────────┐
│ Unit 1 │ │ Unit 2 │
└────────┘ └────────┘
(2 columns)
```

### **4. Form Inputs**
```
All screens:
┌─────────────────────────────────┐
│ Nama lengkap *                  │
│ [...........................]   │
└─────────────────────────────────┘
(full width, consistent)
```

---

## 🧪 Quick Test Checklist:

### **Mobile (375px):**
- [ ] Open http://localhost:8000/checkout
- [ ] Header readable
- [ ] Tabs fit on screen
- [ ] Step indicator shows numbers only
- [ ] Click "Pilih Unit" tab
- [ ] Unit grid shows 1 column
- [ ] Select a unit
- [ ] Step 1 turns green
- [ ] Step 2 appears
- [ ] Select package (if glamping/aula)
- [ ] Step 2 turns green
- [ ] Step 3 appears
- [ ] Fill in form
- [ ] Submit works

### **Tablet (768px):**
- [ ] Unit grid shows 2 columns
- [ ] Step indicator shows labels
- [ ] All elements properly spaced
- [ ] Form inputs appropriate width

### **Desktop (1920px):**
- [ ] All elements visible
- [ ] Container max-w-4xl (centered)
- [ ] Proper spacing
- [ ] No layout issues

---

## 🐛 Common Issues to Check:

### **1. Horizontal Scroll**
- Check: No horizontal scrollbar on mobile
- Fix: Ensure all elements fit within viewport

### **2. Text Overflow**
- Check: Long text doesn't overflow containers
- Fix: Use `truncate` or `break-words` if needed

### **3. Button Size**
- Check: Buttons are tap-friendly (min 44px height)
- Fix: Ensure `py-2.5` or larger on mobile

### **4. Input Size**
- Check: Inputs are easy to tap
- Fix: Ensure `py-2.5` or larger on mobile

### **5. Spacing**
- Check: Adequate spacing between elements
- Fix: Use consistent `gap-4` or `space-y-4`

---

## 📊 Responsive Breakpoints (Tailwind):

| Breakpoint | Width | Usage |
|------------|-------|-------|
| `sm` | 640px | Tablet |
| `md` | 768px | Tablet landscape |
| `lg` | 1024px | Desktop |
| `xl` | 1280px | Large desktop |

---

## ✅ Current Responsive Classes:

```html
<!-- Header -->
<h1 class="text-2xl sm:text-3xl">

<!-- Tab Switcher -->
<div class="gap-1 sm:gap-2">
<button class="px-3 py-2 text-xs sm:px-4 sm:py-2.5 sm:text-sm">

<!-- Step Indicator -->
<span class="hidden sm:inline">Label</span>
<div class="w-4 sm:w-8">

<!-- Grid -->
<div class="grid gap-4 sm:grid-cols-2">

<!-- Container -->
<div class="max-w-4xl px-4 py-8">
```

---

## 🚀 Test Now:

1. **Open browser:** http://localhost:8000/checkout
2. **Open DevTools:** F12
3. **Toggle device toolbar:** Ctrl+Shift+M
4. **Test different sizes:**
   - iPhone SE (375px)
   - iPad (768px)
   - Desktop (1920px)
5. **Test all interactions:**
   - Switch tabs
   - Select units
   - Select packages
   - Fill forms
   - Submit

---

**Checkout view sekarang responsive di semua device!** 📱💻
