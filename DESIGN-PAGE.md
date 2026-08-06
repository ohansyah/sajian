# Page-Specific Design Specifications

## ONLINE-MENU

### Overview

Kiosk-style self-order interface designed for elderly and children. Large touch targets (56px+), high contrast, visual category browsing, simple minimalist flow. No theme switching - consistent light theme only.

**Design Philosophy:**
- **Appetite Appeal**: Warm, inviting pastel color blocks that stimulate appetite
- **Accessibility**: Large touch targets (56px minimum), high contrast, clear typography
- **Simplicity**: Visual-first navigation, minimal text, intuitive icons
- **Kiosk Feel**: Touch-optimized, full-screen modals, generous spacing

### Color Application

**Base Palette:**
- **Primary surfaces**: `canvas` (#ffffff), `ink` (#000000)
- **Soft surfaces**: `surface-soft` (#f7f7f5), `hairline` (#e6e6e6)

**Appetite Appeal Accents (rotated per category):**
- `block-lime` (#dceeb1) - Fresh, healthy feel
- `block-cream` (#f4ecd6) - Warm, bakery feel
- `block-mint` (#c8e6cd) - Cool, refreshing
- `block-pink` (#efd4d4) - Sweet, dessert feel
- `block-coral` (#f3c9b6) - Warm, savory feel

**Appetite Orange:**
- `appetite-orange` (#e85d2f) - Warm, appetizing orange for icons and accents

**Functional Colors:**
- **Cart badge**: `appetite-orange` background for high visibility
- **Cart icon**: `appetite-orange` stroke
- **Search icon**: `appetite-orange/60` stroke
- **Product in cart**: `block-pink` border (3px) to indicate active state
- **Category active**: Rotate through `block-lime`, `block-cream`, `block-mint`
- **Price badge**: `surface-soft` background, `ink` text
- **Success state**: `block-mint` background
- **Confirmation icon**: `appetite-orange` with `appetite-orange/20` background

**Icon Colors:**
- **Primary icons** (cart, search): `appetite-orange` or `appetite-orange/60`
- **Placeholder icons**: `appetite-orange/10` to `appetite-orange/40` depending on context
- **Action icons** (close, delete): `appetite-orange` for visibility
- **Empty state icons**: `appetite-orange/40` with `appetite-orange/10` background

### Typography Scale

| Element | Size | Weight | Letter Spacing | Use |
|---------|------|--------|----------------|-----|
| Brand name | 24px | 540 | -0.26px | Header left |
| Category name | 18px | 480 | -0.10px | Sidebar items |
| Product name | 20px | 540 | -0.10px | Product cards |
| Price | 18px | 700 | 0 | Price badges |
| Button text | 20px | 480 | -0.10px | All pill buttons |
| Modal headline | 26px | 540 | -0.26px | Product/cart modals |
| Modal price | 24px | 700 | 0 | Product detail |
| Qty display | 24px | 700 | 0 | Quantity controls |
| Total price | 24px | 700 | 0 | Cart total |
| Body text | 18px | 320 | -0.26px | Descriptions |
| Input text | 18px | 320 | -0.26px | Form inputs (black text, text-ink!) |
| Label text | 16px | 480 | -0.10px | Form labels |

### Component Specifications

#### Header (sticky, 80px height desktop / 72px mobile)

**Container:**
- Background: `canvas`
- Border: `hairline` bottom (1px)
- Height: 80px desktop, 72px mobile
- Padding: `px-4` mobile, `px-6` desktop
- Max-width: 1600px centered

**Logo + Brand (left):**
- Logo: 56x56px, `rounded-md` (8px), object-cover
- Fallback: 56x56px circle, `ink` bg, `on-primary` text, first letter
- Brand name: `text-[24px] font-[540] tracking-[-0.26px]`
- Gap: `gap-3` between logo and name

**Search (center, desktop only):**
- Width: 100% (flex-1, fills remaining header space)
- Height: 56px (touch target)
- Background: `surface-soft`
- Border: `hairline` (1px)
- Rounded: `rounded-pill` (50px)
- Padding: `px-5`
- Icon: search icon left, 24px, `appetite-orange/60`
- Text: `text-[18px] font-[320]`
- Focus: `ring-2 ring-ink ring-offset-2`
- Case-insensitive: Uses `LOWER(name) LIKE` for database-agnostic case-insensitive search

**Right Icon Cluster (track + cart, aligned right):**
- Wrapper: `flex shrink-0 items-center gap-3` (mobile) / `gap-4` (desktop)
- Both buttons flush together at the header's right edge

**Cart Button (right):**
- Size: 56x56px circle
- Background: `canvas`
- Border: `hairline` (1px)
- Rounded: `rounded-full`
- Icon: cart icon, 24px, `appetite-orange`
- Badge: 28x28px circle, `appetite-orange` bg, `on-primary` text
- Badge position: absolute top-right, -4px offset
- Badge text: `text-[14px] font-[700]`
- Hover: `bg-surface-soft`
- Active: `scale-95`

**Track Order Button (beside cart, left):**
- Type: `<a>` linking to `order.track` (`/order/status`)
- Size: 56x56px circle
- Background: `canvas`
- Border: `hairline` (1px)
- Rounded: `rounded-full`
- Icon: clipboard-check icon, 24px, `appetite-orange`
- Aria-label: "Lacak Pesanan"
- Hover: `bg-surface-soft`
- Active: `scale-95`
- Grouped with cart button in a right-aligned `flex` cluster (`gap-3` mobile / `gap-4` desktop); search fills the space between logo and cluster

**User Profile Button (leftmost in cluster):**
- Type: `<button>` toggling `showUserMenu` ("Profil Saya" modal)
- Size: 56x56px circle
- Background: `canvas`
- Border: `hairline` (1px)
- Rounded: `rounded-full`
- Icon: person-circle icon, 24px, `appetite-orange`
- Aria-label: "Profil saya"
- Hover: `bg-surface-soft`
- Active: `scale-95`

**Profil Saya Modal:**
- Overlay + container match the cart modal; `max-w-2xl` (672px)
- Header: "Profil Saya" title + 40x40px close button (`surface-soft`, X icon, `appetite-orange`)
- Body: Nama + No. HP / WA fields (same input spec as checkout, `h-[56px] text-ink!`)
- Footer: full-width `h-[64px]` "SIMPAN PERUBAHAN" pill; saves to `sajian_customer` cookie (7 days)

#### Category Sidebar (desktop, 240px width)

**Container:**
- Background: `canvas`
- Width: 240px
- Position: sticky, top 96px
- Height: calc(100vh - 96px)
- Overflow: auto
- Padding: `py-2`

**Category Item:**
- Height: auto (vertical stack)
- Padding: `p-3`
- Rounded: `rounded-lg` (24px)
- Flex: column, center
- Gap: `gap-2` between image and text
- Text-align: center
- Cursor: pointer
- Transition: all 150ms

**Category Image:**
- Size: 64x64px
- Rounded: `rounded-md` (8px)
- Object-fit: cover
- Position: top of stack
- Fallback: `appetite-orange/10` bg with food icon, `appetite-orange/30`

**Category Name:**
- Size: `text-[16px] font-[480] tracking-[-0.10px]`
- Color: `ink/60` default, `ink` active
- Position: below image

**States:**
- **Default**: `text-ink/60`, no background
- **Hover**: `bg-surface-soft`, `text-ink`
- **Active**: `bg-block-lime` (or rotate: lime/cream/mint), `text-ink font-[540]`

#### Mobile Category Bar (horizontal scroll, < 768px)

**Container:**
- Background: `canvas`
- Border: `hairline` bottom (1px)
- Overflow: auto, scrollbar hidden
- Padding: `p-3`
- Gap: `gap-2`

**Category Pill:**
- Height: 72px
- Width: auto (min 120px)
- Padding: `p-3`
- Rounded: `rounded-lg` (24px)
- Flex: column, center
- Gap: `gap-2`

**Category Image:**
- Size: 40x40px
- Rounded: `rounded-md` (8px)
- Fallback: `appetite-orange/10` bg with food icon, `appetite-orange/40`

**Category Name:**
- Size: `text-[14px] font-[480]`
- White-space: nowrap

**States:**
- **Default**: `bg-surface-soft`, `text-ink/60`
- **Active**: `bg-block-lime`, `text-ink font-[540]`

#### Product Grid (right area)

**Grid Container:**
- Display: grid
- Columns: `grid-cols-2 md:grid-cols-3 lg:grid-cols-4`
- Gap: `gap-4` (16px)
- Max-width: 1200px

**Product Card:**
- Background: `canvas`
- Border: `hairline` (1px)
- Rounded: `rounded-lg` (24px)
- Overflow: hidden
- Cursor: pointer
- Transition: all 150ms

**In-Cart State:**
- Border: `border-[3px] border-block-pink`
- Box-shadow: `0 0 0 2px block-pink/20`
- Qty badge: 32x32px circle, `block-pink` bg, `ink` text, absolute positioned top-right of image (8px offset)
- Badge has `shadow-sm` for visibility

**Product Image:**
- Aspect ratio: square (1:1)
- Width: 100%
- Object-fit: cover
- Fallback: `appetite-orange/5` bg with food icon, `appetite-orange/20`

**Product Content:**
- Padding: `p-4` (16px)
- Text-align: center

**Product Name:**
- Size: `text-[20px] font-[540] tracking-[-0.10px]`
- Color: `ink`
- Lines: 2 max, ellipsis overflow

**Price Badge:**
- Background: `surface-soft`
- Rounded: `rounded-pill` (50px)
- Padding: `px-4 py-2`
- Margin: `mt-2`
- Display: inline-block
- Text: `text-[18px] font-[700]`
- Color: `ink`

**States:**
- **Default**: `border-hairline`
- **Hover**: `border-ink/30`, `scale-[1.02]`
- **Active (in cart)**: `border-[3px] border-block-pink`
- **Pressed**: `scale-[0.98]`

#### Product Modal

**Overlay:**
- Background: `overlay-scrim` (rgba(0,0,0,0.60))
- Backdrop: blur-sm
- Position: fixed inset-0, z-50
- Display: flex, items-end (mobile), items-center (desktop)
- Padding: `p-0` mobile, `p-4` desktop

**Container:**
- Background: `canvas`
- Rounded: `rounded-t-[24px]` mobile, `rounded-[24px]` desktop
- Width: 100% mobile, max-w-2xl (672px) desktop
- Max-height: `sm:max-h-[90vh]` (prevents overflow on small screens)
- Overflow: auto

**Product Image:**
- Aspect ratio: square (1:1) optimized
- Width: 100%
- Height: `h-64` (256px) mobile, `sm:h-80` (320px) desktop
- Rounded: `rounded-md` (8px)
- Margin: `m-3` (12px) - reduced padding for more image space
- Object-fit: cover

**Product Info:**
- Padding: `px-4 sm:px-6`

**Product Name:**
- Size: `text-[26px] font-[540] leading-[1.25] tracking-[-0.26px]`
- Color: `ink`
- Line-height: 1.25 (compact)

**Product Description:**
- Size: `text-[18px] font-[320]`
- Color: `ink/60`
- Margin: `mt-1` (4px) - tight spacing

**Product Price:**
- Size: `text-[24px] font-[700]`
- Color: `ink`
- Margin: `mt-2` (8px) - tight spacing

**Qty Controls:**
- Margin: `mt-4` (16px) - reduced from 24px
- Display: flex, items-center, justify-center
- Gap: `gap-4`

**Qty Button (-/+):**
- Size: 64x64px circle
- Background: `surface-soft`
- Rounded: `rounded-full`
- Text: `text-[24px] font-[700]`
- Color: `ink`
- Hover: `bg-hairline`
- Active: `scale-95`

**Qty Display:**
- Size: 80x64px
- Background: `surface-soft`
- Rounded: `rounded-lg` (24px)
- Text: `text-[24px] font-[700]`
- Color: `ink`
- Display: flex, items-center, justify-center

**Add to Cart Button:**
- Margin: p-4 sm:p-6` - reduced from mt-8
- Width: 100%
- Height: 64px
- Background: `ink`
- Color: `on-primary`
- Rounded: `rounded-pill` (50px)
- Text: `text-[20px] font-[480]`
- Hover: `bg-ink/90`
- Active: `scale-[0.98]`

#### Cart Modal

**Overlay:**
- Same as product modal

**Container:**
- Same as product modal
- Max-width: 672px

**Header:**
- Padding: `p-4 border-b border-hairline`
- Title: `text-[26px] font-[540]`
- Close button: 40x40px circle, `surface-soft` bg, X icon, `appetite-orange`

**Cart Items:**
- Padding: `p-4`
- Max-height: 40vh
- Overflow: auto

**Cart Item Row:**
- Height: auto (min 80px)
- Padding: `py-3`
- Border: `hairline` bottom (1px)
- Display: flex, align-center, justify-between
- Gap: `gap-3`

**Item Info (left):**
- Name: `text-[18px] font-[480]`
- Price: `text-[16px] text-ink/60`

**Item Controls (right):**
- Display: flex, align-center, gap-2

**Qty Button (small):**
- Size: 40x40px circle
- Background: `surface-soft`
- Rounded: `rounded-full`
- Text: `text-[18px] font-[700]`
- Hover: `bg-hairline`

**Qty Display:**
- Min-width: 40px
- Text: `text-[18px] font-[700]`
- Text-align: center

**Delete Button:**
- Size: 40x40px circle
- Background: `block-coral`
- Rounded: `rounded-full`
- Icon: trash icon, 20px, `on-primary`
- Hover: `bg-block-coral/80`

**Item Subtotal:**
- Min-width: 100px
- Text: `text-[18px] font-[700]`
- Text-align: right

**Total Section:**
- Padding: `p-4 border-t border-hairline`
- Background: `surface-soft`
- Rounded: `rounded-lg` (24px)
- Margin: `m-4`

**Total Row:**
- Display: flex, justify-between, align-center
- Label: `text-[20px] font-[540]`
- Value: `text-[24px] font-[700]`

**Customer Form:**
- Padding: `p-4`
- Display: flex, flex-col, gap-4

**Form Field:**
- Display: flex, flex-col, gap-2

**Label:**
- Size: `text-[16px] font-[480]`
- Color: `ink`

**Input:**
- Height: 56px (touch target)
- Background: `canvas`
- Border: `hairline` (1px)
- Rounded: `rounded-md` (8px)
- Padding: `px-4`
- Text: `text-[18px] font-[320] text-ink` (forced black for visibility)
- Focus: `ring-2 ring-ink ring-offset-2`
- Note: Use `class:input="text-ink!"` to override Flux default grey text color

**Order Button:**
- Padding: `p-4`
- Width: 100%
- Height: 64px
- Background: `ink`
- Color: `on-primary`
- Rounded: `rounded-pill` (50px)
- Text: `text-[20px] font-[480]`
- Hover: `bg-ink/90`
- Active: `scale-[0.98]`

#### Confirmation Screen

**Container:**
- Background: `block-mint`
- Border: `hairline` (1px)
- Rounded: `rounded-lg` (24px)
- Max-width: `max-w-xl` (576px)
- Padding: `p-8` mobile, `p-12` desktop

**Icon:**
- Size: 80x80px circle
- Background: `appetite-orange/20`
- Icon: checkmark, 40px, `appetite-orange`

**Invoice Display:**
- Background: `canvas`
- Rounded: `rounded-lg` (24px)
- Padding: `px-4 py-4`
- Text: `font-mono text-[24px] font-[700] tracking-wider`
- Margin: `mb-4`

**Total Display:**
- Text: `text-[20px]` for label, `text-[24px] font-[700]` for amount
- Margin: `mb-8`

**Button:**
- Full width
- Height: auto (default)
- Text: `text-[20px] font-[480]`
- Rounded: `rounded-pill` (50px)

#### Welcome Gate (first visit only)

Shown when no `sajian_customer` cookie exists. Data is saved to the cookie; checkout auto-prefills from it.

**Container:**
- Background: `canvas`
- Max-width: `max-w-2xl` (672px)
- Rounded: `rounded-lg` (24px)
- Border: `hairline` (1px)
- Background: `block-mint`
- Padding: `p-8` mobile, `p-12` desktop
- Centered: `flex flex-1 items-center justify-center p-6`

**Logo Icon:**
- 80x80px circle, `appetite-orange/20` background
- Logo image (48px, `rounded-md`) or fallback store initial, `appetite-orange`

**Headline:**
- Text: `text-[26px] font-[540] leading-[1.35] tracking-[-0.26px]`
- Copy: "Selamat Datang!" + short intro in `text-[18px] font-[320] text-ink/60`

**Form Fields:**
- Same as checkout: label `text-[16px] font-[480]`, input `h-[56px] text-[18px] text-ink!`, `gap-4`
- Nama (required), No. HP / WA (required, min 10)

**Button:**
- Full width, `h-[64px]`, `rounded-[50px]!`, `text-[20px] font-[480]`
- Label: "MULAI PESAN"
- Margin: `mt-6`

### Layout Specifications

#### Desktop (≥1024px)
```
┌──────────────────────────────────────────────────────────┐
│ [Logo] [Brand]    [Search max-w-2xl]             [Cart] │ ← Header 80px
├──────────┬───────────────────────────────────────────────┤
│ Category │ [Product] [Product] [Product] [Product]       │
│ 240px    │ [Product] [Product] [Product] [Product]       │ ← Body
│          │                                               │
│ [Image]  │                                               │
│ [Name]   │                                               │
│          │                                               │
│ [Image]  │                                               │
│ [Name]   │                                               │
└──────────┴───────────────────────────────────────────────┘
```

#### Tablet (768px - 1023px)
```
┌────────────────────────────────────────────┐
│ [Logo] [Brand]   [Search max-w-2xl] [Cart] │ ← Header 80px
├──────────┬─────────────────────────────────┤
│ Category │ [Product] [Product] [Product]   │
│ 200px    │ [Product] [Product] [Product]   │ ← Body
│          │                                 │
│ [Image]  │                                 │
│ [Name]   │                                 │
└──────────┴─────────────────────────────────┘
```

#### Mobile (< 768px)
```
┌────────────────────────┐
│ [Logo] [Brand]  [Cart] │ ← Header 72px
│ [Search full-width]    │
├────────────────────────┤
│ [Cat1] [Cat2] [Cat3] → │ ← Horizontal scroll
├────────────────────────┤
│ [Product] [Product]    │ ← Body
│ [Product] [Product]    │
│ [Product] [Product]    │
└────────────────────────┘
```

### Spacing Rules

**Base Unit:** 8px

**Component Spacing:**
- **Header padding**: `px-4` mobile, `px-6` desktop (16px / 24px)
- **Section gaps**: `gap-6` (24px)
- **Card padding**: `p-4` (16px)
- **Modal padding**: `p-4` mobile, `p-6` desktop (16px / 24px)
- **Button padding**: `px-6 py-4` (24px / 16px)
- **Input padding**: `px-4 py-3` (16px / 12px)
- **Grid gap**: `gap-4` (16px)

**Touch Target Minimum:** 56px height (64px preferred for primary actions)

### Responsive Behavior

**Breakpoints:**
- Mobile: < 768px
- Tablet: 768px - 1023px
- Desktop: ≥ 1024px

**Mobile Adaptations:**
- Header height: 72px (vs 80px desktop)
- Search: full-width below header (vs centered in header)
- Categories: horizontal scroll bar (vs sidebar)
- Product grid: 2 columns (vs 3-4 columns)
- Modals: bottom sheet style (vs centered)
- Touch targets: 56px minimum

**Tablet Adaptations:**
- Category sidebar: 200px width (vs 240px desktop)
- Product grid: 3 columns
- Touch targets: 56px minimum

**Desktop:**
- Category sidebar: 240px width
- Product grid: 4 columns
- Touch targets: 56px minimum

### Accessibility

**Contrast Ratios:**
- Text on canvas: 21:1 (black on white) - AAA
- Text on surface-soft: 17:1 - AAA
- Text on block-lime: 12:1 - AAA
- Text on block-coral: 8:1 - AA
- On-primary on ink: 21:1 - AAA

**Focus States:**
- All interactive elements: `ring-2 ring-ink ring-offset-2 ring-offset-canvas`
- Minimum 2px offset for visibility
- Applied to: buttons, inputs, cards, links

**Touch Targets:**
- Minimum: 56px height (WCAG 2.5.5 AAA)
- Preferred: 64px for primary actions
- Applied to: all buttons, inputs, category items

**Font Sizes:**
- Minimum body: 18px (vs 16px standard)
- Interactive text: 20px+
- Headlines: 24px+
- Applied for: elderly readability

**Keyboard Navigation:**
- All interactive elements focusable
- Tab order: logical flow (header → categories → products → cart)
- Enter/Space: activate buttons
- Escape: close modals

**Screen Reader:**
- All icon buttons: `aria-label` (e.g., "Close", "Add to cart", "Delete item")
- Product cards: `role="button"` with descriptive label
- Modals: `role="dialog"` with `aria-labelledby`
- Cart badge: `aria-label="Cart items count"`

### No Theme Switching

**Rules:**
- No `dark:` classes used anywhere
- No theme toggle functionality
- No CSS custom properties for theme switching
- All colors are static Tailwind tokens
- Consistent light theme only

**Rationale:**
- Kiosk devices typically have fixed lighting
- Simplifies implementation
- Reduces cognitive load
- Ensures consistency across all devices
- Better for elderly users (no confusion)

### Animation & Transitions

**Transition Timing:**
- All: `transition-all duration-150 ease-in-out`
- Scale: `transition-transform duration-150`
- Colors: `transition-colors duration-150`

**Hover Effects:**
- Cards: `scale-[1.02]` + border color change
- Buttons: `bg` opacity change
- Category items: `bg-surface-soft`

**Active/Pressed Effects:**
- Cards: `scale-[0.98]`
- Buttons: `scale-[0.98]`
- Provides tactile feedback

**Modal Transitions:**
- Fade in: overlay opacity 0 → 1
- Slide up: mobile modals from bottom
- Scale: desktop modals from 95% → 100%

### Performance Considerations

**Image Loading:**
- Product images: `loading="lazy"`
- Category images: `loading="eager"` (visible on load)
- Aspect ratios defined to prevent layout shift

**Scroll Performance:**
- Category sidebar: `overflow-y-auto` with `will-change: scroll-position`
- Mobile category bar: `overflow-x-auto` with `-webkit-overflow-scrolling: touch`
- Product grid: CSS Grid (hardware accelerated)

**Touch Performance:**
- `touch-action: manipulation` on interactive elements
- Prevents double-tap zoom delay
- 300ms click delay eliminated

### Browser Support

**Minimum Requirements:**
- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+

**Features Used:**
- CSS Grid
- Flexbox
- CSS Custom Properties (Tailwind tokens)
- Modern JavaScript (Livewire)
- No polyfills required

### Testing Checklist

- [ ] Category filter works instantly
- [ ] Search filters products in real-time
- [ ] Product modal opens/closes smoothly
- [ ] Qty controls work, price auto-calculates
- [ ] Add to cart shows active style on product card
- [ ] Cart modal opens from header button
- [ ] Cart items can be increased/decreased/deleted
- [ ] Customer form validates (name + phone required)
- [ ] Order submission creates Order + OrderDetails
- [ ] Stock decrements correctly
- [ ] Confirmation screen shows invoice
- [ ] Touch targets are 56px+ throughout
- [ ] Text is 18px+ body, 20px+ interactive
- [ ] Responsive on mobile/tablet/desktop
- [ ] No dark mode classes present
- [ ] Focus states visible on all interactive elements
- [ ] Keyboard navigation works
- [ ] Screen reader labels present
- [ ] Images lazy load correctly
- [ ] Modals trap focus correctly
- [ ] Escape key closes modals

## Changelog

### 2026-08-06
- **Public tracker form resized**: `/order/status` invoice + phone inputs match the kiosk standard (`h-[56px]`, `text-[18px]`, `text-ink!`); Cek Status button now `h-[64px] w-full rounded-[50px]! text-[20px] font-[480]` — identical to Profil Saya / Keranjang forms.
- **Profil Saya modal width fix**: Container widened from `max-w-md` to `max-w-2xl` (672px) to match the cart/product modals and stop content rendering too small.
- **User Profile Button + Modal**: Added a person-circle icon button (leftmost of the right cluster) opening a "Profil Saya" modal to view/edit session name + phone and save to the `sajian_customer` cookie.
- **Header layout fix**: Track-order + cart buttons grouped tightly at the right edge (`flex shrink-0 gap-3 md:gap-4`); search bar fills remaining header space (removed the `max-w-2xl` cap).
- **Track Order Button**: Added a clipboard-check icon button (56x56px circle, `appetite-orange`) beside the cart button in the header, linking to `/order/status`. Order-status page also gained a "Kembali ke Menu" pill linking back to the homepage.
- **Welcome Gate width fix**: Container widened from `max-w-xl` (576px) to `max-w-2xl` (672px) to match the confirmation screen and stop content rendering too small/cramped.
- **Welcome Gate**: First-visit screen collects name + phone (required) before entering the menu; saved to a 7-day `sajian_customer` cookie. Returning visitors skip the gate; checkout auto-prefills from the cookie.
- **Cookie cart**: Cart persisted to `sajian_cart` cookie (7 days), rehydrated from DB on load (stale/out-of-stock items dropped, qty clamped to stock).

### 2026-07-08
- **Initial Release**: Kiosk-style self-order interface
  - Large touch targets (56px minimum, 64px preferred)
  - Category sidebar with vertical layout (image top, name bottom)
  - Product grid with cart indicators (3px pink border, top-right badge)
  - Appetite orange color scheme (#e85d2f) for icons and accents
  - Case-insensitive search using `LOWER(name) LIKE`
  - Cart modal with inline checkout form
  - Black input text (using `class:input="text-ink!"` to override Flux defaults)
  - Confirmation screen with appetite orange checkmark
  - Responsive: 2 cols (mobile) → 3 cols (tablet) → 4 cols (desktop)
  - No dark mode (consistent light theme only)
  - 30 automated tests (87 assertions)

- **Product Modal Optimization**: Better layout for square images
  - Increased image height: `h-64 sm:h-80` (256px/320px) for square product images
  - Reduced image wrapper padding: `p-3` for more image space
  - Compact product info: tighter line-height (1.25) and margins (mt-1, mt-2)
  - Reduced spacing: qty controls mt-4, button mt-4 (from mt-6, mt-8)
  - Added `sm:max-h-[90vh]` to prevent modal overflow on small screens
