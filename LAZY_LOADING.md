# Lazy Loading Implementation Guide

## Overview
This application implements Inertia.js lazy loading to improve initial page load performance by deferring expensive data operations until after the initial page render.

## Architecture

### Backend (Laravel)
- **Controller Helper**: Base Controller includes `lazyLoad()` method
- **Lazy Props Detection**: Checks for `X-Inertia-Lazy-Load` header
- **Data Separation**: Expensive operations wrapped in lazy callbacks

### Frontend (Vue.js)
- **Composable**: `useLazyLoad()` provides reusable lazy loading logic
- **Automatic Loading**: Triggers lazy data fetch on component mount
- **Loading States**: Built-in loading indicators

## Usage

### Backend Implementation

#### In Controllers
```php
public function create(): Response
{
    return Inertia::render('shipments/Create', array_merge(
        $this->lazyLoad(fn () => $this->service->getFormData(), 'formData'),
        [
            'defaultAWB' => Shipment::generateUniqueAWB(),
            'defaultShippingDate' => now()->format('Y-m-d'),
        ]
    ));
}
```

#### Lazy Load Helper Method
```php
protected function lazyLoad(callable $callback, string $key = 'data'): array
{
    if (request()->header('X-Inertia-Lazy-Load')) {
        return Inertia::lazy($callback());
    }

    return [$key => $callback()];
}
```

### Frontend Implementation

#### Using the Composable
```typescript
import { useLazyLoad } from '@/composables/useLazyLoad';

// In your component setup
const { isLoading } = useLazyLoad('formData');
```

#### Template Implementation
```vue
<template>
  <div>
    <div v-if="isLoading" class="loading-indicator">
      Loading form data...
    </div>

    <div v-else>
      <!-- Your form content here -->
      <Select v-model="form.status">
        <SelectItem v-for="status in statuses" :key="status" :value="status">
          {{ status }}
        </SelectItem>
      </Select>
    </div>
  </div>
</template>
```

## How It Works

1. **Initial Page Load**
   - Controller renders page with essential data only
   - Lazy props marked with `Inertia::lazy()`
   - Page loads immediately with minimal data

2. **Lazy Request**
   - Vue component mounts and detects missing lazy props
   - Inertia sends lazy request with `X-Inertia-Lazy-Load` header
   - Controller executes lazy callback and returns partial data

3. **Data Update**
   - Frontend receives lazy data and updates component
   - Loading state cleared
   - User can now interact with fully loaded form

## Benefits

### Performance
- **Faster Initial Load**: Critical data loads immediately
- **Reduced Server Load**: Expensive queries only run when needed
- **Better UX**: Users see page faster, data loads progressively

### User Experience
- **Perceived Speed**: Page appears instantly
- **Progressive Enhancement**: Features load as needed
- **Loading Feedback**: Clear indicators during data fetch

## Best Practices

### When to Use Lazy Loading
- **Large Dropdowns**: Customer/item lists with many options
- **Complex Forms**: Forms with multiple related data sets
- **Optional Data**: Data that might not be needed immediately
- **Heavy Computations**: Resource-intensive operations

### When NOT to Use
- **Critical Data**: Data needed for immediate display
- **Small Datasets**: Data that loads quickly anyway
- **Security-sensitive**: Authorization checks should run immediately

### Performance Tips
1. **Group Related Data**: Load multiple related fields in one lazy prop
2. **Cache When Possible**: Use repository caching for frequently accessed data
3. **Optimize Queries**: Always select specific columns in lazy callbacks
4. **Set Timeouts**: Consider timeout limits for lazy operations

## Examples

### Shipment Create Page
```php
// Controller
public function create(): Response
{
    return Inertia::render('shipments/Create', array_merge(
        $this->lazyLoad(fn () => $this->service->getFormData(), 'formData'),
        ['defaultAWB' => Shipment::generateUniqueAWB()]
    ));
}
```

```typescript
// Vue Component
const { isLoading } = useLazyLoad('formData');

const formData = computed(() => page.props.formData);
const items = computed(() => formData.value?.items || []);
const statuses = computed(() => formData.value?.statuses || []);
```

### Address Form
```php
// Controller
public function create(): Response
{
    return Inertia::render('addresses/Create', $this->lazyLoad(
        fn () => ['customers' => $this->service->getCustomerOptions()]
    ));
}
```

```typescript
// Vue Component
const { isLoading } = useLazyLoad('data');
const customers = computed(() => page.props.data?.customers || []);
```

## Troubleshooting

### Data Not Loading
- Check if prop name matches between backend and frontend
- Verify `X-Inertia-Lazy-Load` header is being sent
- Check browser console for errors

### Loading State Issues
- Ensure loading state is properly initialized
- Check that `onFinish` callback is being called
- Verify composable is properly imported

### Performance Problems
- Profile database queries in lazy callbacks
- Consider adding caching to repository methods
- Check for N+1 query problems