# Koudjou Platform - Unified CSS & Animations Guide

## Overview

The platform now uses a **Unified CSS Framework** (`unified.css`) that consolidates all styling and animations across all pages. This ensures consistency, reduces file bloat, and provides a comprehensive, highly animated, and professional design system.

## CSS Files Structure

### Primary Files:
- **`unified.css`** - Main unified stylesheet containing:
  - CSS Variables (colors, spacing, sizing, transitions)
  - Global styles and typography
  - Button styles (7+ variants)
  - Form elements with validation states
  - Card components with hover effects
  - Responsive layout utilities
  - 15+ built-in animations
  - Modal, table, and navigation styles
  - Comprehensive utility classes

- **`animations.css`** - Enhanced animations library imported by unified.css:
  - Entrance animations (slide, fade, zoom)
  - Staggered animations for lists
  - Button and hover effects
  - Form animations
  - Loading states and spinners
  - Notification animations
  - Modal animations
  - Text glow and shimmer effects
  - Background and parallax effects
  - Responsive motion preferences

### Legacy Files (Kept for compatibility):
- `main.css` - Original main styles
- `modern-animated.css` - Modern theme
- `auth.css` - Auth-specific styles
- `dashboard.css` - Dashboard styles
- Other theme-specific CSS files

## CSS Variables

All colors, spacing, and transitions are defined as CSS variables in `:root`:

```css
:root {
  /* Colors */
  --primary: #6B47B5;
  --secondary: #5A67D8;
  --accent: #FF6B6B;
  --success: #48BB78;
  --danger: #F56565;
  
  /* Spacing */
  --space-sm: 0.5rem;
  --space-md: 1rem;
  --space-lg: 1.5rem;
  --space-xl: 2rem;
  
  /* Transitions */
  --transition: 0.3s cubic-bezier(0.4, 0.2, 0.6, 1);
  --transition-fast: 0.15s ease;
  --transition-slow: 0.5s ease;
}
```

## Component Classes

### Buttons
```html
<!-- Primary gradient button -->
<button class="btn btn-primary">Primary</button>

<!-- Secondary button -->
<button class="btn btn-secondary">Secondary</button>

<!-- Success button -->
<button class="btn btn-success">Success</button>

<!-- Danger button -->
<button class="btn btn-danger">Delete</button>

<!-- Outline button -->
<button class="btn btn-outline">Outline</button>

<!-- Light button -->
<button class="btn btn-light">Light</button>

<!-- Size variants -->
<button class="btn btn-sm">Small</button>
<button class="btn btn-lg">Large</button>
<button class="btn btn-block">Full Width</button>
```

### Cards
```html
<div class="card">
  <div class="card-header">
    <h3>Card Title</h3>
  </div>
  <div class="card-body">
    <!-- Content -->
  </div>
  <div class="card-footer">
    <!-- Footer -->
  </div>
</div>

<!-- Dark card -->
<div class="card card-dark">...</div>
```

### Badges
```html
<span class="badge badge-primary">Primary</span>
<span class="badge badge-success">Success</span>
<span class="badge badge-danger">Danger</span>
<span class="badge badge-outline">Outline</span>
```

### Alerts
```html
<div class="alert alert-success">
  <i class="fas fa-check-circle"></i>
  Success message here!
</div>

<div class="alert alert-danger">
  <i class="fas fa-exclamation-circle"></i>
  Error message here!
</div>
```

### Forms
```html
<div class="form-group">
  <label for="email">Email Address</label>
  <input type="email" id="email" placeholder="Enter email" required>
  <small class="form-helper">We'll never share your email</small>
</div>

<!-- With validation -->
<input class="is-valid" type="text" value="Valid">
<input class="is-invalid" type="text">
<small class="form-error">This field is required</small>
```

### Animations

#### Built-in Animations
- `float` - Floating effect
- `pulse` - Pulsing opacity
- `glow` - Glowing effect
- `bounce` - Bouncing motion
- `slide-in-left` / `slide-in-right` / `slide-in-up` / `slide-in-down`
- `fade-in` - Fade in effect
- `zoom-in` - Zoom entrance
- `rotate` / `spin` - Rotation effects
- `shake` / `wiggle` - Shaking motions
- `scale-pulse` - Scale pulsing
- `typing` - Typewriter effect

#### Using Animations
```html
<!-- Apply single animation -->
<div class="float">This floats</div>

<!-- Stagger children animations -->
<div class="stagger-children">
  <div class="list-item">Item 1</div>
  <div class="list-item">Item 2</div>
  <div class="list-item">Item 3</div>
</div>

<!-- Hover lift effect -->
<div class="card hover-lift">Hover me!</div>

<!-- Text glow -->
<h1 class="text-glow">Glowing Title</h1>
```

## Layout Utilities

### Grid
```html
<!-- 2-column responsive grid -->
<div class="grid grid-2">
  <div class="card">Item 1</div>
  <div class="card">Item 2</div>
</div>

<!-- 3-column grid -->
<div class="grid grid-3">...</div>

<!-- 4-column grid -->
<div class="grid grid-4">...</div>
```

### Flexbox
```html
<!-- Centered flex -->
<div class="flex flex-center">
  <i class="fas fa-check"></i>
  <span>Centered Content</span>
</div>

<!-- Space between -->
<div class="flex flex-between">
  <span>Left</span>
  <span>Right</span>
</div>
```

