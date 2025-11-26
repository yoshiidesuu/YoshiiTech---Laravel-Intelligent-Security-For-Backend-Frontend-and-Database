# Timezone Configuration - Asia/Manila (UTC+8)

This document outlines the complete timezone configuration for the entire stack.

## Configuration Overview

All times across the application are now set to **Asia/Manila (UTC+8:00)** timezone:

### 1. Laravel Backend (config/app.php)
```php
'timezone' => 'Asia/Manila',
```

### 2. Environment Variables (.env)
```properties
APP_TIMEZONE=Asia/Manila
```

### 3. MySQL Database (config/database.php)
```php
'timezone' => '+08:00',
'options' => [
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone='+08:00'",
]
```

### 4. React Frontend
- Uses **day.js** with timezone plugin
- Located at: `resources/js/utils/timezone.ts`
- Default timezone: `Asia/Manila`

## Usage

### Backend (Laravel)
```php
// PHP will automatically use Asia/Manila for:
- date() function
- Carbon timestamps
- Database timestamps (created_at, updated_at)
- Log timestamps
```

### Frontend (React)
```typescript
import { 
    getCurrentTime, 
    formatDateTime, 
    convertToManilaTime, 
    formatManilaDate,
    getTimezoneInfo 
} from '@/utils/timezone';

// Get current time in Manila
const now = getCurrentTime();

// Format a specific date
const formatted = formatDateTime(new Date(), 'YYYY-MM-DD HH:mm:ss');

// Convert UTC to Manila time
const manilaTime = convertToManilaTime('2025-11-26T00:00:00Z');

// Get formatted readable date
const readable = formatManilaDate();

// Get timezone information
const info = getTimezoneInfo();
```

## Database

### Initial Setup
When migrations run, the database connection is set to use UTC+8 (`+08:00`) offset for Manila timezone.

### Verifying Database Timezone
```sql
-- Check current database time_zone setting
SELECT @@time_zone;

-- If needed, manually set for session
SET time_zone = '+08:00';
```

## Important Notes

1. **Server is UTC**: Even if your server clock is set to UTC, the application will work correctly and display times in Asia/Manila timezone.

2. **Timestamps**: All Laravel timestamps (created_at, updated_at) will be stored and displayed in Asia/Manila timezone.

3. **API Responses**: All API responses with timestamps will include the Manila timezone offset.

4. **Front-end Display**: The React frontend displays a live clock showing the current time in Asia/Manila.

## Testing

To verify timezone is working correctly:

1. **Backend**: Run PHP artisan command to check:
   ```bash
   php artisan tinker
   >>> now()
   ```

2. **Database**: Check a record's timestamp:
   ```sql
   SELECT created_at FROM users LIMIT 1;
   ```

3. **Frontend**: Check the live clock display on the home page showing Asia/Manila time.

All three should display the same Manila time (UTC+8).
