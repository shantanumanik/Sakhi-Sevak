import React, { createContext, useContext, useEffect, useState } from 'react';
import { Service } from '../types';

export interface CartItem {
  service: Service;
  quantity: number;
}

interface CartContextType {
  items: CartItem[];
  addToCart: (service: Service, quantity?: number) => void;
  removeFromCart: (serviceId: number) => void;
  updateQuantity: (serviceId: number, quantity: number) => void;
  clearCart: () => void;
  itemCount: number;
  cartSubtotal: number;
}

const CartContext = createContext<CartContextType>({
  items: [],
  addToCart: () => {},
  removeFromCart: () => {},
  updateQuantity: () => {},
  clearCart: () => {},
  itemCount: 0,
  cartSubtotal: 0,
});

export const CartProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [items, setItems] = useState<CartItem[]>(() => {
    try {
      const saved = localStorage.getItem('sakhisevak_cart');
      return saved ? JSON.parse(saved) : [];
    } catch {
      return [];
    }
  });

  useEffect(() => {
    try {
      localStorage.setItem('sakhisevak_cart', JSON.stringify(items));
    } catch {
      // Ignore storage quota
    }
  }, [items]);

  const addToCart = (service: Service, quantity = 1) => {
    setItems((prev) => {
      const idx = prev.findIndex((i) => i.service.id === service.id);
      if (idx > -1) {
        const next = [...prev];
        next[idx] = {
          ...next[idx],
          quantity: Math.min(10, next[idx].quantity + quantity),
        };
        return next;
      }
      return [...prev, { service, quantity }];
    });
  };

  const removeFromCart = (serviceId: number) => {
    setItems((prev) => prev.filter((i) => i.service.id !== serviceId));
  };

  const updateQuantity = (serviceId: number, quantity: number) => {
    if (quantity <= 0) {
      removeFromCart(serviceId);
      return;
    }
    setItems((prev) =>
      prev.map((i) =>
        i.service.id === serviceId ? { ...i, quantity: Math.min(10, quantity) } : i
      )
    );
  };

  const clearCart = () => {
    setItems([]);
    localStorage.removeItem('sakhisevak_cart');
  };

  const itemCount = items.reduce((sum, item) => sum + item.quantity, 0);

  const cartSubtotal = items.reduce((sum, item) => {
    const price = Number(item.service.discounted_price || item.service.price || 0);
    return sum + price * item.quantity;
  }, 0);

  return (
    <CartContext.Provider
      value={{
        items,
        addToCart,
        removeFromCart,
        updateQuantity,
        clearCart,
        itemCount,
        cartSubtotal,
      }}
    >
      {children}
    </CartContext.Provider>
  );
};

export const useCart = () => useContext(CartContext);
