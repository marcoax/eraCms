import { createApp } from "vue/dist/vue.esm-bundler.js";
import { createI18n, useI18n } from "vue-i18n";
import mitt from "mitt";
import { useSSRContext, mergeProps, ref, onMounted, unref, resolveComponent, withCtx, createVNode, toDisplayString, watch, inject, createTextVNode, openBlock, createBlock, createCommentVNode, withModifiers, computed, resolveDynamicComponent, reactive, provide, Fragment, renderList } from "vue";
import { ssrRenderAttrs, ssrRenderClass, ssrRenderStyle, ssrInterpolate, ssrRenderComponent, ssrRenderAttr, ssrRenderList, ssrRenderSlot, ssrIncludeBooleanAttr, ssrRenderVNode, ssrLooseContain } from "vue/server-renderer";
import { _ as _export_sfc, n as notifier, H as HTTP, a as notifyError, A as AlertComponent, b as notifyConfirm, c as notify, u as useFetch, d as currencyFormatter$1 } from "./assets/use-currency-formatter-api.37a44ce0.mjs";
import { debounce } from "lodash";
import "axios";
const LOCALE = "app_locale";
const JWT_TOKEN = "app_jwt_token";
const REDIRECT_AFTER_LOGIN_PATH = "app_redirect_after_login_path";
const PIN = "app_pin";
const PIN_DATA = "app_pin_data";
const TOUR_ID = "app_tour_id";
const SHOP_ID = "app_shop";
const SHOP_ID_DEMO = 1;
const USER_TOURS = "app_user_tours";
class LocalStorageManager {
  static setLocale(locale) {
    localStorage.setItem(LOCALE, locale);
  }
  static getLocale() {
    return localStorage.getItem(LOCALE);
  }
  static setJwtToken(token) {
    localStorage.setItem(JWT_TOKEN, token);
  }
  static getJwtToken() {
    return localStorage.getItem(JWT_TOKEN);
  }
  static removeJwtToken() {
    localStorage.removeItem(JWT_TOKEN);
  }
  static setRedirectAfterLoginPath(path) {
    localStorage.setItem(REDIRECT_AFTER_LOGIN_PATH, path);
  }
  static getRedirectAfterLoginPath() {
    return localStorage.getItem(REDIRECT_AFTER_LOGIN_PATH);
  }
  static removeRedirectAfterLoginPath() {
    localStorage.removeItem(REDIRECT_AFTER_LOGIN_PATH);
  }
  static setPin(pin) {
    localStorage.setItem(PIN, pin);
  }
  static getPin() {
    return localStorage.getItem(PIN);
  }
  static setTourId(tour_id) {
    localStorage.setItem(TOUR_ID, tour_id);
  }
  static getTourId() {
    return localStorage.getItem(TOUR_ID);
  }
  static setShopId(shop) {
    localStorage.setItem(SHOP_ID, shop);
  }
  static setUserTours(tours) {
    localStorage.setItem(USER_TOURS, tours);
  }
  static getShopId() {
    if (localStorage.getItem(SHOP_ID))
      return localStorage.getItem(SHOP_ID);
    return SHOP_ID_DEMO;
  }
  static hasItem(item) {
    return item in localStorage;
  }
  static setPinData(data) {
    localStorage.set(PIN_DATA, JSON.stringify(data));
  }
  static getPinData(data) {
    return JSON.parse(localStorage.getItem(PIN_DATA));
  }
  static resetAll() {
    localStorage.removeItem(PIN);
    localStorage.removeItem(TOUR_ID);
    localStorage.removeItem(SHOP_ID);
    localStorage.removeItem(USER_TOURS);
    sessionStorage.clear();
  }
}
const store$2 = {
  product: {
    code: "Code",
    price: "Price",
    sku: "SKU number",
    on_sale: "On Sale",
    choose_an_option: "Select an option"
  },
  cart: {
    checkout: "Checkout",
    "continue": "Continue",
    confirm: "Confirm your data",
    title: "Shopping Bag",
    total: "Total",
    empty: "Your shopping bag is empty",
    buy: "Checkout",
    back: "Back to the store",
    number_of_items: "Items",
    show_detail: "show details",
    optional: "optional",
    with_tax: "VAT Incl.",
    without_tax: "VAT Excl.",
    table: {
      code: "Code",
      name: "Product",
      quantity: "Quantity",
      price: "Price",
      total: "Total",
      actions: "Actions",
      note: "Note"
    },
    step: {
      next_payment: "Next => Shipping  & Payment Methods",
      next_send: "Next => Send Order ",
      next_confirm: "Next => Confirm Order ",
      shipping_and_payment: "Shipping & Payment Methods",
      edit: "Modify",
      edit_address: "Modify Addresses",
      edit_payment_method: "Edit Payment Method",
      edit_shipping_and_payment: "Modify Shipping & Payment"
    }
  },
  shipping: {
    free_label: "Free",
    free: "Free shipping",
    free_from: "Free shipping from order amount more  than :AMOUNT",
    disclaimer: "Consegna gratuita in Italia , 7 euro Europa,per le altre nazioni contattaci",
    method: "Shipping Method"
  },
  items: {
    add: "Add to cart",
    are_you_sure_to_remove: "Are you sure to remove this item from your cart?",
    remove: "Remove from cart"
  },
  alerts: {
    add_success: "Product added to your cart",
    add_fail: "Unable to add the product to the cart",
    remove_success: "Product removed from cart",
    remove_fail: "Unable to remove the product from the cart",
    cart_invalid: "Invalid cart",
    cart_empty: "The cart is empty",
    order_success: "Order submitted correctly",
    order_fail: "Unable to submit the order",
    payment_cancel: "Your payment request has been canceled",
    payment_fail: "Payment failed",
    payment_already_paid: "The order has already been paid",
    payment_success: "Payment successful",
    shipping_address_invalid: "Shipping address error<br> :ERROR",
    variant_unavailable: "The selected variant is out of stock"
  },
  notification: {
    order_resent: "Order Email confirmation has been resent to your email address"
  },
  order: {
    are_you_sure_to_duplicate: "Are you sure you want add order items to cart?",
    guard: "An account is required to continue",
    login: "Login",
    success: "Order completed successfully.",
    reference: "Order reference =>  ",
    info: "For any information please contact us by entering the following order number in the request:",
    number: "Order number",
    register: "Create a new account",
    title: "Order Summary",
    date: "Date",
    duplicate: "Reorder items",
    back: "Back to cart",
    resume: "Products review",
    addresses: "Addresses",
    totals: "Costs review",
    confirm: "Send Your Order",
    payment: "Payment method",
    billing: "Billing address",
    billing_different_address: "The billing address is the same as the shipping address",
    shipping: "Shipping address",
    products_cost: "Products cost",
    shipping_cost: "Shipping cost",
    tax_amount: "Tax",
    registered_user: "Registered user",
    registered_user_login_message: "Log in to recall your saved details and speed up your purchase.",
    guest_checkout: "Guest Checkout",
    guest_checkout_countinue: "Continue as Guest",
    guest_checkout_message: "Don't have any account? You can check out without logging in. \r\n        You will be able to register after completing your order for faster checkout and access to order history. ",
    items_added_to_cart: "Items added to cart",
    vat_cost: "VAT",
    total_cost: "Order total",
    discount: {
      title: "Discount coupon",
      insert: "If you have a discount coupon code type it here.",
      valid: "Coupon found => discount %s",
      invalid: "This code is invalid.",
      add: " Add a discount code",
      enter: "Enter discount code",
      apply: "Apply discount code",
      "delete": "Delete",
      delete_coupon: "Delete Coupon",
      are_you_sure_to_remove: "Are you Sure to remove your coupon from your cart?",
      coupon_deleted: "Coupon deleted"
    }
  },
  payment: {
    title: "Payment result",
    pay: "Pay the order",
    method: "Payment Method",
    paid: "Paid",
    unpaid: "Unpaid",
    back: "Back to the order",
    payment_fee: "This payment method has an additional fee:"
  },
  address: {
    "new": "Add new address",
    fields: {
      street: "Street",
      number: "Number",
      zip_code: "ZIP",
      city: "City",
      province: "Province/State",
      country: "Country",
      phone: "Phone",
      mobile: "Mobile",
      email: "Email",
      vat: "VAT number"
    },
    save: "Save"
  },
  dashboard: {
    welcome: "Hi",
    orders: "Orders",
    orders_empty: "There are no orders yet, go to the Shop ",
    addresses: "Addresses",
    table: {
      products: "Products",
      total: "Total",
      payment: "Payment",
      paid: "Paid",
      date: "Date",
      order: "Order",
      view: "View",
      resend_email: "Resend<br/>Email",
      reorder: "Reorder"
    }
  },
  paypal: {
    items_total: "Products total"
  },
  wishlist: {
    title: "Wishlist",
    orders_empty: "No items found",
    item_add_success: "Item added to wishlist",
    item_delete_success: "Item deleted",
    add_to_wishlist: "Add to wishlist",
    empty: "No items found",
    add: "Add to cart",
    are_you_sure_to_remove: "Do you want to add this items to wishlist?",
    items: {
      remove: "Delete for wishlist",
      "delete": "Delete"
    }
  }
};
const website$1 = {
  all: "All",
  cancel: "cancel",
  close: "Close",
  city: "City",
  company: "Company",
  cookie: "Cookie Policy",
  country: "Country",
  download: "Download document",
  email: "E-mail",
  employer: "Company",
  follow_us: "Follow us on",
  headquarter: "Headquarter",
  home: "Home",
  info_request: "Information Request",
  info: "Info",
  message_email: "Message",
  more_info: "Continue",
  name: "Name",
  firstname: "Name",
  lastname: "Surname",
  newsletters_placeholder: "Subscribe our newsletter type your email",
  no_item_found: "No items found",
  password: "Password",
  current_password: "Current Password",
  phone: "Telephone",
  please_select: "Please select",
  privacy: "Privacy Policy",
  read_more: "Continue",
  see: "View",
  see_all: "View All",
  send: "Send",
  subject: "Subject",
  support: "repository",
  surname: "Surname",
  save: "Save",
  pagination: "Page :x of :y",
  simple_pagination: "Page :x",
  products_view: "View products",
  explore: "Espolora",
  btn_shop_now: "Shop Now",
  btn_get_in_touch_to_find: "GET IN TOUCH TO FIND OUT MORE",
  btn_get_in_touch: "GET IN TOUCH",
  btn_no: "No",
  btn_yes: "Yes",
  search_by: "Search by",
  ghost: {
    updated: "Value updated",
    forbidden: "Unable to update the value"
  },
  product: {
    download_pdf: "Download pdf",
    contact_request: "Request information",
    see_all: "All products",
    no_product_found: "No product found"
  },
  news: {
    latest: "Latest News",
    share_on: "Share on"
  },
  paginator: {
    next: "Next",
    previous: "Previous"
  },
  message: {
    contact_feedback: "Thanks for you request.<br> The <b>EraCms\xAE</b> team ",
    privacy: "I accept terms and conditions of use and read the privacy note.",
    privacy_warning: "Please accept terms and conditions of use and read the privacy note.",
    required_field: "Required field (*)",
    please_fill_all_required_field: "Please fill all the required field (*)",
    product_request: "Information request for product",
    password: "The password must be at least 8 characters long and contain upper case and lower case letters, numbers and special characters",
    cookie: "This website or the related devices use cookies, which are necessary to the working and to the purposes showed in the cookie policy.If you'd like to know more about it or deny your approval to all or some cookies, please consult the cookie policy. If you click on Accept or go on with the surfing, you accept then the cookie use.",
    cookie_accept: "Accept",
    cookie_more_info: "More Info"
  },
  mail_message: {
    contact: "New request info from",
    firm: "The eraCms\xAE team",
    greeting: "Hallo there! ",
    greeting_admin: "Dear Admin,",
    subscribe_newsletter_subject: "Newsletter subscription",
    subscribe_newsletter_text: "New newsletter subscription from:",
    subscribe_newsletter_feedback: "Welcome to the eraCms community and thanks for signing up to receive our emails.",
    subscribe_newsletter_coupon_message: "Your Welcome Gift Coupon"
  },
  pagetitle: {
    privacy: "Privacy Policy"
  }
};
const en = {
  store: store$2,
  website: website$1
};
const store$1 = {
  product: {
    code: "Codice",
    price: "Prezzo",
    sku: "SKU/Codice",
    on_sale: "In Saldo",
    choose_an_option: "Seleziona una opzione"
  },
  cart: {
    checkout: "Visualizza Carrello",
    "continue": "Continua",
    confirm: "Conferma Dati",
    optional: "optional",
    title: "Il mio carrello",
    total: "Totale",
    empty: "Il carrello \xE8 vuoto",
    buy: "Checkout",
    show_detail: "mostra dettagli",
    number_of_items: "Articoli",
    with_tax: "Iva Incl.",
    without_tax: "Senza Iva",
    back: "Torna allo store",
    table: {
      code: "Codice",
      name: "Prodotto",
      quantity: "Quantit\xE0",
      price: "Prezzo",
      total: "Totale",
      actions: "Azioni",
      note: "Note"
    },
    step: {
      next_payment: "Prossimo Step: Pagamento & Spedizione",
      next_send: "Prossimo Step: Acquista ",
      next_confirm: "Prossimo Step: Conferma Dati ",
      shipping_and_payment: "Pagamento & Spedizione",
      edit: "Modifica",
      edit_address: "Modifica Indirizzi",
      edit_payment_method: "Modifica pagamento",
      edit_shipping_and_payment: "Modifica"
    }
  },
  shipping: {
    free_label: "Gratuita",
    free: "Spedizione gratuita",
    free_from: "Spedizione gratuita per ordini superiori a :AMOUNT",
    method: "Metodo di spedizione",
    disclaimer: "Consegna gratuita in Italia , 7 euro Europa,per le altre nazioni contattaci"
  },
  items: {
    add: "Aggiungi al carrello",
    are_you_sure_to_remove: "Sei sicuro di voler rimuovere questo articolo dal carrello?",
    remove: "Rimuovi dal carrello"
  },
  alerts: {
    add_success: "Prodotto aggiunto al carrello",
    add_fail: "Impossibile aggiungere il prodotto al carrello",
    remove_success: "Prodotto rimosso dal carrello",
    remove_fail: "Impossibile rimuovere il prodotto dal carrello",
    cart_invalid: "Carrello non valido",
    cart_empty: "Il carrello \xE8 vuoto",
    order_success: "Ordine inviato correttamente",
    order_fail: "Impossibile inviare l'ordine",
    payment_fail: "Pagamento fallito",
    payment_already_paid: "Ordine Gi\xE0 pagato",
    payment_success: "Pagamento avvenuto con successo",
    payment_cancel: "La tua richiesta di pagamento \xE8 stato annullata",
    shipping_address_invalid: "Indirizzo di spedizione non valido<br> :ERROR",
    variant_unavailable: "La variante selezionata non \xE8 disponibile."
  },
  order: {
    are_you_sure_to_duplicate: "Sei sicuro di voler aggiungere  gli articoli di questo ordine al carrello?",
    guard: "Per proseguire \xE8 necessario essere registrati",
    success: "Ordine concluso con successo. ",
    reference: "Riferimento ordine: ",
    info: "Per qualsiasi informazione ci contatti inserendo nella richiesta il seguente numero ordine:",
    number: "Numero d'ordine",
    login: "Login",
    register: "Crea un nuovo account",
    title: "Ordine",
    date: "Data",
    duplicate: "Riordina articoli",
    back: "Torna al carrello",
    resume: "Riepilogo prodotti",
    addresses: "Indirizzi",
    totals: "Riepilogo costi",
    confirm: "Invia Ordine",
    payment: "Modalit\xE0 di pagamento",
    billing: "Indirizzo di fatturazione",
    billing_different_address: "L'indirizzo di fatturazione \xE8 uguale all'indirizzo di spedizione",
    shipping: "Indirizzo di spedizione",
    products_cost: "Costo dei prodotti",
    shipping_cost: "Spese di spedizione",
    tax_amount: "Vat",
    registered_user: "Utente Registrato",
    registered_user_login_message: "Effettua il login per richiamare i tuoi dati e completare pi\xF9 velocemente l'acquisto.",
    guest_checkout: "Checkout come ospite",
    guest_checkout_countinue: "Continua come Ospite",
    guest_checkout_message: "Non hai un account? Puoi passare al pagamento senza esserti registrato. Se vuoi, puoi registrarti dopo aver completato l'ordine, cos\xEC potrai usufruire delle procedure di pagamento pi\xF9 rapide e controllare tutti i dettagli del tuo acquisto..",
    vat_cost: "Iva",
    total_cost: "Totale ordine",
    items_added_to_cart: "Items added to cart",
    discount: {
      title: "Coupon sconto",
      insert: "Hai un codice di sconto? Inseriscilo qui.",
      valid: "Coupon valido: sconto %s",
      invalid: "Questo codice non \xE8 valido.",
      add: "Hai un codice di sconto?",
      enter: "Inserisci codice di sconto",
      apply: "Applica codice di sconto",
      "delete": "Elimina",
      delete_coupon: "Elimina Coupon",
      coupon_deleted: "Coupon rimosso dal carrello",
      are_you_sure_to_remove: "Sei sicuro di voler annullare il tuo codice di sconto?"
    }
  },
  payment: {
    title: "Esito del pagamento",
    pay: "Paga l'ordine",
    method: "Metodo di pagamento",
    paid: "Pagato",
    unpaid: "Non pagato",
    back: "Torna all'ordine",
    payment_fee: "Questo metodo di pagamento ha un costo aggiuntivo:"
  },
  address: {
    "new": "Aggiungi un nuovo indirizzo",
    fields: {
      street: "Via",
      number: "Numero civico",
      zip_code: "CAP",
      city: "Citt\xE0",
      province: "Provincia",
      country: "Nazione",
      phone: "Telefono",
      mobile: "Cellulare",
      email: "Email",
      vat: "Partita IVA"
    },
    save: "Salva"
  },
  dashboard: {
    orders: "Ordini",
    orders_empty: "Non ci sono ancora ordini, vai allo shop ",
    welcome: "Ciao",
    addresses: "Indirizzi",
    table: {
      products: "Prodotti",
      total: "Totale",
      payment: "Pagamento",
      paid: "Pagato",
      date: "Data",
      reorder: "Reorder"
    }
  },
  paypal: {
    items_total: "Totale prodotti"
  },
  wishlist: {
    title: "Wishlist",
    empty: "Non ci sono articoli preferiti",
    item_add_success: "Articolo aggiunta all lista preferiti",
    item_delete_success: "Articolo eliminato ",
    add_to_wishlist: "Aggiungi ai preferiti",
    add: "Aggiungi al carrello",
    are_you_sure_to_remove: "Sei sicuro di voler rimuovere questo articolo dai preferiti?",
    items: {
      remove: "Rimuovi dai preferiti",
      "delete": "Elimina"
    }
  }
};
const website = {
  all: "Tutti",
  cancel: "Annulla",
  city: "Citt\xE0",
  company: "Azienda",
  cookie: "Cookie Policy",
  country: "Nazione",
  close: "Chiudi",
  download: "SCARICA IL DOCUMENTO",
  email: "E-mail",
  employer: "Azienda",
  follow_us: "Seguici su",
  headquarter: "Sede",
  home: "Home",
  info_request: "Richiesta informazioni",
  info: "Info",
  message_email: "Messaggio",
  more_info: "Leggi",
  name: "Nome",
  firstname: "Nome",
  lastname: "Cognome",
  newsletters_placeholder: "Iscriviti alla newsletter",
  no_item_found: "Nessun elemento trovato",
  password: "Password",
  current_password: "Password corrente",
  phone: "Telefono",
  please_select: "Prego selezionare",
  privacy: "Privacy Policy",
  read_more: "Continua",
  regards: "Cordiali saluti",
  save: "Salva",
  see: "Vedi",
  send: "Invia",
  subject: "Oggetto",
  support: "repository",
  surname: "Cognome",
  pagination: "Pagina :x di :y",
  simple_pagination: "Pagina :x",
  products_view: "Vedi prodotti",
  explore: "Espolora",
  btn_shop_now: "Shop Now",
  btn_get_in_touch_to_find: "Contattaci per maggiori informazioni",
  btn_get_in_touch: "Contattaci",
  btn_no: "No",
  btn_yes: "Si",
  search_by: "Cerca per",
  ghost: {
    updated: "Valore aggiornato",
    forbidden: "Impossibile aggiornare il valore"
  },
  product: {
    download_pdf: "Scarica Scheda",
    contact_request: "Richiedi Preventivo",
    see_all: "Vedi prodotti",
    no_product_found: "Nessun prodotto trovato"
  },
  news: {
    latest: "Ultime News",
    share_on: "Condividi su"
  },
  paginator: {
    next: "Avanti",
    previous: "Indietro"
  },
  message: {
    contact_feedback: "Grazie per  aver inviato la tua richiesta",
    privacy: "Acconsento al trattamento dei dati",
    privacy_warning: "Prego selezionare Acconsento al trattamento dei dati",
    required_field: "I campi contrassegnati con (*) sono obbligatori",
    please_fill_all_required_field: "Prego compilare tutti i campi obbligatori (*)",
    product_request: "Richiesta informazioni per il prodotto",
    password: "La password deve avere  almeno 8 caratteri e deve contenere lettere maiuscole e minuscole, numeri e caratteri speciali",
    cookie: "Questo sito o gli strumenti terzi da questo utilizzati si avvalgono di cookie necessari al funzionamento ed utili alle finalit\xE0 illustrate nella cookie policy. Se vuoi saperne di pi\xF9 o negare il consenso a tutti o ad alcuni cookie, consulta la cookie policy. Cliccando su 'Accetto' o proseguendo la navigazione acconsenti all\u2019uso dei cookie.",
    cookie_accept: "Accetto",
    cookie_more_info: "Maggiori Informazioni"
  },
  mail_message: {
    contact: "Nuova richiesta informazioni da",
    firm: "Il team eraCms\xAE",
    greeting: "Ciao,",
    greeting_admin: "Gentile Amministratore,",
    subscribe_newsletter_subject: "Iscrizione alla Newsletter",
    subscribe_newsletter_text: "Nuova Iscrizione alla newsletter da:",
    subscribe_newsletter_feedback: "Benvenuto nella community eraCms e grazie per esserti iscritto alla nostra newsletter.",
    subscribe_newsletter_coupon_message: "Il tuo Welcome Gift Coupon"
  },
  pagetitle: {
    privacy: "Privacy Policy"
  }
};
const it = {
  store: store$1,
  website
};
const defaultLocale = "it";
class Localization {
  static getDefaultLocale() {
    let userLocalePreference = Localization.getUserLocalePreference();
    if (userLocalePreference) {
      return userLocalePreference;
    }
    if (navigator.language) {
      let browserLocale = navigator.language.split("-")[0];
      LocalStorageManager.setLocale(browserLocale);
      return browserLocale;
    }
    LocalStorageManager.setLocale(defaultLocale);
    return defaultLocale;
  }
  static getFallbackLocale() {
    return defaultLocale;
  }
  static getSupportedLocales() {
    return {
      it: "Italiano",
      en: "English",
      de: "Deutsch",
      es: "espa\xF1ol",
      fr: "fran\xE7ais",
      ru: "\u0440\u0443\u0441\u0441\u043A\u0438\u0439",
      zh: "\u7B80\u4F53\u4E2D\u6587"
    };
  }
  static getTranslationStrings() {
    let messages = {};
    const locales = new Object();
    locales.it = it;
    locales.en = en;
    Object.keys(Localization.getSupportedLocales()).forEach((key) => {
      if (!_.isUndefined(locales, key))
        messages[key] = locales[key];
    });
    return messages;
  }
  static getUserLocalePreference() {
    return LocalStorageManager.getLocale();
  }
  static setCurrentLocale(locale) {
    LocalStorageManager.setLocale(locale);
  }
}
const numberFormats = {
  "en": {
    currency: {
      style: "currency",
      currency: "EUR",
      notation: "standard"
    },
    decimal: {
      style: "decimal",
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    },
    percent: {
      style: "percent",
      useGrouping: false
    }
  },
  "it": {
    currency: {
      style: "currency",
      currency: "EUR",
      notation: "standard"
    },
    decimal: {
      style: "decimal",
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    },
    percent: {
      style: "percent",
      useGrouping: false
    }
  }
};
const i18n = createI18n({
  legacy: false,
  locale: Localization.getDefaultLocale(),
  fallBackLocale: Localization.getFallbackLocale(),
  messages: Localization.getTranslationStrings(),
  numberFormats
});
const _sfc_main$t = {
  props: ["icon", "cart_url", "counter", "isMobile"]
};
function _sfc_ssrRender$d(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  _push(`<a${ssrRenderAttrs(mergeProps({
    class: "nav-link dropdown-toggle",
    id: "shoppingDropdownMenuLink",
    "aria-haspopup": "true",
    "aria-expanded": "false"
  }, _attrs))}><i class="${ssrRenderClass(this.icon)}"></i><span style="${ssrRenderStyle(this.counter ? null : { display: "none" })}" class="shopping-cart-count badge bg-danger">${ssrInterpolate(this.counter)}</span></a>`);
}
const _sfc_setup$t = _sfc_main$t.setup;
_sfc_main$t.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/cart/partial/ShoppingCartIconComponent.vue");
  return _sfc_setup$t ? _sfc_setup$t(props, ctx) : void 0;
};
const cartIcon = /* @__PURE__ */ _export_sfc(_sfc_main$t, [["ssrRender", _sfc_ssrRender$d]]);
const _sfc_main$s = {
  __name: "ShoppingCartComponent",
  __ssrInlineRender: true,
  props: {
    icon: {
      type: String,
      required: true
    },
    cart_url: {
      type: String,
      required: true
    },
    cart: {
      type: Object
    }
  },
  setup(__props) {
    const prop = __props;
    const items = ref({});
    const counterItems = ref(0);
    const updateData = ({ cart_count, cart_items }) => {
      counterItems.value = cart_count;
      items.value = cart_items;
    };
    onMounted(() => {
      counterItems.value = prop.cart.cart_items_count;
      cartBus.on("ADD_ITEM_TO_CART", (payload) => {
        updateData(payload);
      });
      cartBus.on("DELETE_ITEM_FROM_CART", ({ cart_count }) => {
        counterItems.value = cart_count;
      });
    });
    return (_ctx, _push, _parent, _attrs) => {
      _push(`<ul${ssrRenderAttrs(mergeProps({ class: "shopping-cart-box" }, _attrs))}><li class="nav-item dropdown shopping-cart">`);
      _push(ssrRenderComponent(cartIcon, {
        href: __props.cart_url,
        counter: counterItems.value,
        icon: __props.icon
      }, null, _parent));
      _push(`</li></ul>`);
    };
  }
};
const _sfc_setup$s = _sfc_main$s.setup;
_sfc_main$s.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/cart/ShoppingCartComponent.vue");
  return _sfc_setup$s ? _sfc_setup$s(props, ctx) : void 0;
};
const cartHelper = {
  mixins: [notifier],
  data() {
    return {
      baseUrl: window.urlAjaxHandler + "/api/store/",
      hasError: false
    };
  },
  methods: {
    addProductToCart() {
      var _a;
      if (!((_a = this.store) == null ? void 0 : _a.getters.validateAddProductToCard())) {
        return false;
      }
      return HTTP.post(this.add_to_cart_url(), {
        product_id: this.product.id,
        quantity: this.quantity,
        product_variant_id: this.store.getters.getVariantId()
      }).then(this.refreshCart).catch((ex) => {
        var _a2, _b;
        let error = ((_b = (_a2 = ex == null ? void 0 : ex.response) == null ? void 0 : _a2.data) == null ? void 0 : _b.message) ? ex.response.data.message : ex.message;
        this.notifyError(error);
      });
    },
    updateItemQuantity(q, id) {
      return HTTP.post(this.update_url(), {
        id,
        quantity: q
      }).then((response) => {
        this.cart = response.data.data.cart;
      }).catch((ex) => {
        var _a, _b;
        let error = ((_b = (_a = ex == null ? void 0 : ex.response) == null ? void 0 : _a.data) == null ? void 0 : _b.message) ? ex.response.data.message : ex.message;
        this.notifyError(error);
      });
    },
    deleteItem(id) {
      return HTTP.post(this.delete_url(), { id }).then(this.updateCartItems).catch((e) => {
        this.notifyError(e);
      });
    },
    removeDiscount() {
      return HTTP.delete(this.delete_coupon_url()).then(this.updateCoupon).catch((e) => {
        this.notifyError(e);
      });
    },
    refreshCart({ data }) {
      cartBus.emit("ADD_ITEM_TO_CART", data.data);
      this.modalOpen = true;
    },
    gotToCart() {
      location.href = window.urlAjaxHandler + "/cart";
    },
    updateCartItems({ data }) {
      cartBus.emit("DELETE_ITEM_FROM_CART", data.data);
      this.notify(data.msg);
    },
    add_to_cart_url() {
      return `${this.baseUrl}cart-item-add`;
    },
    delete_url() {
      return `${this.baseUrl}cart-item-remove`;
    },
    delete_coupon_url() {
      return `${this.baseUrl}coupon-remove`;
    },
    update_url() {
      return `${this.baseUrl}cart-item-update`;
    },
    getProductTotalAmount(product) {
      return product.price * product.quantity;
    },
    calculateDiscount(product_total = 0) {
      if (this.cart.discount_type == "amount")
        return this.cart.discount_amount;
      if (this.cart.discount_type == "percent")
        return product_total * (this.cart.discount_amount / 100);
      return null;
    }
  }
};
const _sfc_main$r = {
  __name: "InputNumberComponent",
  __ssrInlineRender: true,
  props: {
    max: {
      type: Number,
      default: Infinity
    },
    min: {
      type: Number,
      default: 1
    },
    step: {
      type: Number,
      default: 1
    },
    qty: {
      type: Number,
      default: 1
    },
    hideDecreaseBtn: {
      type: Boolean,
      default: false
    },
    hideIncreaseBtn: {
      type: Boolean,
      default: false
    }
  },
  emits: ["update:modelValue"],
  setup(__props, { emit }) {
    const props = __props;
    const quantity = ref(props.qty);
    ref(null);
    const isActive = ref(false);
    return (_ctx, _push, _parent, _attrs) => {
      _push(`<div${ssrRenderAttrs(mergeProps({ class: "input-group" }, _attrs))}>`);
      if (!__props.hideDecreaseBtn) {
        _push(`<div class="input-group-prepend"><span class="input-group-text">-</span></div>`);
      } else {
        _push(`<!---->`);
      }
      _push(`<input${ssrRenderAttr("value", quantity.value)} type="number"${ssrRenderAttr("min", __props.min)}${ssrRenderAttr("max", __props.max)}${ssrRenderAttr("step", __props.step)} autocomplete="off" class="${ssrRenderClass([{ "text-danger": isActive.value }, "form-control text-center"])}">`);
      if (!__props.hideIncreaseBtn) {
        _push(`<div class="input-group-append"><span class="input-group-text">+</span></div>`);
      } else {
        _push(`<!---->`);
      }
      _push(`</div>`);
    };
  }
};
const _sfc_setup$r = _sfc_main$r.setup;
_sfc_main$r.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/BaseComponent/InputNumberComponent.vue");
  return _sfc_setup$r ? _sfc_setup$r(props, ctx) : void 0;
};
function useCoupon() {
  const url = "/api/store/validate-coupon";
  const url_delete = "/api/store/coupon-remove";
  const coupon = ref(null);
  const error = ref(null);
  useI18n();
  const compose_url = () => `${url}?code=${coupon.value}`;
  const addCoupon = () => {
    error.value = false;
    if (_.isEmpty(coupon.value)) {
      error.value = true;
      return;
    }
    validateCoupon();
  };
  const validateCoupon = () => {
    HTTP.get(compose_url()).then((response) => {
      if (response.data.status == "OK")
        location.reload();
    }).catch((ex) => {
      var _a, _b;
      error.value = true;
      let errorMessage = ((_b = (_a = ex == null ? void 0 : ex.response) == null ? void 0 : _a.data) == null ? void 0 : _b.message) ? ex.response.data.message : ex.message;
      notifyError(errorMessage);
    });
  };
  const removeDiscount = () => {
    return HTTP.delete(url_delete).then(this.updateCoupon).catch((ex) => {
      var _a, _b;
      let errorMessage = ((_b = (_a = ex == null ? void 0 : ex.response) == null ? void 0 : _a.data) == null ? void 0 : _b.message) ? ex.response.data.message : ex.message;
      notifyError(errorMessage);
    });
  };
  return { addCoupon, removeDiscount, error, coupon };
}
const _sfc_main$q = {
  __name: "CouponComponent",
  __ssrInlineRender: true,
  setup(__props) {
    const { coupon, error, addCoupon } = useCoupon();
    return (_ctx, _push, _parent, _attrs) => {
      _push(`<div${ssrRenderAttrs(mergeProps({ class: "card cart__discount box-shadow p-2" }, _attrs))}><a class="dark-grey-text d-flex justify-content-between" data-bs-toggle="collapse" href="#collapseCoupon" aria-expanded="false" aria-controls="collapseCoupon">${ssrInterpolate(_ctx.$t("store.order.discount.add"))} (${ssrInterpolate(_ctx.$t("store.cart.optional"))}) <span><i class="fas fa-chevron-down pt-1"></i></span></a><div id="collapseCoupon" class="collapse"><div class="row gy-2 my-2"><div class="col-12">`);
      if (unref(error)) {
        _push(`<div class="text-danger pb-1 cart__discount__error">${ssrInterpolate(_ctx.$t("store.order.discount.invalid"))}</div>`);
      } else {
        _push(`<!---->`);
      }
      _push(`<input id="coupon"${ssrRenderAttr("value", unref(coupon))} type="text" class="form-control font-weight-light"${ssrRenderAttr("placeholder", _ctx.$t("store.order.discount.enter"))}></div><div class="col-12"><a class="d-flex justify-content-center btn btn-success">${ssrInterpolate(_ctx.$t("store.order.discount.apply"))}</a></div></div></div></div>`);
    };
  }
};
const _sfc_setup$q = _sfc_main$q.setup;
_sfc_main$q.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/cart/CouponComponent.vue");
  return _sfc_setup$q ? _sfc_setup$q(props, ctx) : void 0;
};
function currencyFormatter() {
  const currency = ref(window.StoreConfig.currency);
  ref(window._LANG);
  function formatCurrency(value) {
    let amount = validateNumber(value);
    return new Intl.NumberFormat("it", {
      style: "currency",
      currency: currency.value
    }).format(amount);
  }
  function validateNumber(value) {
    if (isNaN(value))
      return 0;
    return value;
  }
  return { formatCurrency };
}
const _sfc_main$p = {
  name: "DisplayPriceComponent",
  props: {
    product: {
      type: Object,
      required: true
    }
  },
  setup() {
    const { formatCurrency } = currencyFormatter();
    return { formatCurrency };
  }
};
function _sfc_ssrRender$c(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  _push(`<div${ssrRenderAttrs(mergeProps({ class: "cart__product-box" }, _attrs))}>`);
  if ($props.product.full_price) {
    _push(`<del class="cart__price-full me-1">${ssrInterpolate($setup.formatCurrency($props.product.full_price))}</del>`);
  } else {
    _push(`<!---->`);
  }
  _push(`<span class="cart__product-price">${ssrInterpolate($setup.formatCurrency($props.product.price))}</span></div>`);
}
const _sfc_setup$p = _sfc_main$p.setup;
_sfc_main$p.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/cart/partial/DisplayPriceComponent.vue");
  return _sfc_setup$p ? _sfc_setup$p(props, ctx) : void 0;
};
const ProductPrice = /* @__PURE__ */ _export_sfc(_sfc_main$p, [["ssrRender", _sfc_ssrRender$c]]);
const _sfc_main$o = {
  components: { CouponComponent: _sfc_main$q, alertBox: AlertComponent, numberInput: _sfc_main$r, ProductPrice },
  mixins: [cartHelper],
  props: ["cartData", "cart_url"],
  setup() {
    const { formatCurrency } = currencyFormatter();
    return {
      formatCurrency
    };
  },
  data() {
    return {
      name: "1",
      items: {},
      cart: {}
    };
  },
  computed: {
    product_total: function() {
      let total = 0;
      return this.items.reduce((total2, p) => {
        return total2 + p.price * Math.abs(Math.ceil(p.quantity));
      }, total);
    },
    total: function() {
      return this.shipping_cost + this.product_total - this.discount_quantity;
    },
    shipping_cost: function() {
      return this.product_total < 100 ? 0 : 0;
    },
    discount_quantity: function() {
      return this.cart.discount_code ? this.calculateDiscount(this.product_total) : 0;
    },
    number_of_items: function() {
      let n_items = 0;
      return this.items.reduce((n_items2, p) => {
        this.updateItemQuantity(p.quantity, p.id);
        return n_items2 += Math.ceil(p.quantity);
      }, n_items);
    }
  },
  created() {
    this.cart = this.cartData;
    this.items = this.cart.cart_items;
  },
  methods: {
    updateCartItem(q = 1, item) {
      if (typeof q !== "number" || isNaN(q) || q < 1)
        q = 1;
      item.quantity = q;
      this.updateItemQuantity(q, item.id);
    },
    deleteCartItem(index, id) {
      let items = this.items;
      let self = this;
      let title = this.$t("store.items.remove");
      let msgHtml = "<h4>" + this.$t("store.items.are_you_sure_to_remove") + "</h4>";
      let btn_yes = this.$t("website.btn_yes");
      let btn_no = this.$t("website.btn_no");
      notifyConfirm(title, msgHtml, btn_yes, btn_no).then((result) => {
        if (result.isConfirmed) {
          items.splice(index, 1);
          self.deleteItem(id);
        }
      });
    },
    deleteCartCoupon() {
      let self = this;
      let msgHtml = "<h4>" + this.$t("store.order.discount.are_you_sure_to_remove") + "</h4>";
      let title = this.$t("store.order.discount.delete_coupon");
      Swal.fire({
        title,
        text: msgHtml,
        showCancelButton: true,
        confirmButtonText: this.$t("website.btn_yes"),
        cancelButtonText: this.$t("website.btn_no")
      }).then((result) => {
        if (result.isConfirmed) {
          self.removeDiscount();
        }
      });
    },
    updateCoupon({ data }) {
      this.notify(data.msg);
      this.cart.discount_quantity = 0;
      this.cart.discount_code = "";
    },
    itemTotal(item) {
      return item.price * Math.abs(Math.ceil(item.quantity));
    }
  }
};
function _sfc_ssrRender$b(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  const _component_alert_box = resolveComponent("alert-box");
  const _component_product_price = resolveComponent("product-price");
  const _component_number_input = resolveComponent("number-input");
  const _component_coupon_component = resolveComponent("coupon-component");
  if ($data.items.length == 0) {
    _push(`<div${ssrRenderAttrs(mergeProps({ class: "container mb-5" }, _attrs))}><div class="row"><div class="col-12">`);
    _push(ssrRenderComponent(_component_alert_box, { class: "text-center alert-color-4 d-flex align-items-center" }, {
      content: withCtx((_2, _push2, _parent2, _scopeId) => {
        if (_push2) {
          _push2(`<div${_scopeId}>${ssrInterpolate(_ctx.$t("store.cart.empty"))}</div>`);
        } else {
          return [
            createVNode("div", null, toDisplayString(_ctx.$t("store.cart.empty")), 1)
          ];
        }
      }),
      _: 1
    }, _parent));
    _push(`</div></div></div>`);
  } else {
    _push(`<div${ssrRenderAttrs(mergeProps({ class: "table-responsive" }, _attrs))}><div class="container"><div class="row"><div class="col-12 col-md-9"><div class="card card__cart box-shadow"><div class="table-responsive"><table class="table table-hover table-striped cart-resume"><thead><tr><th>${ssrInterpolate(_ctx.$t("store.cart.table.name"))}</th><th class="width-10">${ssrInterpolate(_ctx.$t("store.cart.table.quantity"))}</th><th class="cart__product-price">${ssrInterpolate(_ctx.$t("store.cart.total"))}</th><th class="cart__product-action"><span class="d-none d-lg-block">${ssrInterpolate(_ctx.$t("store.cart.table.actions"))}</span></th></tr></thead><tbody><!--[-->`);
    ssrRenderList($data.items, (item, index) => {
      _push(`<tr><td class="product-description"><div class="d-flex justify-content-start"><a${ssrRenderAttr("href", item.product.url)} class="d-none d-md-block"><img${ssrRenderAttr("src", item.image_thumb_url)} class="rounded me-1"></a><div class="ms-1"><small>${ssrInterpolate(item.code)}</small><br> ${ssrInterpolate(item.label)} `);
      _push(ssrRenderComponent(_component_product_price, { product: item }, null, _parent));
      _push(`</div></div></td><td class="product-quantity">`);
      _push(ssrRenderComponent(_component_number_input, {
        modelValue: item.quantity,
        "onUpdate:modelValue": ($event) => item.quantity = $event,
        "hide-decrease-btn": false,
        "hide-increase-btn": false,
        qty: parseInt(item.quantity),
        max: item.product.max_quantity,
        min: item.product.min_quantity,
        step: item.product.quantity_step,
        class: "input-group-sm",
        onChangeQuantity: ($event) => $options.updateCartItem(item.quantity, item),
        onKeyup: ($event) => $options.updateCartItem(item.quantity, item)
      }, null, _parent));
      _push(`</td><td><div class="product-price-total">${ssrInterpolate($setup.formatCurrency($options.itemTotal(item)))}</div></td><td class="text-center product-action"><i class="fas fa-trash"></i></td></tr>`);
    });
    _push(`<!--]--></tbody></table></div></div></div><div class="col-12 col-md-3"><div class="card cart-summary box-shadow p-2"><div class="cart-summary-line cart-item"><span class="label">${ssrInterpolate($options.number_of_items)} ${ssrInterpolate(_ctx.$t("store.cart.number_of_items"))}</span><span class="value">${ssrInterpolate($setup.formatCurrency($options.product_total))}</span></div>`);
    if ($data.cart.discount_code) {
      _push(`<div class="cart-summary-line cart-discount"><span class="label">${ssrInterpolate(_ctx.$t("store.order.discount.title"))}<br><strong>${ssrInterpolate($data.cart.discount_label)}</strong></span><span class="value">${ssrInterpolate($setup.formatCurrency($options.discount_quantity))}<br><a href="" class="text-danger">${ssrInterpolate(_ctx.$t("store.order.discount.delete"))}</a></span></div>`);
    } else {
      _push(`<!---->`);
    }
    if ($options.shipping_cost) {
      _push(`<div class="cart-summary-line cart-ship"><span class="label">${ssrInterpolate(_ctx.$t("store.order.shipping_cost"))}</span><span class="value">${ssrInterpolate($setup.formatCurrency($options.shipping_cost))}</span></div>`);
    } else {
      _push(`<!---->`);
    }
    _push(`<div class="cart-summary-totals"><div class="cart-summary-line cart-total"><span class="label">${ssrInterpolate(_ctx.$t("store.cart.total"))}\xA0(${ssrInterpolate(_ctx.$t("store.cart.with_tax"))})</span><span class="value">${ssrInterpolate($setup.formatCurrency($options.total))}</span></div></div>`);
    if ($data.cart.order_is_placeable) {
      _push(`<a class="btn btn-accent mt-2"${ssrRenderAttr("href", $props.cart_url)}>${ssrInterpolate(_ctx.$t("store.cart.buy"))}</a>`);
    } else {
      _push(`<!---->`);
    }
    _push(`</div>`);
    _push(ssrRenderComponent(_component_coupon_component, null, null, _parent));
    _push(`</div></div></div></div>`);
  }
}
const _sfc_setup$o = _sfc_main$o.setup;
_sfc_main$o.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/cart/CartResumeComponent.vue");
  return _sfc_setup$o ? _sfc_setup$o(props, ctx) : void 0;
};
const CartResume = /* @__PURE__ */ _export_sfc(_sfc_main$o, [["ssrRender", _sfc_ssrRender$b]]);
const _sfc_main$n = {
  __name: "ModalComponent",
  __ssrInlineRender: true,
  props: {
    show: { required: true },
    preventBackgroundScrolling: { default: true }
  },
  emits: ["close"],
  setup(__props, { emit }) {
    const props = __props;
    watch(
      () => props.show,
      (status) => {
        if (status) {
          props.preventBackgroundScrolling && document.body.style.setProperty("overflow", "hidden");
        } else {
          props.preventBackgroundScrolling && document.body.style.removeProperty("overflow");
        }
      },
      { immediate: true }
    );
    const dismiss = () => emit("close");
    onMounted(() => {
      const escapeHandler = (e) => {
        if (e.key === "Escape" && props.show) {
          dismiss();
        }
      };
      document.addEventListener("keydown", escapeHandler);
    });
    return (_ctx, _push, _parent, _attrs) => {
      _push(`<div${ssrRenderAttrs(mergeProps({
        style: __props.show ? null : { display: "none" },
        class: "vue-modal-backdrop"
      }, _attrs))}><div class="vue-modal"><div class="vue-modal-header"><h5 class="vue-modal-header-caption">`);
      ssrRenderSlot(_ctx.$slots, "modal-header", {}, () => {
        _push(` Modal Header `);
      }, _push, _parent);
      _push(`</h5></div><div class="vue-modal-body">`);
      ssrRenderSlot(_ctx.$slots, "modal-body", {}, null, _push, _parent);
      _push(`</div><div class="d-grid vue-modal-footer">`);
      ssrRenderSlot(_ctx.$slots, "modal-footer", { closeModal: dismiss }, () => {
        _push(`<button type="button" class="btn btn-primary"> Close </button>`);
      }, _push, _parent);
      _push(`</div><i class="fas fa-times fa-1x vue-modal-close"></i></div></div>`);
    };
  }
};
const _sfc_setup$n = _sfc_main$n.setup;
_sfc_main$n.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/BaseComponent/ModalComponent.vue");
  return _sfc_setup$n ? _sfc_setup$n(props, ctx) : void 0;
};
const _sfc_main$m = {
  components: { confirmModal: _sfc_main$n, numberInput: _sfc_main$r },
  mixins: [cartHelper],
  props: {
    product: Object,
    max: {
      type: Number,
      default: Infinity
    },
    min: {
      type: Number,
      default: 0
    },
    step: {
      type: Number,
      default: 1
    },
    qty: {
      type: Number,
      default: 1
    },
    value: {
      type: Number,
      default: 1
    }
  },
  setup() {
    const store2 = inject("store");
    const { formatCurrency } = currencyFormatter();
    return {
      formatCurrency,
      store: store2
    };
  },
  data() {
    return {
      quantity: {
        type: Number,
        default: 1
      },
      modalOpen: false,
      modalContent: {},
      cartItem: {}
    };
  },
  created() {
    this.quantity = this.value ? this.value : this.min;
  },
  mounted() {
    cartBus.on("ADD_ITEM_TO_CART", ({ cart_count, cart_items }) => {
      this.counterItems = _.isUndefined(cart_count) ? 1 : cart_count;
      this.updateModal(cart_items);
    });
  },
  methods: {
    update(q) {
      this.quantity = this.round(q, this.step);
      this.$refs.control.quantity = this.quantity;
      this.$refs.control.isActive = false;
    },
    round(value, step) {
      step || (step = 1);
      let inv = 1 / step;
      return Math.round(value * inv) / inv;
    },
    updateModal(cart_items) {
      if (this.store.getters.getVariantId()) {
        this.cartItem = cart_items.find((obj) => obj.product_variant_id === this.store.getters.getVariantId());
      } else
        this.cartItem = cart_items.find((obj) => obj.product_id === this.product.id);
    }
  }
};
function _sfc_ssrRender$a(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  const _component_number_input = resolveComponent("number-input");
  const _component_confirm_modal = resolveComponent("confirm-modal");
  _push(`<div${ssrRenderAttrs(mergeProps({ class: "form col-12 col-sm-8 col-xl-7" }, _attrs))}><div class="product-page-add">`);
  ssrRenderSlot(_ctx.$slots, "label", {}, null, _push, _parent);
  _push(`<div class="product-page-add-input">`);
  _push(ssrRenderComponent(_component_number_input, {
    ref: "control",
    modelValue: $data.quantity,
    "onUpdate:modelValue": ($event) => $data.quantity = $event,
    modelModifiers: { number: true },
    min: $props.min,
    max: $props.max,
    qty: $props.value,
    step: $props.step
  }, null, _parent));
  _push(`</div><a href="#" class="${ssrRenderClass([{ disabled: !$setup.store.getters.validateAddProductToCard() }, "product-page-add-button btn btn-primary btn-block"])}">`);
  ssrRenderSlot(_ctx.$slots, "btn_label", {}, null, _push, _parent);
  _push(`</a></div>`);
  _push(ssrRenderComponent(_component_confirm_modal, {
    show: $data.modalOpen,
    onClose: ($event) => $data.modalOpen = false
  }, {
    "modal-header": withCtx((_2, _push2, _parent2, _scopeId) => {
      if (_push2) {
        _push2(`${ssrInterpolate(_ctx.$t("store.alerts.add_success"))}`);
      } else {
        return [
          createTextVNode(toDisplayString(_ctx.$t("store.alerts.add_success")), 1)
        ];
      }
    }),
    "modal-body": withCtx((_2, _push2, _parent2, _scopeId) => {
      if (_push2) {
        _push2(`<div class="shopping-cart-item-preview d-flex my-3"${_scopeId}>`);
        if ($data.cartItem.image_thumb_url) {
          _push2(`<img${ssrRenderAttr("src", $data.cartItem.image_thumb_url)} class="shopping-cart-image-preview"${_scopeId}>`);
        } else {
          _push2(`<!---->`);
        }
        _push2(`<div class="shopping-cart-item-body-preview ms-2"${_scopeId}><b${_scopeId}>#${ssrInterpolate($data.cartItem.code)} - ${ssrInterpolate($data.cartItem.label)}</b><div${_scopeId}>Qt:${ssrInterpolate($data.cartItem.quantity)}</div><div${_scopeId}>${ssrInterpolate(_ctx.$t("store.cart.table.price"))} : ${ssrInterpolate($setup.formatCurrency(_ctx.getProductTotalAmount($data.cartItem)))} (${ssrInterpolate($setup.formatCurrency($data.cartItem.price))}) </div></div></div>`);
      } else {
        return [
          createVNode("div", { class: "shopping-cart-item-preview d-flex my-3" }, [
            $data.cartItem.image_thumb_url ? (openBlock(), createBlock("img", {
              key: 0,
              src: $data.cartItem.image_thumb_url,
              class: "shopping-cart-image-preview"
            }, null, 8, ["src"])) : createCommentVNode("", true),
            createVNode("div", { class: "shopping-cart-item-body-preview ms-2" }, [
              createVNode("b", null, "#" + toDisplayString($data.cartItem.code) + " - " + toDisplayString($data.cartItem.label), 1),
              createVNode("div", null, "Qt:" + toDisplayString($data.cartItem.quantity), 1),
              createVNode("div", null, toDisplayString(_ctx.$t("store.cart.table.price")) + " : " + toDisplayString($setup.formatCurrency(_ctx.getProductTotalAmount($data.cartItem))) + " (" + toDisplayString($setup.formatCurrency($data.cartItem.price)) + ") ", 1)
            ])
          ])
        ];
      }
    }),
    "modal-footer": withCtx(({ closeModal }, _push2, _parent2, _scopeId) => {
      if (_push2) {
        _push2(`<button type="button" class="btn btn-primary my-2"${_scopeId}>${ssrInterpolate(_ctx.$t("store.cart.continue"))}</button><button type="button" class="btn btn-accent"${_scopeId}>${ssrInterpolate(_ctx.$t("store.cart.checkout"))}</button>`);
      } else {
        return [
          createVNode("button", {
            type: "button",
            class: "btn btn-primary my-2",
            onClick: closeModal
          }, toDisplayString(_ctx.$t("store.cart.continue")), 9, ["onClick"]),
          createVNode("button", {
            type: "button",
            class: "btn btn-accent",
            onClick: withModifiers(_ctx.gotToCart, ["prevent"])
          }, toDisplayString(_ctx.$t("store.cart.checkout")), 9, ["onClick"])
        ];
      }
    }),
    _: 1
  }, _parent));
  _push(`</div>`);
}
const _sfc_setup$m = _sfc_main$m.setup;
_sfc_main$m.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/cart/AddToCartComponent.vue");
  return _sfc_setup$m ? _sfc_setup$m(props, ctx) : void 0;
};
const CartAddItem = /* @__PURE__ */ _export_sfc(_sfc_main$m, [["ssrRender", _sfc_ssrRender$a]]);
const _sfc_main$l = {
  __name: "ProductPrice",
  __ssrInlineRender: true,
  props: {
    product: {
      type: Object,
      required: true
    }
  },
  setup(__props) {
    const { formatCurrency } = currencyFormatter();
    return (_ctx, _push, _parent, _attrs) => {
      _push(`<!--[-->`);
      if (__props.product.full_price) {
        _push(`<del class="product-page-price-full">${ssrInterpolate(unref(formatCurrency)(__props.product.full_price))}</del>`);
      } else {
        _push(`<!---->`);
      }
      _push(`<span class="product-page-price-final">${ssrInterpolate(unref(formatCurrency)(__props.product.price))}</span><!--]-->`);
    };
  }
};
const _sfc_setup$l = _sfc_main$l.setup;
_sfc_main$l.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/product/partial/ProductPrice.vue");
  return _sfc_setup$l ? _sfc_setup$l(props, ctx) : void 0;
};
const _sfc_main$k = {
  __name: "ProductDescription",
  __ssrInlineRender: true,
  props: {
    product: {
      type: Object,
      required: true
    }
  },
  setup(__props) {
    return (_ctx, _push, _parent, _attrs) => {
      _push(`<!--[--><h1 class="text-primary product-page-title">${ssrInterpolate(__props.product.title)}</h1><h5 class="text-color-4 product-page-code">${ssrInterpolate(_ctx.$t("store.product.sku"))}: ${ssrInterpolate(__props.product.code)}</h5><div class="product-page-description">${__props.product.description}</div><!--]-->`);
    };
  }
};
const _sfc_setup$k = _sfc_main$k.setup;
_sfc_main$k.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/product/partial/ProductDescription.vue");
  return _sfc_setup$k ? _sfc_setup$k(props, ctx) : void 0;
};
const _sfc_main$j = {
  props: {
    items: {
      type: Object
    },
    index: {
      type: Number
    },
    selectedCombination: {
      type: Array
    }
  },
  methods: {
    is_selected(item) {
      return this.selectedCombination ? this.selectedCombination[this.index] == item.id : null;
    },
    setItem(item) {
      cartBus.emit("SET_VARIANT_ATTRIBUTE", { item, index: this.index });
    }
  }
};
function _sfc_ssrRender$9(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  _push(`<div${ssrRenderAttrs(mergeProps({ class: "d-flex gap-2 justify-items-center product-combinations-list" }, _attrs))}><!--[-->`);
  ssrRenderList($props.items, (item) => {
    _push(`<div class="${ssrRenderClass([{ active: $options.is_selected(item) }, "product-combinations-list-item"])}"><div class="product-combinations-list-color" style="${ssrRenderStyle("background-color:" + item.color)}"></div></div>`);
  });
  _push(`<!--]--></div>`);
}
const _sfc_setup$j = _sfc_main$j.setup;
_sfc_main$j.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/product/variant/CombinationColorComponet.vue");
  return _sfc_setup$j ? _sfc_setup$j(props, ctx) : void 0;
};
const ColorComponent = /* @__PURE__ */ _export_sfc(_sfc_main$j, [["ssrRender", _sfc_ssrRender$9]]);
const _sfc_main$i = {
  props: {
    items: {
      type: Object
    },
    index: {
      type: Number
    },
    selectedCombination: {
      type: Array
    },
    variants: {
      type: Array
    }
  },
  methods: {
    is_selected(item) {
      return this.selectedCombination ? this.selectedCombination[this.index] == item.id : null;
    },
    is_available(item) {
      if (!this.selectedCombination)
        return false;
      let path = this.selectedCombination.join("_");
      if (this.selectedCombination[this.index] == item.id) {
        let a = this.variants.find((element) => element.combination_path == path);
        if (_.isUndefined(a))
          return true;
      }
      return false;
    },
    setItem(item) {
      cartBus.emit("SET_VARIANT_ATTRIBUTE", { item, index: this.index });
    }
  }
};
function _sfc_ssrRender$8(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  _push(`<div${ssrRenderAttrs(mergeProps({ class: "d-flex gap-2 justify-items-center product-combinations-list" }, _attrs))}><!--[-->`);
  ssrRenderList($props.items, (item) => {
    _push(`<div class="${ssrRenderClass([{ active: $options.is_selected(item), "unavailable": $options.is_available(item) }, "product-combinations-list-item"])}">${ssrInterpolate(item.label)}</div>`);
  });
  _push(`<!--]--></div>`);
}
const _sfc_setup$i = _sfc_main$i.setup;
_sfc_main$i.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/product/variant/CombinationTextComponent.vue");
  return _sfc_setup$i ? _sfc_setup$i(props, ctx) : void 0;
};
const TextComponent = /* @__PURE__ */ _export_sfc(_sfc_main$i, [["ssrRender", _sfc_ssrRender$8]]);
const _sfc_main$h = {
  props: {
    items: {
      type: Object
    },
    index: {
      type: Number
    },
    selectedCombination: {
      type: Array
    },
    variants: {
      type: Array
    },
    label: {
      type: String
    }
  },
  data() {
    return {
      selected: this.selectedCombination[this.index]
    };
  },
  methods: {
    setItem(event) {
      let item = this.items.find((el) => el.id == event.target.value);
      cartBus.emit("SET_VARIANT_ATTRIBUTE", { item, index: this.index });
    }
  }
};
function _sfc_ssrRender$7(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  _push(`<div${ssrRenderAttrs(mergeProps({ class: "d-flex gap-2 justify-items-center product-combinations-dropdown" }, _attrs))}>`);
  if ($props.label) {
    _push(`<label class="h5 font-weight-bold text-muted my-2">${ssrInterpolate($props.label)}</label>`);
  } else {
    _push(`<!---->`);
  }
  _push(`<select class="form-select"${ssrRenderAttr("value", $data.selected)}><option value="">${ssrInterpolate(_ctx.$t("store.product.choose_an_option"))}</option><!--[-->`);
  ssrRenderList($props.items, (option) => {
    _push(`<option${ssrIncludeBooleanAttr(option.id === _ctx.modelValue) ? " selected" : ""}${ssrRenderAttr("value", option.id)}>${ssrInterpolate(option.label)}</option>`);
  });
  _push(`<!--]--></select></div>`);
}
const _sfc_setup$h = _sfc_main$h.setup;
_sfc_main$h.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/product/variant/CombinationDropdownComponent.vue");
  return _sfc_setup$h ? _sfc_setup$h(props, ctx) : void 0;
};
const DropdownComponent = /* @__PURE__ */ _export_sfc(_sfc_main$h, [["ssrRender", _sfc_ssrRender$7]]);
const _sfc_main$g = {
  props: {
    item: {
      type: Object
    },
    attribute: {
      type: String
    }
  }
};
function _sfc_ssrRender$6(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  _push(`<h5${ssrRenderAttrs(mergeProps({ class: "text-primary" }, _attrs))}>${ssrInterpolate($props.item.label)}: ${ssrInterpolate($props.attribute)}</h5>`);
}
const _sfc_setup$g = _sfc_main$g.setup;
_sfc_main$g.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/product/variant/CombinationGroup.vue");
  return _sfc_setup$g ? _sfc_setup$g(props, ctx) : void 0;
};
const CombinationGroupHeader = /* @__PURE__ */ _export_sfc(_sfc_main$g, [["ssrRender", _sfc_ssrRender$6]]);
const _sfc_main$f = {
  name: "CombinationTableComponent.",
  components: {
    ProductPrice: _sfc_main$l
  },
  setup() {
    const store2 = inject("store");
    return {
      store: store2
    };
  }
};
function _sfc_ssrRender$5(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  const _component_product_price = resolveComponent("product-price");
  _push(`<!--[-->`);
  ssrRenderList($setup.store.getters.getVariants(), (variant, index) => {
    var _a;
    _push(`<div class="${ssrRenderClass([{
      active: $setup.store.getters.getVariantId() === variant.id,
      disabled: $setup.store.getters.variantIsOutOStock(variant)
    }, "product-variant"])}"><div class="product-variant-item">`);
    if (variant.code) {
      _push(`<span>${ssrInterpolate(variant.code)} - </span>`);
    } else {
      _push(`<!---->`);
    }
    _push(`${ssrInterpolate(variant.combination_label)}</div><div class="product-variant-price">`);
    _push(ssrRenderComponent(_component_product_price, { product: variant }, null, _parent));
    _push(`</div><div class="product-variant-status">`);
    if ($setup.store.getters.variantIsOutOStock(variant)) {
      _push(`<i class="fas fa-times text-danger"></i>`);
    } else if (((_a = $setup.store.state.variant) == null ? void 0 : _a.id) === variant.id) {
      _push(`<i class="fas fa-check-circle"></i>`);
    } else {
      _push(`<!---->`);
    }
    _push(`</div></div>`);
  });
  _push(`<!--]-->`);
}
const _sfc_setup$f = _sfc_main$f.setup;
_sfc_main$f.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/product/variant/CombinationTableComponent.vue");
  return _sfc_setup$f ? _sfc_setup$f(props, ctx) : void 0;
};
const CombinationTableComponent = /* @__PURE__ */ _export_sfc(_sfc_main$f, [["ssrRender", _sfc_ssrRender$5]]);
const _sfc_main$e = {
  components: { ColorComponent, TextComponent, DropdownComponent, CombinationGroupHeader, CombinationTableComponent },
  props: {
    combinations: {
      type: Object
    }
  },
  data() {
    return {
      selectedItem: [],
      currentItem: {},
      isUnselected: false
    };
  },
  methods: {
    setCombination(item, index) {
      if (!item) {
        this.store.state.selectItemPath[index] = "";
        this.setCurrentItem();
      } else {
        this.store.setters.setSelectedItemPath(index, item);
        this.setCurrentItem();
      }
    },
    setCurrentItem() {
      let selectedVariant = this.variants.find((element) => element.combination_path == this.store.getters.getSelectedItemPath());
      if (_.isUndefined(selectedVariant)) {
        this.store.setters.setVariant("");
      } else {
        this.store.setters.setVariant(selectedVariant);
      }
      this.isUnselected = _.isUndefined(this.store.state.variant);
    },
    getCurrentAttribute(group, index) {
      if (_.isEmpty(this.selectedItem)) {
        return "";
      }
      let attribute = group.attributes.find(
        (element) => element.id === this.selectedItem[index]
      );
      return attribute ? attribute.label : "";
    }
  },
  computed: {
    selectedCombination() {
      return this.store.state.selectItemPath;
    }
  },
  setup() {
    const store2 = inject("store");
    const groups = computed(() => {
      return store2.getters.getCombinations().groups;
    });
    const variants = computed(() => {
      return store2.getters.getCombinations().variants;
    });
    return {
      store: store2,
      groups,
      variants
    };
  },
  mounted() {
    this.selectedItem[0] = 2;
    window.cartBus.on("SET_VARIANT_ATTRIBUTE", ({ item, index }) => {
      this.setCombination(item, index);
    });
  }
};
function _sfc_ssrRender$4(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  const _component_combination_table_component = resolveComponent("combination-table-component");
  const _component_combination_group_header = resolveComponent("combination-group-header");
  _push(`<div${ssrRenderAttrs(mergeProps({ class: "mb-3" }, _attrs))}>`);
  if ($setup.groups.length > 2) {
    _push(ssrRenderComponent(_component_combination_table_component, null, null, _parent));
  } else {
    _push(`<!--[-->`);
    ssrRenderList($setup.groups, (group, index) => {
      _push(`<div class="product-combinations">`);
      _push(ssrRenderComponent(_component_combination_group_header, {
        item: group,
        attribute: $options.getCurrentAttribute(group, index)
      }, null, _parent));
      ssrRenderVNode(_push, createVNode(resolveDynamicComponent(group.type + "-component"), {
        items: group.attributes,
        index,
        variants: $setup.variants,
        "selected-combination": $options.selectedCombination
      }, null), _parent);
      _push(`</div>`);
    });
    _push(`<!--]-->`);
  }
  if ($setup.store.getters.variantIsOutOStock($setup.store.state.variant)) {
    _push(`<div class="p-1 mt-2 bg-accent text-white">${_ctx.$t("store.alerts.variant_unavailable")}</div>`);
  } else {
    _push(`<!---->`);
  }
  _push(`</div>`);
}
const _sfc_setup$e = _sfc_main$e.setup;
_sfc_main$e.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/product/variant/ProductCombinationComponet.vue");
  return _sfc_setup$e ? _sfc_setup$e(props, ctx) : void 0;
};
const ProductCombination = /* @__PURE__ */ _export_sfc(_sfc_main$e, [["ssrRender", _sfc_ssrRender$4]]);
const state = reactive({ product: {}, status: {}, variant: {}, image: null });
const setters = {
  init(data) {
    var _a;
    state.product = data;
    state.image = data.image_url;
    state.selectItemPath = [];
    if ((_a = state.product) == null ? void 0 : _a.combinations)
      setters.initDefaultVariant();
  },
  setVariant(variant) {
    state.variant = getters.getVariants().find((x) => x.id === variant.id);
  },
  setSelectedItemPath(index, attribute) {
    state.selectItemPath[index] = attribute.id;
  },
  initDefaultVariant() {
    if (getters.hasVariant()) {
      let variantDefault = getters.getVariants().find((x) => x.is_default === 1);
      if (!variantDefault)
        variantDefault = getters.getVariants()[0];
      setters.setVariant(variantDefault);
      state.selectItemPath = variantDefault.combination_path.split("_");
    }
  }
};
const getters = {
  price() {
    return state.variant ? state.variant.price : state.product.price;
  },
  getProductItemForPrice() {
    return !_.isEmpty(state.variant) ? state.variant : state.product;
  },
  getVariant() {
    return state.variant;
  },
  getVariantId() {
    var _a;
    return (_a = state.variant) == null ? void 0 : _a.id;
  },
  getVariantCombinationPath() {
    var _a;
    return (_a = state.variant) == null ? void 0 : _a.combination_path;
  },
  getSelectedItemPath() {
    return state.selectItemPath.join("_");
  },
  getImage() {
    var _a, _b;
    return ((_a = getters.getVariant()) == null ? void 0 : _a.image_url) ? (_b = getters.getVariant()) == null ? void 0 : _b.image_url : state.image;
  },
  getCombinations() {
    var _a;
    return (_a = state.product) == null ? void 0 : _a.combinations;
  },
  hasVariant() {
    var _a, _b, _c;
    if (!getters.getCombinations())
      return 0;
    return ((_c = (_b = (_a = state.product) == null ? void 0 : _a.combinations) == null ? void 0 : _b.variants) == null ? void 0 : _c.length) > 0;
  },
  getVariants() {
    var _a, _b;
    return (_b = (_a = state.product) == null ? void 0 : _a.combinations) == null ? void 0 : _b.variants;
  },
  variantIsOutOStock(variant) {
    if (!variant)
      return true;
    return variant.quantity === 0 || variant.available_for_order === 0;
  },
  validateAddProductToCard() {
    if (getters.hasVariant()) {
      if (getters.getVariantId()) {
        return !this.variantIsOutOStock(state.variant);
      }
      return false;
    }
    return true;
  }
};
const store = { state, setters, getters };
const stateWishlist = reactive({
  wishlist_items: {},
  selectedItem: null,
  quantity: {
    type: Number,
    default: 1
  },
  item_note: "",
  updateItem(id) {
    this.wishlist_items = this.wishlist_items.filter((item) => item.id !== id);
  }
});
function useWishlist() {
  const baseWishlistUrl = `${window.urlAjaxHandler}/api/wishlist`;
  const { t } = useI18n();
  const deleteWishlistItem = (id) => {
    let msgHtml = "<h4>" + t("store.wishlist.are_you_sure_to_remove") + "</h4>";
    let title = t("store.wishlist.items.remove");
    let btn_yes = t("website.btn_yes");
    let btn_no = t("website.btn_no");
    notifyConfirm(title, msgHtml, btn_yes, btn_no).then((result) => {
      if (result.isConfirmed) {
        deleteItemFromWishlist(id);
      } else if (result.isDenied)
        ;
    });
  };
  const addProductToWishlist = async (quantity = 1) => {
    var _a, _b;
    try {
      const response = await HTTP.post(`${baseWishlistUrl}/add_item`, {
        product_code: store.state.product.code,
        quantity,
        product_variant_id: store.getters.getVariantId(),
        note: _.get(this, "item_note", null)
      });
      notify(response.data.message);
    } catch (ex) {
      let error = ((_b = (_a = ex == null ? void 0 : ex.response) == null ? void 0 : _a.data) == null ? void 0 : _b.message) ? ex.response.data.message : ex.message;
      notifyError(error);
    }
  };
  const deleteItemFromWishlist = async (id) => {
    var _a, _b;
    try {
      const result = await HTTP.post(`${baseWishlistUrl}/delete_item`, { id });
      stateWishlist.updateItem(id);
      return updateWishlistItems(result);
    } catch (ex) {
      let error = ((_b = (_a = ex == null ? void 0 : ex.response) == null ? void 0 : _a.data) == null ? void 0 : _b.message) ? ex.response.data.message : ex.message;
      notifyError(error);
    }
  };
  const updateWishlistItems = ({ data }) => {
    notify(data.message);
  };
  return { updateWishlistItems, addProductToWishlist, deleteItemFromWishlist, deleteWishlistItem, stateWishlist };
}
const _sfc_main$d = {
  __name: "WishlistAddButton",
  __ssrInlineRender: true,
  props: {
    product: {
      type: Object,
      required: true
    },
    label: {
      type: String,
      default: "",
      required: false
    },
    iconStyle: {
      type: String,
      default: "fa-2x text-danger",
      required: false
    }
  },
  setup(__props) {
    useWishlist();
    const showButton = ref(false);
    onMounted(() => {
      showButton.value = window.StoreConfig.wishlist;
    });
    return (_ctx, _push, _parent, _attrs) => {
      if (showButton.value) {
        _push(`<a${ssrRenderAttrs(mergeProps({
          href: "#",
          class: "mt-2 d-block"
        }, _attrs))}><i class="fa-solid fa-star me-1"></i>`);
        ssrRenderSlot(_ctx.$slots, "default", {}, null, _push, _parent);
        _push(`</a>`);
      } else {
        _push(`<!---->`);
      }
    };
  }
};
const _sfc_setup$d = _sfc_main$d.setup;
_sfc_main$d.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/wishlist/WishlistAddButton.vue");
  return _sfc_setup$d ? _sfc_setup$d(props, ctx) : void 0;
};
const _sfc_main$c = {
  components: {
    WishlistAddButton: _sfc_main$d,
    ProductPrice: _sfc_main$l,
    ProductDescription: _sfc_main$k,
    CartAddItem,
    ProductCombination
  },
  props: {
    product: {
      type: Object
    }
  },
  setup(props) {
    const store2 = inject("store");
    store2.setters.init(props.product);
    return { store: store2 };
  }
};
function _sfc_ssrRender$3(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  const _component_product_description = resolveComponent("product-description");
  const _component_product_price = resolveComponent("product-price");
  const _component_product_combination = resolveComponent("product-combination");
  const _component_cart_add_item = resolveComponent("cart-add-item");
  const _component_wishlist_add_button = resolveComponent("wishlist-add-button");
  _push(`<!--[--><div class="col-12 col-lg-6 order-lg-1 my-2 my-lg-0 product-page-image p-0 m-0 position-relative">`);
  if ($setup.store.getters.getImage()) {
    _push(`<img class="img-fluid"${ssrRenderAttr("src", $setup.store.getters.getImage())}${ssrRenderAttr("alt", $props.product.display_label)}>`);
  } else {
    _push(`<!---->`);
  }
  if ($props.product.on_sale) {
    _push(`<div class="products__card-on-sale">${ssrInterpolate(_ctx.$t("store.product.on_sale"))}</div>`);
  } else {
    _push(`<!---->`);
  }
  _push(`</div><div class="col-12 col-lg-6 order-lg-2"><div class="product-page-card">`);
  _push(ssrRenderComponent(_component_product_description, { product: $props.product }, null, _parent));
  if ($setup.store.getters.getVariant()) {
    _push(`<div class="h4 product-page-price my-3">`);
    _push(ssrRenderComponent(_component_product_price, {
      product: $setup.store.getters.getProductItemForPrice()
    }, null, _parent));
    _push(`</div>`);
  } else {
    _push(`<!---->`);
  }
  if ($setup.store.getters.getVariant()) {
    _push(`<div class="h3">${ssrInterpolate($setup.store.state.variant.combination_label)}</div>`);
  } else {
    _push(`<!---->`);
  }
  _push(ssrRenderComponent(_component_product_combination, null, null, _parent));
  _push(`<div class="product-page-add-to-card">`);
  _push(ssrRenderComponent(_component_cart_add_item, {
    ref: "v100",
    product: $props.product,
    min: $props.product.min_quantity,
    step: $props.product.quantity_step,
    max: 1e3,
    value: $props.product.min_quantity
  }, {
    btn_label: withCtx((_2, _push2, _parent2, _scopeId) => {
      if (_push2) {
        _push2(`${ssrInterpolate(_ctx.$t("store.items.add"))}`);
      } else {
        return [
          createTextVNode(toDisplayString(_ctx.$t("store.items.add")), 1)
        ];
      }
    }),
    label: withCtx((_2, _push2, _parent2, _scopeId) => {
      if (_push2) {
        _push2(`<h5 class="product-page-add-label text-italic text-color-4 mb-1"${_scopeId}>${ssrInterpolate(_ctx.$t("store.cart.table.quantity"))}</h5>`);
      } else {
        return [
          createVNode("h5", { class: "product-page-add-label text-italic text-color-4 mb-1" }, toDisplayString(_ctx.$t("store.cart.table.quantity")), 1)
        ];
      }
    }),
    _: 1
  }, _parent));
  _push(ssrRenderComponent(_component_wishlist_add_button, { product: $props.product }, {
    default: withCtx((_2, _push2, _parent2, _scopeId) => {
      if (_push2) {
        _push2(`${ssrInterpolate(_ctx.$t("store.wishlist.add_to_wishlist"))}`);
      } else {
        return [
          createTextVNode(toDisplayString(_ctx.$t("store.wishlist.add_to_wishlist")), 1)
        ];
      }
    }),
    _: 1
  }, _parent));
  _push(`</div></div></div><!--]-->`);
}
const _sfc_setup$c = _sfc_main$c.setup;
_sfc_main$c.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/product/ProductDisplay.vue");
  return _sfc_setup$c ? _sfc_setup$c(props, ctx) : void 0;
};
const ProductCard = /* @__PURE__ */ _export_sfc(_sfc_main$c, [["ssrRender", _sfc_ssrRender$3]]);
const _sfc_main$b = {
  __name: "ProductStoreProvider",
  __ssrInlineRender: true,
  setup(__props) {
    provide("store", store);
    return (_ctx, _push, _parent, _attrs) => {
      ssrRenderSlot(_ctx.$slots, "default", {}, null, _push, _parent);
    };
  }
};
const _sfc_setup$b = _sfc_main$b.setup;
_sfc_main$b.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/product/ProductStoreProvider.vue");
  return _sfc_setup$b ? _sfc_setup$b(props, ctx) : void 0;
};
function useSearchable(url) {
  const state2 = reactive({
    search: {
      word: ""
    },
    loading: true,
    items: [],
    errorMessage: null
  });
  watch(state2, (oldValue, newValue) => {
    console.log(oldValue.search, newValue.search);
  }, { deep: true });
  const getData = (url2) => {
    let { data, error, loading, meta } = useFetch(url2);
    state2.items = data;
    state2.meta = meta;
    state2.loading = loading;
    state2.errorMessage = error;
  };
  function queryString(dataObject) {
    let query_string = Object.keys(dataObject).filter((key) => dataObject[key] != "").map((key) => key + "=" + dataObject[key]).join("&");
    return query_string.replace("#", "@@");
  }
  const searchMethod = debounce(() => {
    let queryData = queryString(state2.search);
    if (!_.isEmpty(queryData))
      getData(url + "?" + queryData);
    else
      getData(url);
  }, 300);
  return { getData, searchMethod, state: state2 };
}
const _sfc_main$a = {
  __name: "BasePaginator",
  __ssrInlineRender: true,
  props: {
    dataSet: {
      Types: Object,
      required: true
    }
  },
  emits: ["changed"],
  setup(__props, { emit }) {
    const props = __props;
    const { t } = useI18n();
    const shouldPaginate = computed(() => props.dataSet.last_page > 1);
    const notFound = computed(() => props.dataSet.total < 1);
    return (_ctx, _push, _parent, _attrs) => {
      _push(`<nav${ssrRenderAttrs(_attrs)}>`);
      if (unref(shouldPaginate)) {
        _push(`<ul class="pagination"><!--[-->`);
        ssrRenderList(__props.dataSet.links, (link, index) => {
          _push(`<li class="${ssrRenderClass([{ active: link.active, disabled: !link.url }, "page-item"])}"><a class="page-link">${link.label}</a></li>`);
        });
        _push(`<!--]--></ul>`);
      } else {
        _push(`<!---->`);
      }
      if (unref(notFound)) {
        _push(`<h1 class="text-center">${ssrInterpolate(unref(t)("website.no_item_found"))}</h1>`);
      } else {
        _push(`<!---->`);
      }
      _push(`</nav>`);
    };
  }
};
const _sfc_setup$a = _sfc_main$a.setup;
_sfc_main$a.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/BaseComponent/BasePaginator.vue");
  return _sfc_setup$a ? _sfc_setup$a(props, ctx) : void 0;
};
const _sfc_main$9 = {
  __name: "BaseSearchInputComponent",
  __ssrInlineRender: true,
  props: {
    modelValue: String
  },
  emits: ["update:title", "update:modelValue"],
  setup(__props, { emit }) {
    return (_ctx, _push, _parent, _attrs) => {
      _push(`<div${ssrRenderAttrs(mergeProps({ class: "input-group input-group-border-lg bg-white mb-2" }, _attrs))}><span class="search-input-icon input-group-text bg-accent"><i class="fa-solid fa-search fa-lg text-white"></i></span><input type="text"${ssrRenderAttr("value", __props.modelValue)}${ssrRenderAttr("placeholder", _ctx.$attrs.placeholder)} class="form-control search-input"></div>`);
    };
  }
};
const _sfc_setup$9 = _sfc_main$9.setup;
_sfc_main$9.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/BaseComponent/BaseSearchInputComponent.vue");
  return _sfc_setup$9 ? _sfc_setup$9(props, ctx) : void 0;
};
const _sfc_main$8 = {
  inheritAttrs: false
};
function _sfc_ssrRender$2(_ctx, _push, _parent, _attrs, $props, $setup, $data, $options) {
  _push(`<div${ssrRenderAttrs(mergeProps({ class: "table-responsive" }, _attrs))}><table class="${ssrRenderClass([_ctx.$attrs["class"], "table"])}"><thead>`);
  ssrRenderSlot(_ctx.$slots, "header", {}, null, _push, _parent);
  _push(`</thead><tbody>`);
  ssrRenderSlot(_ctx.$slots, "default", {}, null, _push, _parent);
  _push(`</tbody></table></div>`);
}
const _sfc_setup$8 = _sfc_main$8.setup;
_sfc_main$8.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/BaseComponent/BaseTable.vue");
  return _sfc_setup$8 ? _sfc_setup$8(props, ctx) : void 0;
};
const BaseTable = /* @__PURE__ */ _export_sfc(_sfc_main$8, [["ssrRender", _sfc_ssrRender$2]]);
const _sfc_main$7 = {};
function _sfc_ssrRender$1(_ctx, _push, _parent, _attrs) {
  _push(`<tr${ssrRenderAttrs(_attrs)}><th>${ssrInterpolate(_ctx.$t("store.order.number"))}</th><th class="d-none d-md-table-cell">${ssrInterpolate(_ctx.$t("store.order.discount.title"))}</th><th>${ssrInterpolate(_ctx.$t("store.dashboard.table.products"))}</th><th style="${ssrRenderStyle({ "width": "100px" })}" class="text-center">${ssrInterpolate(_ctx.$t("store.dashboard.table.total"))}</th><th class="d-none d-md-table-cell">${ssrInterpolate(_ctx.$t("store.dashboard.table.payment"))}</th><th class="text-center">${ssrInterpolate(_ctx.$t("store.dashboard.table.view"))}</th><th class="text-center">${ssrInterpolate(_ctx.$t("store.dashboard.table.reorder"))}</th><th class="text-center">${_ctx.$t("store.dashboard.table.resend_email")}</th></tr>`);
}
const _sfc_setup$7 = _sfc_main$7.setup;
_sfc_main$7.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/order/OrderListTableHeader.vue");
  return _sfc_setup$7 ? _sfc_setup$7(props, ctx) : void 0;
};
const OrderListTableHeader = /* @__PURE__ */ _export_sfc(_sfc_main$7, [["ssrRender", _sfc_ssrRender$1]]);
function useStore() {
  const baseUrl = `${window.urlAjaxHandler}/api/store/`;
  const addToCartUrl = `${baseUrl}cart-item-add`;
  const cartState = reactive({ item: {}, status: {}, variant: {}, image: null, meta: {} });
  const { t } = useI18n();
  const addToCart = (quantity) => {
    var _a, _b;
    return HTTP.post(addToCartUrl, {
      quantity,
      note: (_a = cartState.item) == null ? void 0 : _a.note,
      product_id: cartState.item.product_id,
      product_variant_id: (_b = cartState.item) == null ? void 0 : _b.product_variant_id
    }).then(refreshCart).catch((ex) => {
      var _a2, _b2;
      let error = ((_b2 = (_a2 = ex == null ? void 0 : ex.response) == null ? void 0 : _a2.data) == null ? void 0 : _b2.message) ? ex.response.data.message : ex.message;
      notifyError(error);
    });
  };
  const refreshCart = ({ data }) => {
    notify(data.message.text);
    cartBus.emit("ADD_ITEM_TO_CART", data.data);
  };
  const notifyProductNotFound = (item_code) => {
    let message = t("errors.item_code_not_found", { code: item_code });
    notifyError(message);
  };
  const notifyWarning = (message) => notifyError(message);
  const gotToCart = () => location.href = window.urlAjaxHandler + "/cart";
  const reorderAction = (token) => {
    let msgHtml = "<h4>" + t("store.order.are_you_sure_to_duplicate") + "</h4>";
    let title = t("store.order.duplicate");
    bootbox.setLocale(window._LANG);
    bootbox.confirm({
      message: msgHtml,
      title,
      buttons: {
        confirm: {
          label: t("website.btn_yes"),
          className: "btn-primary"
        },
        cancel: {
          label: t("website.btn_no"),
          className: "website-primary"
        }
      },
      callback: function(result) {
        if (result) {
          duplicateOrder(token).then((response) => {
            notify(response.data.message);
            gotToCart();
          });
        }
      }
    });
  };
  const duplicateOrder = (token) => {
    console.log();
    return HTTP.get(`${baseUrl}order/duplicate/${token}`).catch((ex) => {
      var _a, _b;
      let error = ((_b = (_a = ex == null ? void 0 : ex.response) == null ? void 0 : _a.data) == null ? void 0 : _b.message) ? ex.response.data.message : ex.message;
      notifyWarning(error);
    });
  };
  return { notifyWarning, reorderAction, notifyProductNotFound, addToCart, cartState, gotToCart };
}
function useOrderStore() {
  const baseUrl = `${window.urlAjaxHandler}/api/store/order`;
  const { t } = useI18n();
  const { gotToCart } = useStore();
  const reorderAction = (token) => {
    let msgHtml = "<h4>" + t("store.order.are_you_sure_to_duplicate") + "</h4>";
    let title = t("store.order.duplicate");
    let btn_yes = t("website.btn_yes");
    let btn_no = t("website.btn_no");
    notifyConfirm(title, msgHtml, btn_yes, btn_no).then((result) => {
      if (result.isConfirmed) {
        duplicateOrder(token).then((response) => {
          notify(response.data.message);
          gotToCart();
        });
      }
    });
  };
  const duplicateOrder = async (token) => {
    var _a, _b;
    try {
      return await HTTP.get(`${baseUrl}/duplicate/${token}`);
    } catch (ex) {
      let error = ((_b = (_a = ex == null ? void 0 : ex.response) == null ? void 0 : _a.data) == null ? void 0 : _b.message) ? ex.response.data.message : ex.message;
      notifyError(error);
    }
  };
  const sendOrderNotification = async (order_token) => {
    let api_url = `${baseUrl}/resend-notification/${order_token}`;
    await HTTP.get(api_url).then(({ data }) => {
      notify(data.message.text);
    }, (error) => {
      notifyError(error);
    });
  };
  return { reorderAction, sendOrderNotification };
}
const _sfc_main$6 = {
  __name: "ButtonComponent",
  __ssrInlineRender: true,
  props: {
    label: {
      type: String,
      required: false,
      default: ""
    },
    iconStyle: {
      type: String,
      default: "fa-solid fa-lg fa-rotate-right",
      required: false
    },
    url: {
      type: String,
      default: "#",
      required: false
    }
  },
  setup(__props) {
    return (_ctx, _push, _parent, _attrs) => {
      _push(`<a${ssrRenderAttrs(mergeProps({ href: __props.url }, _attrs))}>${ssrInterpolate(__props.label)} <i class="${ssrRenderClass(__props.iconStyle)}"></i></a>`);
    };
  }
};
const _sfc_setup$6 = _sfc_main$6.setup;
_sfc_main$6.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/BaseComponent/ButtonComponent.vue");
  return _sfc_setup$6 ? _sfc_setup$6(props, ctx) : void 0;
};
const _sfc_main$5 = {
  __name: "OrderListTableRow",
  __ssrInlineRender: true,
  props: {
    order: {
      type: Object,
      required: true
    }
  },
  setup(__props) {
    const { reorderAction, sendOrderNotification } = useOrderStore();
    const { formatCurrency } = currencyFormatter$1();
    return (_ctx, _push, _parent, _attrs) => {
      var _a;
      _push(`<tr${ssrRenderAttrs(_attrs)}><td class="${ssrRenderClass([((_a = __props.order.payment) == null ? void 0 : _a.is_paid) ? "paid" : "unpaid"])}">${ssrInterpolate(__props.order.reference)}<br> ${ssrInterpolate(__props.order.created_at)}</td><td class="d-none d-md-table-cell">${ssrInterpolate(__props.order.coupon_display)}<br></td><td class="d-table-cell">${`${__props.order.products_display} <br> (${unref(formatCurrency)(__props.order.products_cost)})`}</td><td class="d-table-cell">${ssrInterpolate(unref(formatCurrency)(__props.order.total_cost))}</td><td class="d-none d-md-table-cell">${ssrInterpolate(__props.order.payment_label.payment)}</td><td class="d-table-cell">`);
      _push(ssrRenderComponent(_sfc_main$6, {
        "icon-style": "fa-solid fa-eye fa-lg",
        url: __props.order.detail_url
      }, null, _parent));
      _push(`</td><td class="text-center">`);
      _push(ssrRenderComponent(_sfc_main$6, {
        "icon-style": "fa-solid fa-lg fa-rotate-right",
        onClick: ($event) => unref(reorderAction)(__props.order.token)
      }, null, _parent));
      _push(`</td><td class="text-center">`);
      _push(ssrRenderComponent(_sfc_main$6, {
        "icon-style": "fa-solid fa-lg fa-envelope",
        onClick: ($event) => unref(sendOrderNotification)(__props.order.token)
      }, null, _parent));
      _push(`</td></tr>`);
    };
  }
};
const _sfc_setup$5 = _sfc_main$5.setup;
_sfc_main$5.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/order/OrderListTableRow.vue");
  return _sfc_setup$5 ? _sfc_setup$5(props, ctx) : void 0;
};
const _sfc_main$4 = {
  __name: "OrderList",
  __ssrInlineRender: true,
  setup(__props) {
    const url = window.urlAjaxHandler + "/api/store/orders";
    const { state: state2, searchMethod, getData } = useSearchable(url);
    const ordersBag = computed(() => state2.items);
    const paginateItems = (url2) => getData(url2);
    onMounted(() => {
      getData(url);
    });
    return (_ctx, _push, _parent, _attrs) => {
      _push(`<!--[--><h3 class="text-muted">${ssrInterpolate(_ctx.$t("store.dashboard.orders"))}</h3><div class="row search-box position-relative"><div class="col-md-6">`);
      _push(ssrRenderComponent(_sfc_main$9, {
        modelValue: unref(state2).search.word,
        "onUpdate:modelValue": ($event) => unref(state2).search.word = $event,
        placeholder: _ctx.$t("website.search_by") + " " + _ctx.$t("store.order.number"),
        onInput: ($event) => unref(searchMethod)(url)
      }, null, _parent));
      _push(`</div></div>`);
      if (unref(ordersBag).length > 0) {
        _push(ssrRenderComponent(BaseTable, { class: "table-hover orders-resume box-shadow table-container" }, {
          header: withCtx((_2, _push2, _parent2, _scopeId) => {
            if (_push2) {
              _push2(ssrRenderComponent(OrderListTableHeader, null, null, _parent2, _scopeId));
            } else {
              return [
                createVNode(OrderListTableHeader)
              ];
            }
          }),
          default: withCtx((_2, _push2, _parent2, _scopeId) => {
            if (_push2) {
              _push2(`<!--[-->`);
              ssrRenderList(unref(ordersBag), (order) => {
                _push2(ssrRenderComponent(_sfc_main$5, {
                  key: "order_" + order.id,
                  order
                }, null, _parent2, _scopeId));
              });
              _push2(`<!--]-->`);
            } else {
              return [
                (openBlock(true), createBlock(Fragment, null, renderList(unref(ordersBag), (order) => {
                  return openBlock(), createBlock(_sfc_main$5, {
                    key: "order_" + order.id,
                    order
                  }, null, 8, ["order"]);
                }), 128))
              ];
            }
          }),
          _: 1
        }, _parent));
      } else {
        _push(`<!---->`);
      }
      _push(`<div class="col-12">`);
      if (unref(state2).meta) {
        _push(ssrRenderComponent(_sfc_main$a, {
          "data-set": unref(state2).meta,
          onChanged: paginateItems
        }, null, _parent));
      } else {
        _push(`<!---->`);
      }
      _push(`</div><!--]-->`);
    };
  }
};
const _sfc_setup$4 = _sfc_main$4.setup;
_sfc_main$4.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/order/OrderList.vue");
  return _sfc_setup$4 ? _sfc_setup$4(props, ctx) : void 0;
};
const _sfc_main$3 = {};
function _sfc_ssrRender(_ctx, _push, _parent, _attrs) {
  _push(`<tr${ssrRenderAttrs(_attrs)}><th class="width-25">${ssrInterpolate(_ctx.$t("store.cart.table.name"))}</th><th class="text-center">${ssrInterpolate(_ctx.$t("store.cart.table.price"))}</th><th class="width-10 text-center">${ssrInterpolate(_ctx.$t("store.cart.table.quantity"))}</th><th class="text-center">${ssrInterpolate(_ctx.$t("store.cart.table.note"))}</th><th class="text-center nowrap" style="${ssrRenderStyle({ "width": "100px" })}">${ssrInterpolate(_ctx.$t("store.wishlist.add"))}</th><th class="cart__product-action">${ssrInterpolate(_ctx.$t("store.wishlist.items.delete"))}</th></tr>`);
}
const _sfc_setup$3 = _sfc_main$3.setup;
_sfc_main$3.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/wishlist/TheWishlistHeader.vue");
  return _sfc_setup$3 ? _sfc_setup$3(props, ctx) : void 0;
};
const TheWishlistHeader = /* @__PURE__ */ _export_sfc(_sfc_main$3, [["ssrRender", _sfc_ssrRender]]);
const _sfc_main$2 = {
  __name: "TheWishlistRow",
  __ssrInlineRender: true,
  props: {
    item: {
      type: Object,
      required: true
    }
  },
  setup(__props) {
    const { formatCurrency } = currencyFormatter$1();
    useWishlist();
    useStore();
    return (_ctx, _push, _parent, _attrs) => {
      _push(`<tr${ssrRenderAttrs(_attrs)}><td class="product-description"><span class="text-secondary">${ssrInterpolate(__props.item.product_code)}</span><br> ${ssrInterpolate(__props.item.label)} <br><span class="d-md-none">${ssrInterpolate(__props.item.note)}</span></td><td class="text-center"><span class="text-secondary">${ssrInterpolate(unref(formatCurrency)(__props.item.price))}</span></td><td class="product-quantity text-center">${ssrInterpolate(__props.item.quantity)}</td><td class="d-none d-md-block">${ssrInterpolate(__props.item.note)}</td><td class="text-center product-action pointer">`);
      if (__props.item.product) {
        _push(`<!--[-->`);
        if (__props.item.product.replaced_code) {
          _push(`<span>${ssrInterpolate(_ctx.$t("cart.items.item_replaced_by"))} ${ssrInterpolate(__props.item.product.replaced_code)}</span>`);
        } else if (__props.item.product.pub) {
          _push(`<i class="fas fa-2x fa-shopping-cart text-danger"></i>`);
        } else {
          _push(`<span>${ssrInterpolate(_ctx.$t("cart.items.na"))}</span>`);
        }
        _push(`<!--]-->`);
      } else {
        _push(`<span>${ssrInterpolate(_ctx.$t("cart.items.na"))}</span>`);
      }
      _push(`</td><td class="text-center product-action pointer"><i class="fas fa-2x fa-trash"></i></td></tr>`);
    };
  }
};
const _sfc_setup$2 = _sfc_main$2.setup;
_sfc_main$2.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/wishlist/TheWishlistRow.vue");
  return _sfc_setup$2 ? _sfc_setup$2(props, ctx) : void 0;
};
const _sfc_main$1 = {
  __name: "TheWishlist",
  __ssrInlineRender: true,
  props: {
    items: {
      type: Array,
      required: true
    }
  },
  setup(__props) {
    const props = __props;
    const { stateWishlist: stateWishlist2 } = useWishlist();
    const { t } = useI18n();
    onMounted(() => {
      stateWishlist2.wishlist_items = props.items;
    });
    return (_ctx, _push, _parent, _attrs) => {
      if (unref(stateWishlist2).wishlist_items == 0) {
        _push(`<div${ssrRenderAttrs(mergeProps({ class: "container mb-5" }, _attrs))}><div class="row"><div class="col-12">`);
        _push(ssrRenderComponent(AlertComponent, { class: "text-center alert-info mt-3 p-3 d-flex align-items-center" }, {
          content: withCtx((_2, _push2, _parent2, _scopeId) => {
            if (_push2) {
              _push2(`<div${_scopeId}>${ssrInterpolate(unref(t)("store.wishlist.empty"))}</div>`);
            } else {
              return [
                createVNode("div", null, toDisplayString(unref(t)("store.wishlist.empty")), 1)
              ];
            }
          }),
          _: 1
        }, _parent));
        _push(`</div></div></div>`);
      } else {
        _push(`<div${ssrRenderAttrs(mergeProps({ class: "container" }, _attrs))}><div class="row"><div class="col-12"><div class="card card__cart box-shadow p-2 mt-1">`);
        _push(ssrRenderComponent(BaseTable, { class: "table-striped cart-resume" }, {
          header: withCtx((_2, _push2, _parent2, _scopeId) => {
            if (_push2) {
              _push2(ssrRenderComponent(TheWishlistHeader, null, null, _parent2, _scopeId));
            } else {
              return [
                createVNode(TheWishlistHeader)
              ];
            }
          }),
          default: withCtx((_2, _push2, _parent2, _scopeId) => {
            if (_push2) {
              _push2(`<!--[-->`);
              ssrRenderList(unref(stateWishlist2).wishlist_items, (item, index) => {
                _push2(ssrRenderComponent(_sfc_main$2, {
                  key: index,
                  item
                }, null, _parent2, _scopeId));
              });
              _push2(`<!--]-->`);
            } else {
              return [
                (openBlock(true), createBlock(Fragment, null, renderList(unref(stateWishlist2).wishlist_items, (item, index) => {
                  return openBlock(), createBlock(_sfc_main$2, {
                    key: index,
                    item
                  }, null, 8, ["item"]);
                }), 128))
              ];
            }
          }),
          _: 1
        }, _parent));
        _push(`</div></div></div></div>`);
      }
    };
  }
};
const _sfc_setup$1 = _sfc_main$1.setup;
_sfc_main$1.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/wishlist/TheWishlist.vue");
  return _sfc_setup$1 ? _sfc_setup$1(props, ctx) : void 0;
};
Swal.mixin({
  confirmButtonText: "Chiudi",
  confirmButtonColor: "#1e2327"
});
const _sfc_main = {
  __name: "TheNewsletter",
  __ssrInlineRender: true,
  props: {
    privacy_url: {
      type: String,
      required: true
    }
  },
  setup(__props) {
    const { t } = useI18n();
    const email = ref("");
    const privacy = ref(false);
    return (_ctx, _push, _parent, _attrs) => {
      _push(`<div${ssrRenderAttrs(mergeProps({ class: "d-grid gy-3 mb-0" }, _attrs))}><div class="input-group input-group-sm"><input${ssrRenderAttr("value", email.value)} type="email" class="form-control" name="email"${ssrRenderAttr("placeholder", _ctx.$t("website.newsletters_placeholder"))} required><button id="btn-newsletter-subscribe" type="submit" class="btn btn-primary">${ssrInterpolate(_ctx.$t("website.send"))}</button></div><div class="pt-2"><div class="form-check"><input id="privacy"${ssrIncludeBooleanAttr(Array.isArray(privacy.value) ? ssrLooseContain(privacy.value, null) : privacy.value) ? " checked" : ""} type="checkbox" class="form-check-input" required name="privacy"><label class="custom-control-label" for="newsletter-privacy"><a${ssrRenderAttr("href", __props.privacy_url)}>${ssrInterpolate(unref(t)("website.message.privacy"))}</a></label></div></div></div>`);
    };
  }
};
const _sfc_setup = _sfc_main.setup;
_sfc_main.setup = (props, ctx) => {
  const ssrContext = useSSRContext();
  (ssrContext.modules || (ssrContext.modules = /* @__PURE__ */ new Set())).add("resources/js/components/newsletter/TheNewsletter.vue");
  return _sfc_setup ? _sfc_setup(props, ctx) : void 0;
};
window.cartBus = mitt();
const app = createApp({
  components: {
    ShoppingCart: _sfc_main$s,
    CartResume,
    CartAddItem,
    CouponComponent: _sfc_main$q,
    ProductCard,
    OrderList: _sfc_main$4,
    Wishlist: _sfc_main$1,
    ProductStoreProvider: _sfc_main$b,
    TheNewsletter: _sfc_main
  }
});
app.use(i18n);
app.mount("#app");