### Containers
```html
<div class="container">Full width max 1200px</div>
<div class="container-lg">Max 1400px</div>
<div class="container-sm">Max 900px</div>
<div class="container-xs">Max 600px</div>
```

## Typography

```html
<h1>Heading 1</h1>
<h2>Heading 2</h2>
<h3>Heading 3</h3>
<h4>Heading 4</h4>
<h5>Heading 5</h5>
<h6>Heading 6</h6>

<p class="text-muted">Muted text</p>
<p class="text-primary">Primary colored text</p>
<p class="text-center">Centered text</p>

<span class="font-bold">Bold text</span>
<span class="font-light">Light text</span>
```

## Responsive Design

All components are mobile-first and responsive:

```css
/* Mobile first by default */

/* Tablet and up */
@media (min-width: 768px) {
  /* Changes for tablet and larger */
}

/* Desktop and up */
@media (min-width: 1024px) {
  /* Changes for desktop and larger */
}
```

## Color System

### Primary Colors
- `--primary: #6B47B5` - Main brand color
- `--primary-light: #7C5AC2` - Lighter variant
- `--primary-dark: #5A3FA0` - Darker variant

### Status Colors
- `--success: #48BB78` - Green for success
- `--warning: #ED8936` - Orange for warnings
- `--danger: #F56565` - Red for errors
- `--info: #3182CE` - Blue for info

### Neutral Colors
- `--text-dark: #1A202C` - Main text
- `--text-light: #718096` - Secondary text
- `--text-gray: #4A5568` - Muted text
- `--bg-white: #FFFFFF` - White background
- `--bg-gray: #F7FAFC` - Light gray background
- `--border-light: #E2E8F0` - Light borders

## Utility Classes

### Spacing
```html
<div class="m-0">No margin</div>
<div class="m-1">Small margin</div>
<div class="m-2">Medium margin</div>
<div class="p-3">Large padding</div>
<div class="p-4">Extra large padding</div>
```

### Text
```html
<p class="text-uppercase">UPPERCASE</p>
<p class="text-lowercase">lowercase</p>
<p class="text-capitalize">Capitalize</p>
<p class="text-center">Centered</p>
<p class="text-right">Right aligned</p>
```

### Visibility
```html
<div class="hidden">Hidden by default</div>
<div class="visible">Visible</div>
```

### Effects
```html
<div class="rounded">Slightly rounded</div>
<div class="rounded-lg">More rounded</div>
<div class="rounded-full">Circular</div>
<div class="shadow">Box shadow</div>
<div class="shadow-lg">Large shadow</div>
```

## Dark Mode

The framework supports dark mode:

```css
body.dark-mode {
  background-color: var(--bg);
  color: var(--text);
}
```

## Sections

```html
<!-- Light section -->
<section class="light">
  <div class="container">
    <!-- Content -->
  </div>
</section>

<!-- Dark section -->
<section class="dark">
  <div class="container">
    <!-- Content -->
  </div>
</section>

<!-- Hero section -->
<section class="hero">
  <div class="container">
    <!-- Large content -->
  </div>
</section>
```

## JavaScript Integration

### Adding animations dynamically
```javascript
// Add animation to element
element.classList.add('fade-in');

// Trigger animation on scroll
document.addEventListener('scroll', () => {
  element.classList.add('slide-in-up');
});

// Remove animation after completion
element.addEventListener('animationend', () => {
  element.classList.remove('fade-in');
});
```

## Browser Support

- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+
- Mobile browsers (iOS Safari 14+, Chrome Mobile)

## Performance Notes

1. **CSS Variables** - Reduces bundle size by allowing dynamic theming
2. **Hardware Acceleration** - Uses `transform` and `opacity` for smooth animations
3. **Staggered Animations** - Uses CSS delays to prevent jank
4. **Reduced Motion** - Respects `prefers-reduced-motion` for accessibility

## Migration from Legacy CSS

### Old CSS Files
The following files are no longer required but kept for compatibility:
- `main.css`
- `modern-animated.css`
- `auth.css`
- `dashboard.css`
- `forum.css`
- `messages.css`
- `papers.css`
- `profile.css`
- `quizzes.css`

### New Approach
All pages now use only:
```html
<link rel="stylesheet" href="path/to/assets/css/unified.css">
```

This single import includes:
- All base styles
- All animations
- All responsive breakpoints
- All component variations

## Customization

To customize colors, modify the CSS variables:

```css
:root {
  --primary: #YOUR_COLOR;
  --success: #YOUR_COLOR;
  /* etc */
}
```

All components will automatically update.

## Support

For questions or issues with the CSS framework:
1. Check the CSS variables in `:root`
2. Ensure proper class names are applied
3. Check browser console for CSS errors
4. Verify file paths for imports
5. Test in different browsers

## Conclusion

The unified CSS framework provides:
✅ Consistent styling across all pages
✅ 15+ built-in animations
✅ Fully responsive design
✅ Accessibility support (reduced motion)
✅ Dark mode ready
✅ Customizable color system
✅ Small file size with high functionality
✅ Professional, modern appearance

Enjoy building with Koudjou Platform!
