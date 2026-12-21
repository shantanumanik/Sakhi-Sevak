export type LanguageCode = 'en' | 'hi' | 'gu';

export interface Translations {
  [key: string]: {
    en: string;
    hi: string;
    gu: string;
  };
}

export const translations: Translations = {
  // Navigation & General
  'nav.home': { en: 'Home', hi: 'होम', gu: 'હોમ' },
  'nav.services': { en: 'Services', hi: 'सेवाएं', gu: 'સેવાઓ' },
  'nav.bookings': { en: 'My Bookings', hi: 'मेरी बुकिंग्स', gu: 'મારી બુકિંગ' },
  'nav.wallet': { en: 'Wallet', hi: 'वॉलेट', gu: 'વોલેટ' },
  'nav.profile': { en: 'Profile', hi: 'प्रोफ़ाइल', gu: 'પ્રોફાઇલ' },
  'nav.settings': { en: 'Settings', hi: 'सेटिंग्स', gu: 'સેટિંગ્સ' },
  'nav.help': { en: 'Help & Support', hi: 'मदद और सहायता', gu: 'મદદ અને સહાય' },
  'nav.partner_portal': { en: 'Partner Portal', hi: 'पार्टनर पोर्टल', gu: 'પાર્ટનર પોર્ટલ' },
  'nav.cart': { en: 'Cart', hi: 'कार्ट', gu: 'કાર્ટ' },

  // Header & Search
  'home.search_placeholder': { en: 'Search electrical, plumbing, AC repair, cleaning...', hi: 'इलेक्ट्रिकल, प्लंबिंग, एसी रिपेयर, सफाई खोजें...', gu: 'ઇલેક્ટ્રિકલ, પ્લમ્બિંગ, એસી રિપેર, સફાઈ શોધો...' },
  'home.explore_categories': { en: 'Explore Categories', hi: 'सभी श्रेणियां', gu: 'તમામ કેટેગરીઓ' },
  'home.popular_services': { en: 'Most Popular Services', hi: 'सबसे लोकप्रिय सेवाएं', gu: 'સૌથી લોકપ્રિય સેવાઓ' },
  'home.vip_membership': { en: 'Sakhi Sevak VIP Club', hi: 'सखी सेवक वीआईपी क्लब', gu: 'સખી સેવક વીઆઈપી ક્લબ' },
  'home.verified_specialists': { en: 'Verified Specialists', hi: 'सत्यापित विशेषज्ञ', gu: 'ચકાસાયેલ નિષ્ણાતો' },
  'home.happiness_guarantee': { en: '30-Day Happiness Guarantee', hi: '30-दिन की संतुष्टि गारंटी', gu: '30-દિવસની સંતોષ ગેરંટી' },

  // Booking Flow
  'book.title': { en: 'Book & Schedule Service', hi: 'सेवा बुक और शेड्यूल करें', gu: 'સેવા બુક અને શેડ્યૂલ કરો' },
  'book.onetime': { en: 'One-Time Visit', hi: 'एक बार की सेवा', gu: 'એક વખતની મુલાકાત' },
  'book.subscription': { en: 'Recurring Plan', hi: 'रेकरिंग प्लान (सब्सक्रिप्शन)', gu: 'નિયમિત સબ્સ્ક્રિપ્શન પ્લાન' },
  'book.save_up_to': { en: 'Save up to 15%', hi: '15% तक बचाएं', gu: '15% સુધી બચાવો' },
  'book.quantity': { en: 'Quantity / Units', hi: 'मात्रा / यूनिट्स', gu: 'જથ્થો / યુનિટ્સ' },
  'book.select_date': { en: 'Select Scheduled Date', hi: 'सेवा की तारीख चुनें', gu: 'સેવાની તારીખ પસંદ કરો' },
  'book.select_slot': { en: 'Preferred Time Slot', hi: 'पसंदीदा समय स्लॉट', gu: 'પસંદગીનો સમય સ્લોટ' },
  'book.delivery_address': { en: 'Service Delivery Address', hi: 'सेवा का पता', gu: 'સેવા સરનામું' },
  'book.use_gps': { en: 'Use My Current GPS Location', hi: 'मेरा वर्तमान जीपीएस पता लें', gu: 'મારું જીપીએસ લોકેશન વાપરો' },
  'book.change_address': { en: 'Change Address', hi: 'पता बदलें', gu: 'સરનામું બદલો' },
  'book.instructions': { en: 'Instructions for Technician', hi: 'कारीगर के लिए विशेष निर्देश', gu: 'ટેકનિશિયન માટે વિશેષ સૂચનાઓ' },
  'book.payment_method': { en: 'Choose Payment Method', hi: 'भुगतान का तरीका चुनें', gu: 'ચુકવણીની પદ્ધતિ પસંદ કરો' },
  'book.online_pay': { en: 'Online Payment (UPI / Cards)', hi: 'ऑनलाइन भुगतान (यूपीआई / कार्ड)', gu: 'ઓનલાઈન પેમેન્ટ (યુપીઆઈ / કાર્ડ)' },
  'book.wallet_pay': { en: 'Sakhi Sevak Wallet', hi: 'सखी सेवक वॉलेट', gu: 'સખી સેવક વોલેટ' },
  'book.cash_pay': { en: 'Cash on Completion', hi: 'काम पूरा होने पर नकद', gu: 'કામ પૂરું થયા પછી રોકડ' },
  'book.apply_coupon': { en: 'Apply Promo Coupon', hi: 'कूपन कोड लगाएं', gu: 'કૂપન કોડ દાખલ કરો' },
  'book.total_payable': { en: 'Total Payable', hi: 'कुल भुगतान राशि', gu: 'કુલ ચૂકવવાપાત્ર રકમ' },
  'book.confirm_btn': { en: 'Confirm Booking', hi: 'बुकिंग कन्फर्म करें', gu: 'બુકિંગ કન્ફર્મ કરો' },
  'book.proceed_pay': { en: 'Proceed to Payment', hi: 'भुगतान के लिए आगे बढ़ें', gu: 'પેમેન્ટ માટે આગળ વધો' },

  // Recurring Subscriptions
  'sub.weekly': { en: 'Weekly Service', hi: 'साप्ताहिक सेवा (हर हफ्ते)', gu: 'સાપ્તાહિક સેવા (દર અઠવાડિયે)' },
  'sub.biweekly': { en: 'Bi-Weekly Service', hi: 'पाक्षिक सेवा (हर 2 हफ्ते)', gu: 'દર બે અઠવાડિયે સેવા' },
  'sub.monthly': { en: 'Monthly Service', hi: 'मासिक सेवा (हर महीने)', gu: 'માસિક સેવા (દર મહિને)' },
  'sub.custom': { en: 'Custom Days Schedule', hi: 'मनचाहे दिन (मेड/कुक)', gu: 'પસંદગીના દિવસો (મેડ/કુક)' },
  'sub.visits_planned': { en: 'Visits Planned', hi: 'कुल विजिट्स', gu: 'કુલ મુલાકાતો' },
  'sub.active': { en: 'Active Plan', hi: 'सक्रिय प्लान', gu: 'સક્રિય પ્લાન' },
  'sub.paused': { en: 'Paused Plan', hi: 'रुका हुआ प्लान', gu: 'સ્થગિત પ્લાન' },
  'sub.pause_btn': { en: 'Pause Subscription', hi: 'प्लान रोकें (पॉज़)', gu: 'સબ્સ્ક્રિપ્શન સ્થગિત કરો' },
  'sub.resume_btn': { en: 'Resume Subscription', hi: 'प्लान पुनः शुरू करें', gu: 'સબ્સ્ક્રિપ્શન ફરી શરૂ કરો' },
  'sub.cancel_btn': { en: 'Cancel Subscription', hi: 'प्लान रद्द करें', gu: 'સબ્સ્ક્રિપ્શન રદ કરો' },

  // Tracking & Job Status
  'track.title': { en: 'Live Service Tracking', hi: 'लाइव सर्विस ट्रैकिंग', gu: 'લાઈવ સર્વિસ ટ્રેકિંગ' },
  'track.status_pending': { en: 'Booking Placed', hi: 'बुकिंग दर्ज हुई', gu: 'બુકિંગ નોંધાઈ ગયું' },
  'track.status_accepted': { en: 'Technician Assigned', hi: 'कारीगर नियुक्त हुआ', gu: 'ટેકનિશિયન ફાળવવામાં આવ્યા' },
  'track.status_on_the_way': { en: 'On The Way', hi: 'रास्ते में हैं', gu: 'રસ્તામાં છે' },
  'track.status_in_progress': { en: 'Service In Progress', hi: 'काम चालू है', gu: 'કામ ચાલુ છે' },
  'track.status_completed': { en: 'Job Completed', hi: 'काम पूरा हुआ', gu: 'કામ પૂરું થયું' },
  'track.start_otp': { en: 'Start Job Security OTP', hi: 'काम शुरू करने का ओटीपी', gu: 'કામ શરૂ કરવાનો ઓટીપી' },
  'track.call_specialist': { en: 'Call Technician', hi: 'कारीगर को कॉल करें', gu: 'ટેકનિશિયનને કોલ કરો' },
  'track.whatsapp_chat': { en: 'WhatsApp Chat', hi: 'व्हाट्सएप चैट', gu: 'વોટ્સએપ ચેટ' },
  'track.in_app_chat': { en: 'In-App Direct Chat', hi: 'सीधी ऐप चैट', gu: 'સીધી ઇન-એપ ચેટ' },
  'booking.reschedule': { en: 'Reschedule Service', hi: 'समय बदलें', gu: 'સમય બદલો' },
  'booking.emergency_sos': { en: 'Emergency Safety SOS', hi: 'आपातकालीन सुरक्षा एसओएस', gu: 'કટોકટી સુરક્ષા એસઓએસ' },
  'booking.photo_proof': { en: 'Work Quality Proof', hi: 'काम का फोटो प्रमाण', gu: 'કામની ફોટો ખાતરી' },
  'review.tip_technician': { en: 'Tip Your Technician', hi: 'कारीगर को टिप दें', gu: 'ટેકનિશિયનને ટીપ આપો' },
  'partner.academy': { en: 'Partner Academy & LMS', hi: 'पार्टनर अकादमी और प्रशिक्षण', gu: 'પાર્ટનર એકેડેમી અને તાલીમ' },
  'cart.surge_active': { en: 'High Demand Surge', hi: 'उच्च मांग सर्ज मूल्य', gu: 'ઉચ્ચ માંગ સર્જ ભાવ' },
  'track.rate_card': { en: 'Rate Card & Spare Parts', hi: 'रेट कार्ड और पार्ट्स', gu: 'રેટ કાર્ડ અને પાર્ટ્સ' },
  'track.free_warranty': { en: 'Claim 30-Day Free Warranty', hi: '30-दिन की मुफ्त वारंटी क्लेम करें', gu: '30-દિવસની મફત વોરંટી ક્લેમ કરો' },

  // Partner / Technician Portal
  'partner.onboarding_title': { en: 'Service Partner Onboarding', hi: 'सर्विस पार्टनर पंजीकरण', gu: 'સર્વિસ પાર્ટનર નોંધણી' },
  'partner.duty_status': { en: 'Duty Shift', hi: 'ड्यूटी शिफ्ट', gu: 'ડ્યૂટી શિફ્ટ' },
  'partner.on_duty': { en: 'ON DUTY (Online)', hi: 'ड्यूटी चालू (ऑनलाइन)', gu: 'ડ્યૂટી ચાલુ (ઓનલાઇન)' },
  'partner.off_duty': { en: 'OFF DUTY (Offline)', hi: 'ड्यूटी बंद (ऑफलाइन)', gu: 'ડ્યૂટી બંધ (ઓફલાઇન)' },
  'partner.today_earnings': { en: "Today's Earnings", hi: 'आज की कमाई', gu: 'આજની કમાણી' },
  'partner.instant_payout': { en: 'Instant UPI Payout', hi: 'तुरंत यूपीआई निकासी', gu: 'ત્વરિત યુપીઆઈ ઉપાડ' },
  'partner.incoming_offers': { en: 'Incoming Job Offers', hi: 'नए काम के ऑफर', gu: 'નવા કામની ઓફર્સ' },
  'partner.accept_job': { en: 'Accept Job', hi: 'काम स्वीकार करें', gu: 'કામ સ્વીકારો' },
  'partner.reject_job': { en: 'Decline', hi: 'अस्वीकार करें', gu: 'નકારો' },
  'partner.start_job': { en: 'Verify OTP & Start Job', hi: 'ओटीपी डालकर काम शुरू करें', gu: 'ઓટીપી ચકાસી કામ શરૂ કરો' },
  'partner.before_photos': { en: 'Upload Before Photos', hi: 'काम शुरू करने से पहले की फोटो', gu: 'કામ પહેલાંનો ફોટો અપલોડ કરો' },
  'partner.after_photos': { en: 'Upload Completed Photos', hi: 'काम पूरा होने के बाद की फोटो', gu: 'કામ પૂરું થયા પછીનો ફોટો અપલોડ કરો' },

  // Common UI
  'common.close': { en: 'Close', hi: 'बंद करें', gu: 'બંધ કરો' },
  'common.apply': { en: 'Apply', hi: 'लागू करें', gu: 'લાગુ કરો' },
  'common.cancel': { en: 'Cancel', hi: 'रद्द करें', gu: 'રદ કરો' },
  'common.loading': { en: 'Loading...', hi: 'लोड हो रहा है...', gu: 'લોડ થઈ રહ્યું છે...' },
  'common.saved': { en: 'Saved', hi: 'सहेजा गया', gu: 'સાચવ્યું' },
  'common.language': { en: 'Language', hi: 'भाषा', gu: 'ભાષા' },
};
