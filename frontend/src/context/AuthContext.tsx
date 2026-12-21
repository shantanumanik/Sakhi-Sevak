import React, { createContext, useContext, useEffect, useState } from 'react';
import { apiClient } from '../api/client';
import { User } from '../types';

interface AuthContextType {
  user: User | null;
  token: string | null;
  isLoading: boolean;
  login: (email: string, password?: string) => Promise<User>;
  sendOtp: (phone: string) => Promise<{ message: string; simulated?: boolean }>;
  resendOtp: (phone: string, retryType?: 'text' | 'voice') => Promise<{ message: string }>;
  verifyOtp: (phone: string, otp: string, name?: string) => Promise<User>;
  register: (data: Record<string, any>) => Promise<User>;
  registerPartner: (formData: FormData) => Promise<User>;
  logout: () => Promise<void>;
  refreshUser: () => Promise<void>;
  updateProfile: (data: Record<string, any>) => Promise<User>;
  demoLogin: (role: 'customer' | 'provider' | 'admin') => Promise<User>;
}

const AuthContext = createContext<AuthContextType | undefined>(undefined);

export const AuthProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [user, setUser] = useState<User | null>(() => {
    const saved = localStorage.getItem('sakhisevak_user');
    return saved ? JSON.parse(saved) : null;
  });
  const [token, setToken] = useState<string | null>(() => {
    return localStorage.getItem('sakhisevak_token');
  });
  const [isLoading, setIsLoading] = useState<boolean>(true);

  const saveAuth = (newToken: string, newUser: User) => {
    setToken(newToken);
    setUser(newUser);
    localStorage.setItem('sakhisevak_token', newToken);
    localStorage.setItem('sakhisevak_user', JSON.stringify(newUser));
  };

  const clearAuth = () => {
    setToken(null);
    setUser(null);
    localStorage.removeItem('sakhisevak_token');
    localStorage.removeItem('sakhisevak_user');
  };

  const refreshUser = async () => {
    const currentToken = localStorage.getItem('sakhisevak_token');
    if (!currentToken) {
      setIsLoading(false);
      return;
    }
    try {
      const res = await apiClient.get('/auth/user');
      setUser(res.data.user);
      localStorage.setItem('sakhisevak_user', JSON.stringify(res.data.user));
    } catch {
      clearAuth();
    } finally {
      setIsLoading(false);
    }
  };

  useEffect(() => {
    refreshUser();
    const handleLogout = () => clearAuth();
    window.addEventListener('sakhisevak:auth-logout', handleLogout);
    return () => window.removeEventListener('sakhisevak:auth-logout', handleLogout);
  }, []);

  const login = async (email: string, password: string = 'password') => {
    const res = await apiClient.post('/auth/login', { email, password });
    saveAuth(res.data.token, res.data.user);
    return res.data.user;
  };

  const register = async (data: Record<string, any>) => {
    const res = await apiClient.post('/auth/register', data);
    saveAuth(res.data.token, res.data.user);
    return res.data.user;
  };

  const registerPartner = async (formData: FormData) => {
    const res = await apiClient.post('/auth/register-partner', formData);
    saveAuth(res.data.token, res.data.user);
    return res.data.user;
  };

  const logout = async () => {
    try {
      await apiClient.post('/auth/logout');
    } catch {
      // Ignore network errors on logout
    } finally {
      clearAuth();
    }
  };

  const updateProfile = async (data: Record<string, any>) => {
    const res = await apiClient.put('/auth/profile', data);
    const updated = res.data.user;
    setUser(updated);
    localStorage.setItem('sakhisevak_user', JSON.stringify(updated));
    return updated;
  };

  const demoLogin = async (role: 'customer' | 'provider' | 'admin') => {
    const candidates =
      role === 'customer'
        ? ['customer@aajivika.com', 'customer@sakhisevak.com']
        : role === 'provider'
        ? ['provider@aajivika.com', 'provider@sakhisevak.com']
        : ['admin@aajivika.com', 'admin@sakhisevak.com'];

    const passwords = ['password', 'admin@123'];
    let lastError: any = null;

    for (const email of candidates) {
      for (const pwd of passwords) {
        try {
          return await login(email, pwd);
        } catch (err: any) {
          lastError = err;
          // If network error (no server response), retry once with alternate candidates
          if (!err.response) {
            break;
          }
        }
      }
    }
    throw lastError || new Error('Demo login failed');
  };

  const sendOtp = async (phone: string) => {
    const res = await apiClient.post('/auth/otp/send', { phone });
    return res.data;
  };

  const resendOtp = async (phone: string, retryType: 'text' | 'voice' = 'text') => {
    const res = await apiClient.post('/auth/otp/resend', { phone, retry_type: retryType });
    return res.data;
  };

  const verifyOtp = async (phone: string, otp: string, name?: string) => {
    const payload: Record<string, any> = { phone, otp };
    if (name && name.trim()) {
      payload.name = name.trim();
    }
    const res = await apiClient.post('/auth/otp/verify', payload);
    saveAuth(res.data.token, res.data.user);
    return res.data.user;
  };

  return (
    <AuthContext.Provider
      value={{
        user,
        token,
        isLoading,
        login,
        sendOtp,
        resendOtp,
        verifyOtp,
        register,
        registerPartner,
        logout,
        refreshUser,
        updateProfile,
        demoLogin,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
};

export const useAuth = () => {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error('useAuth must be used within an AuthProvider');
  }
  return context;
};
