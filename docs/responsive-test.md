# Responsive Design Test - Checkout View

## Screen Sizes to Test:

### Mobile (320px - 640px)
- [ ] Header readable
- [ ] Tab switcher fits
- [ ] Unit grid: 1 column
- [ ] Form inputs full width
- [ ] Step indicator visible (if space allows)
- [ ] Buttons full width
- [ ] Family booking section readable

### Tablet (640px - 1024px)
- [ ] Unit grid: 2 columns
- [ ] Form inputs appropriate width
- [ ] Step indicator visible
- [ ] Buttons appropriate width

### Desktop (1024px+)
- [ ] Unit grid: 2 columns (max-w-4xl)
- [ ] Form inputs appropriate width
- [ ] Step indicator visible
- [ ] All elements properly spaced

## Current Responsive Classes:
- `sm:grid-cols-2` - Unit grid, ticket grid, schedule grid
- `max-w-4xl` - Container max width
- `px-4` - Padding
- `py-8` - Vertical padding

## Potential Issues:
1. Step indicator might be too wide on mobile
2. Tab switcher might not fit on small screens
3. Form inputs might be too narrow on mobile
4. Family booking section might be cramped

## Fixes Needed:
- [ ] Make step indicator responsive (hide on mobile or simplify)
- [ ] Ensure tab switcher works on mobile
- [ ] Test form inputs on mobile
- [ ] Test family booking section on mobile
