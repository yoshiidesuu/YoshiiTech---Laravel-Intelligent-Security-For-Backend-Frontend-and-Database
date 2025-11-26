import dayjs from 'dayjs';
import utc from 'dayjs/plugin/utc';
import timezone from 'dayjs/plugin/timezone';

// Extend dayjs with UTC and timezone support
dayjs.extend(utc);
dayjs.extend(timezone);

// Set default timezone to Asia/Manila
const DEFAULT_TIMEZONE = 'Asia/Manila';

/**
 * Get current time in Asia/Manila timezone
 */
export const getCurrentTime = () => {
    return dayjs().tz(DEFAULT_TIMEZONE);
};

/**
 * Format a date/time in Asia/Manila timezone
 */
export const formatDateTime = (date: any = new Date(), format: string = 'YYYY-MM-DD HH:mm:ss') => {
    return dayjs(date).tz(DEFAULT_TIMEZONE).format(format);
};

/**
 * Convert UTC time to Asia/Manila timezone
 */
export const convertToManilaTime = (utcDate: any) => {
    return dayjs.utc(utcDate).tz(DEFAULT_TIMEZONE);
};

/**
 * Format as readable string in Manila timezone
 */
export const formatManilaDate = (date: any = new Date()) => {
    return dayjs(date).tz(DEFAULT_TIMEZONE).format('MMMM DD, YYYY HH:mm:ss A');
};

/**
 * Get timezone info
 */
export const getTimezoneInfo = () => {
    const now = dayjs().tz(DEFAULT_TIMEZONE);
    return {
        timezone: DEFAULT_TIMEZONE,
        currentTime: now.format('YYYY-MM-DD HH:mm:ss'),
        utcOffset: now.format('Z'),
    };
};

export default dayjs;
