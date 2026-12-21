import axios from 'axios';
import { Capacitor } from '@capacitor/core';

// Live production cloud API endpoint
export const LIVE_API_URL = 'https://aajivika.sakhicredit.com/api/v1';

// Candidate endpoints for local development, physical device testing, and cloud
export const CANDIDATE_API_URLS = [
  'https://aajivika.sakhicredit.com/api/v1', // Live production cloud host (Primary)
  'http://10.0.2.2:8000/api/v1',              // Android Emulator host alias
  'http://192.168.29.104:8000/api/v1',        // Host PC LAN Wi-Fi IP for physical devices
  'http://127.0.0.1:8000/api/v1',             // Web browser local host
];

export const getBaseUrl = (): string => {
  // 1. User/dev configured working URL
  const saved = localStorage.getItem('sakhisevak_working_api_url');
  if (saved && !saved.includes('10.0.2.2')) {
    return saved;
  }
  if (saved && saved.includes('10.0.2.2')) {
    localStorage.removeItem('sakhisevak_working_api_url');
  }

  // 2. Explicit environment variable
  if (import.meta.env.VITE_API_URL) {
    return import.meta.env.VITE_API_URL;
  }

  // 3. Live production cloud endpoint (Primary for mobile app & distribution)
  return LIVE_API_URL;
};

export const setCustomApiUrl = (url: string): void => {
  const cleanUrl = url.trim().replace(/\/+$/, '');
  const finalUrl = cleanUrl.endsWith('/api/v1') ? cleanUrl : `${cleanUrl}/api/v1`;
  localStorage.setItem('sakhisevak_working_api_url', finalUrl);
  apiClient.defaults.baseURL = finalUrl;
};

export const getCurrentApiUrl = (): string => {
  return apiClient.defaults.baseURL || getBaseUrl();
};

export const checkApiHealth = async (): Promise<{ connected: boolean; latencyMs: number; url: string; error?: string }> => {
  const start = performance.now();
  const targetUrl = getCurrentApiUrl();
  try {
    await axios.get(`${targetUrl}/home`, { timeout: 4000 });
    const latencyMs = Math.round(performance.now() - start);
    return { connected: true, latencyMs, url: targetUrl };
  } catch (err: any) {
    // If current target failed, check if alternative candidate works
    for (const altUrl of CANDIDATE_API_URLS) {
      if (altUrl !== targetUrl) {
        try {
          await axios.get(`${altUrl}/home`, { timeout: 3000 });
          const latencyMs = Math.round(performance.now() - start);
          setCustomApiUrl(altUrl);
          return { connected: true, latencyMs, url: altUrl };
        } catch {
          // Continue trying next candidate
        }
      }
    }
    return {
      connected: false,
      latencyMs: Math.round(performance.now() - start),
      url: targetUrl,
      error: err.message || 'Connection timed out',
    };
  }
};

export const apiClient = axios.create({
  baseURL: getBaseUrl(),
  timeout: 30000,
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
});

apiClient.interceptors.request.use((config) => {
  const token = localStorage.getItem('sakhisevak_token');
  if (token && config.headers) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  // When posting multipart FormData, allow the browser/Capacitor runtime to set multipart/form-data with the correct boundary
  if (config.data instanceof FormData && config.headers) {
    if (typeof (config.headers as any).delete === 'function') {
      (config.headers as any).delete('Content-Type');
      (config.headers as any).delete('content-type');
    }
    delete config.headers['Content-Type'];
    delete config.headers['content-type'];
  }
  return config;
});

apiClient.interceptors.response.use(
  (response) => {
    // On any successful response, persist current working baseURL
    if (apiClient.defaults.baseURL) {
      localStorage.setItem('sakhisevak_working_api_url', apiClient.defaults.baseURL);
    }
    return response;
  },
  async (error) => {
    const originalRequest = error.config;

    // Retry once if network error
    if (!error.response && originalRequest && !originalRequest._retryFallback) {
      originalRequest._retryFallback = true;
      const current = apiClient.defaults.baseURL || '';

      // If we are already on the production live cloud API, do NOT downgrade to local 10.0.2.2!
      if (current.startsWith('https://')) {
        console.warn(`[SakhiSevak API] Retrying live cloud request once: ${current}`);
        try {
          return await axios(originalRequest);
        } catch (retryErr) {
          return Promise.reject(retryErr);
        }
      }

      // If a local development URL failed, fallback to live cloud API!
      console.warn(`[SakhiSevak API] Local endpoint failed. Falling back to Live Cloud API: ${LIVE_API_URL}`);
      apiClient.defaults.baseURL = LIVE_API_URL;
      originalRequest.baseURL = LIVE_API_URL;

      try {
        const retryRes = await axios(originalRequest);
        localStorage.setItem('sakhisevak_working_api_url', LIVE_API_URL);
        return retryRes;
      } catch (fallbackErr) {
        return Promise.reject(fallbackErr);
      }
    }

    if (error.response && error.response.status === 401) {
      localStorage.removeItem('sakhisevak_token');
      localStorage.removeItem('sakhisevak_user');
      window.dispatchEvent(new Event('sakhisevak:auth-logout'));
    }
    return Promise.reject(error);
  }
);
