import { hash as argon2Hash } from 'argon2-browser';

/**
 * Hash a password using Argon2ID algorithm (browser-safe version)
 * 
 * IMPORTANT: This should only be used for client-side validation.
 * The actual password hashing for storage should ALWAYS happen on the backend
 * using PHP's hash() function with argon2id algorithm.
 */
export const hashPasswordArgon2 = async (password: string): Promise<string> => {
    try {
        const result = await argon2Hash({
            pass: password,
            salt: new Uint8Array(16),
            time: 2,
            mem: 19,
            parallelism: 1,
            hashLen: 32,
            type: 2, // Argon2ID
        });

        return result.encoded;
    } catch (error) {
        console.error('Error hashing password:', error);
        throw new Error('Failed to hash password');
    }
};

/**
 * Verify a password against an Argon2ID hash
 * 
 * WARNING: This is for client-side demonstration only.
 * Always verify passwords on the backend!
 */
export const verifyPasswordArgon2 = async (password: string, hashValue: string): Promise<boolean> => {
    try {
        const result = await argon2Hash({
            pass: password,
            salt: new Uint8Array(16),
            time: 2,
            mem: 19,
            parallelism: 1,
            hashLen: 32,
            type: 2, // Argon2ID
        });

        return result.encoded === hashValue;
    } catch (error) {
        console.error('Error verifying password:', error);
        return false;
    }
};

/**
 * Get password strength indicator
 */
export const getPasswordStrength = (password: string): {
    score: number;
    level: 'weak' | 'fair' | 'good' | 'strong';
    message: string;
} => {
    let score = 0;
    let message = '';

    if (password.length >= 8) score++;
    if (password.length >= 12) score++;
    if (password.length >= 16) score++;

    if (/[a-z]/.test(password)) score++;
    if (/[A-Z]/.test(password)) score++;
    if (/[0-9]/.test(password)) score++;
    if (/[^a-zA-Z0-9]/.test(password)) score++;

    let level: 'weak' | 'fair' | 'good' | 'strong' = 'weak';
    if (score <= 2) {
        level = 'weak';
        message = 'Password is too weak. Use at least 8 characters with uppercase, lowercase, numbers, and symbols.';
    } else if (score <= 4) {
        level = 'fair';
        message = 'Password is fair. Consider adding more variety.';
    } else if (score <= 6) {
        level = 'good';
        message = 'Password is good.';
    } else {
        level = 'strong';
        message = 'Password is strong.';
    }

    return { score: Math.min(score, 7), level, message };
};

export default {
    hashPasswordArgon2,
    verifyPasswordArgon2,
    getPasswordStrength,
};
