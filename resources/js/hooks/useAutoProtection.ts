import { useEffect, useCallback, useState } from 'react';
import { detectSecurityThreats, sanitizeInput, getCsrfToken } from '@/utils/security';

/**
 * React Hook for Automatic Security Protection
 * 
 * Provides automatic protection against:
 * - XSS attacks
 * - CSRF attacks
 * - Input injection
 * - DOM-based vulnerabilities
 * - Unsafe API calls
 * 
 * Usage:
 * const { isProtected, blockThreats, secureData } = useAutoProtection();
 */
export const useAutoProtection = () => {
  const [isProtected] = useState(true);
  const [threats, setThreats] = useState<any[]>([]);

  // Auto-sanitize and validate all inputs
  const secureData = useCallback((data: any) => {
    if (typeof data === 'string') {
      return sanitizeInput(data);
    }

    if (typeof data === 'object' && data !== null) {
      const secured: any = {};
      for (const [key, value] of Object.entries(data)) {
        if (typeof value === 'string') {
          secured[key] = sanitizeInput(value as string);
        } else {
          secured[key] = value;
        }
      }
      return secured;
    }

    return data;
  }, []);

  // Block threats and log them
  const blockThreats = useCallback((input: string, context = 'user_input'): boolean => {
    const detectedThreats = detectSecurityThreats(input);

    if (detectedThreats.length > 0) {
      setThreats(detectedThreats);
      console.error(`[SECURITY] Threats detected in ${context}:`, detectedThreats);

      // Log to server
      logSecurityEventToServer(context, detectedThreats);

      return false; // Block the input
    }

    setThreats([]);
    return true; // Allow the input
  }, []);

  // Auto-inject CSRF token to all forms
  useEffect(() => {
    const injectCsrfTokens = () => {
      const forms = document.querySelectorAll('form');
      const csrfToken = getCsrfToken();

      forms.forEach((form) => {
        // Check if CSRF token already exists
        if (!form.querySelector('input[name="_token"]')) {
          const tokenInput = document.createElement('input');
          tokenInput.type = 'hidden';
          tokenInput.name = '_token';
          tokenInput.value = csrfToken;
          form.prepend(tokenInput);
        }
      });
    };

    injectCsrfTokens();

    // Watch for dynamically added forms
    const observer = new MutationObserver(injectCsrfTokens);
    observer.observe(document.body, {
      childList: true,
      subtree: true,
    });

    return () => observer.disconnect();
  }, []);

  // Auto-sanitize all form submissions
  useEffect(() => {
    const handleFormSubmit = (e: Event) => {
      const form = e.target as HTMLFormElement;
      const formData = new FormData(form);
      const entries = Array.from(formData.entries());

      for (const [key, value] of entries) {
        if (typeof value === 'string') {
          // Check for threats
          if (!blockThreats(value, `form_field:${key}`)) {
            e.preventDefault();
            e.stopPropagation();
            return;
          }

          // Sanitize the value
          const sanitized = sanitizeInput(value);
          const element = form.elements.namedItem(key);
          if (element && element instanceof HTMLInputElement) {
            element.value = sanitized;
          }
        }
      }
    };

    document.addEventListener('submit', handleFormSubmit, true);
    return () => document.removeEventListener('submit', handleFormSubmit, true);
  }, [blockThreats]);

  // Monitor for DOM-based XSS attempts
  useEffect(() => {
    const observer = new MutationObserver((mutations) => {
      mutations.forEach((mutation) => {
        if (mutation.type === 'childList') {
          mutation.addedNodes.forEach((node) => {
            if (node.nodeType === 1) { // Element node
              const element = node as HTMLElement;
              const innerHtml = element.innerHTML;

              if (innerHtml && detectSecurityThreats(innerHtml).length > 0) {
                console.error('[SECURITY] XSS attempt detected in DOM:', element);
                element.remove();
              }
            }
          });
        }
      });
    });

    observer.observe(document.body, {
      childList: true,
      subtree: true,
      characterData: false,
    });

    return () => observer.disconnect();
  }, []);

  // Monitor for unsafe API calls (Content Security Policy violations)
  useEffect(() => {
    const handleSecurityPolicyViolation = (event: any) => {
      console.error('[SECURITY] CSP Violation:', {
        blockedURI: event.blockedURI,
        violatedDirective: event.violatedDirective,
        originalPolicy: event.originalPolicy,
      });

      logSecurityEventToServer('csp_violation', {
        blockedURI: event.blockedURI,
        violatedDirective: event.violatedDirective,
      });
    };

    window.addEventListener('securitypolicyviolation', handleSecurityPolicyViolation);

    return () => {
      window.removeEventListener('securitypolicyviolation', handleSecurityPolicyViolation);
    };
  }, []);

  return {
    isProtected,
    threats,
    blockThreats,
    secureData,
  };
};

/**
 * Hook for secure API requests with automatic threat detection
 */
export const useSecureApi = () => {
  const { blockThreats } = useAutoProtection();

  const secureFetch = useCallback(
    async (url: string, options: RequestInit = {}) => {
      // Check URL for threats
      if (!blockThreats(url, 'api_url')) {
        throw new Error('API URL contains potential security threats');
      }

      // Add CSRF token to requests
      const headers = new Headers(options.headers);
      const csrfToken = getCsrfToken();
      if (csrfToken) {
        headers.set('X-CSRF-Token', csrfToken);
      }

      // Sanitize request body
      let body = options.body;
      if (typeof body === 'string') {
        const threats = detectSecurityThreats(body);
        if (threats.length > 0) {
          console.warn('[SECURITY] Request body contains suspicious patterns');
          // Log but allow (sanitization is done server-side)
        }
      }

      try {
        const response = await fetch(url, {
          ...options,
          headers,
        });

        // Log security event
        if (!response.ok) {
          logSecurityEventToServer('api_error', {
            url,
            status: response.status,
            statusText: response.statusText,
          });
        }

        return response;
      } catch (error) {
        logSecurityEventToServer('api_request_failed', {
          url,
          error: String(error),
        });
        throw error;
      }
    },
    [blockThreats]
  );

  return { secureFetch };
};

/**
 * Log security events to backend
 */
async function logSecurityEventToServer(eventType: string, details: any) {
  try {
    await fetch('/api/security-log', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': getCsrfToken(),
      },
      body: JSON.stringify({
        event_type: eventType,
        details,
        timestamp: new Date().toISOString(),
        url: window.location.href,
        user_agent: navigator.userAgent,
      }),
    });
  } catch (error) {
    console.error('[SECURITY] Failed to log security event:', error);
  }
}
