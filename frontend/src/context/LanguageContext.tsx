import React, { createContext, useContext, useEffect, useState } from 'react';
import { LanguageCode, translations } from '../locales/translations';

interface LanguageContextType {
  language: LanguageCode;
  setLanguage: (lang: LanguageCode) => void;
  t: (key: string, fallback?: string) => string;
}

const LanguageContext = createContext<LanguageContextType>({
  language: 'en',
  setLanguage: () => {},
  t: (key: string, fallback?: string) => fallback || key,
});

export const LanguageProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [language, setLanguageState] = useState<LanguageCode>(() => {
    const saved = localStorage.getItem('sakhisevak_lang') as LanguageCode;
    return saved === 'hi' || saved === 'gu' || saved === 'en' ? saved : 'en';
  });

  const setLanguage = (lang: LanguageCode) => {
    setLanguageState(lang);
    localStorage.setItem('sakhisevak_lang', lang);
    window.dispatchEvent(new CustomEvent('sakhisevak:language-changed', { detail: lang }));
  };

  const t = (key: string, fallback?: string): string => {
    const entry = translations[key];
    if (entry && entry[language]) {
      return entry[language];
    }
    return fallback || entry?.en || key;
  };

  useEffect(() => {
    const handleLangEvent = (e: any) => {
      if (e.detail && (e.detail === 'en' || e.detail === 'hi' || e.detail === 'gu')) {
        setLanguageState(e.detail);
      }
    };
    window.addEventListener('sakhisevak:language-changed', handleLangEvent);
    return () => window.removeEventListener('sakhisevak:language-changed', handleLangEvent);
  }, []);

  return (
    <LanguageContext.Provider value={{ language, setLanguage, t }}>
      {children}
    </LanguageContext.Provider>
  );
};

export const useLanguage = () => useContext(LanguageContext);
