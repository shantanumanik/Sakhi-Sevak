import React, { useState } from 'react';
import { BrowserRouter, Route, Routes } from 'react-router-dom';
import { AuthProvider } from './context/AuthContext';
import { LanguageProvider } from './context/LanguageContext';
import { CartProvider } from './context/CartContext';
import { AppLayout } from './components/layout/AppLayout';
import { FloatingCartBar } from './components/cart/FloatingCartBar';

// Pages
import { Home } from './pages/Home';
import { Splash } from './pages/Splash';
import { Onboarding } from './pages/Onboarding';
import { Services } from './pages/Services';
import { ServiceDetail } from './pages/ServiceDetail';
import { BookService } from './pages/BookService';
import { Cart } from './pages/Cart';
import { PaymentCheckout } from './pages/PaymentCheckout';
import { BookingConfirmed } from './pages/BookingConfirmed';
import { BookingTracking } from './pages/BookingTracking';
import { BookingReview } from './pages/BookingReview';
import { BookingDetails } from './pages/BookingDetails';
import { CustomerBookings } from './pages/CustomerBookings';
import { Profile } from './pages/Profile';
import { Wallet } from './pages/Wallet';
import { ProviderDashboard } from './pages/ProviderDashboard';
import { ProviderServices } from './pages/ProviderServices';
import { Memberships } from './pages/Memberships';
import { Notifications } from './pages/Notifications';
import { Settings } from './pages/Settings';
import { HelpSupport } from './pages/HelpSupport';
import { Login } from './pages/Login';
import { Register } from './pages/Register';
import { RegisterPartner } from './pages/RegisterPartner';
import { PartnerPending } from './pages/PartnerPending';
import { PartnerTraining } from './pages/PartnerTraining';
import { AdminFleetMap } from './pages/AdminFleetMap';

export const App: React.FC = () => {
  // Cold-launch splash screen (matches native webview APK startup overlay)
  const [showColdSplash, setShowColdSplash] = useState<boolean>(true);

  const handleSplashDismiss = () => {
    setShowColdSplash(false);
  };

  return (
    <BrowserRouter>
      <LanguageProvider>
        <AuthProvider>
          <CartProvider>
            {/* Fullscreen Initial Native Splash Overlay */}
            {showColdSplash && (
              <Splash onDismiss={handleSplashDismiss} autoDismissMs={2500} />
            )}

            <FloatingCartBar />

            <Routes>
              {/* Standalone Fullscreen Flow Pages */}
              <Route path="/splash" element={<Splash />} />
              <Route path="/onboarding" element={<Onboarding />} />
              <Route path="/login" element={<Login />} />
              <Route path="/register" element={<Register />} />
              <Route path="/partner/register" element={<RegisterPartner />} />
              <Route path="/partner/pending" element={<PartnerPending />} />
              <Route path="/cart" element={<Cart />} />

          {/* Core App Layout Pages (With Top Announcement & Mobile Bottom Dock) */}
          <Route element={<AppLayout />}>
            <Route path="/" element={<Home />} />
            <Route path="/services" element={<Services />} />
            <Route path="/services/:id" element={<ServiceDetail />} />
            <Route path="/book/:id" element={<BookService />} />
            <Route path="/checkout/:id" element={<PaymentCheckout />} />
            <Route path="/bookings/:id/confirmed" element={<BookingConfirmed />} />
            <Route path="/bookings/:id/tracking" element={<BookingTracking />} />
            <Route path="/bookings/:id/review" element={<BookingReview />} />

            {/* Customer Portal */}
            <Route path="/bookings/:id" element={<BookingDetails />} />
            <Route path="/customer/bookings/:id" element={<BookingDetails />} />
            <Route path="/customer/bookings" element={<CustomerBookings />} />
            <Route path="/wallet" element={<Wallet />} />

            {/* Provider Portal */}
            <Route path="/provider/dashboard" element={<ProviderDashboard />} />
            <Route path="/provider/jobs" element={<ProviderDashboard />} />
            <Route path="/provider/services" element={<ProviderServices />} />
            <Route path="/provider/training" element={<PartnerTraining />} />

            {/* Admin Live Fleet & Surge Map */}
            <Route path="/admin/fleet" element={<AdminFleetMap />} />

            {/* Common Profile & Utilities */}
            <Route path="/profile" element={<Profile />} />
            <Route path="/memberships" element={<Memberships />} />
            <Route path="/notifications" element={<Notifications />} />
            <Route path="/settings" element={<Settings />} />
            <Route path="/help-support" element={<HelpSupport />} />

            {/* Catch-all fallback */}
            <Route path="*" element={<Home />} />
          </Route>
        </Routes>
          </CartProvider>
        </AuthProvider>
      </LanguageProvider>
    </BrowserRouter>
  );
};

export default App;
