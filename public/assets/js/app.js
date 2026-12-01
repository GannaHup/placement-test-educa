"use strict";

const menu = document.querySelector("[data-menu]");
const navigation = document.querySelector("#navigation");
const sidebarToggle = document.querySelector("[data-sidebar-toggle]");

if (menu && navigation && sidebarToggle) {
  const desktop = window.matchMedia("(min-width: 1024px)");
  const storageKey = "orderly.sidebar.collapsed";
  const shell = document.querySelector(".shell");
  const backdrop = document.querySelector("[data-menu-backdrop]");
  const closeButton = navigation.querySelector("[data-menu-close]");

  const menuIsOpen = () => document.body.classList.contains("menu-open");

  const updateNavigation = () => {
    const open = !desktop.matches && menuIsOpen();
    menu.setAttribute("aria-expanded", String(open));
    navigation.inert = !desktop.matches && !open;
    shell.inert = open;
    if (open) {
      navigation.setAttribute("role", "dialog");
      navigation.setAttribute("aria-modal", "true");
      navigation.setAttribute("aria-label", "Workspace navigation");
      navigation.removeAttribute("aria-hidden");
      return;
    }
    navigation.removeAttribute("role");
    navigation.removeAttribute("aria-modal");
    navigation.removeAttribute("aria-label");
    if (desktop.matches) navigation.removeAttribute("aria-hidden");
    else navigation.setAttribute("aria-hidden", "true");
  };

  const setSidebarCollapsed = (collapsed) => {
    document.body.classList.toggle("sidebar-collapsed", collapsed);
    const label = collapsed ? "Expand sidebar" : "Collapse sidebar";
    sidebarToggle.setAttribute("aria-expanded", String(!collapsed));
    sidebarToggle.setAttribute("aria-label", label);
    sidebarToggle.title = label;
  };

  const closeMenu = (restoreFocus = true) => {
    document.body.classList.remove("menu-open");
    updateNavigation();
    if (restoreFocus && !desktop.matches) menu.focus();
  };

  const toggleSidebar = () => {
    const collapsed = !document.body.classList.contains("sidebar-collapsed");
    setSidebarCollapsed(collapsed);
    try {
      localStorage.setItem(storageKey, collapsed ? "1" : "0");
    } catch {
      // Keep the control usable when browser storage is unavailable.
    }
  };

  const toggleMenu = () => {
    if (desktop.matches) return;
    if (menuIsOpen()) {
      closeMenu();
      return;
    }
    document.body.classList.add("menu-open");
    updateNavigation();
    navigation.querySelector('[aria-current="page"]')?.focus();
  };

  const handleMenuKeydown = (event) => {
    if (!menuIsOpen()) return;
    if (event.key === "Escape") {
      event.preventDefault();
      closeMenu();
      return;
    }
    if (event.key !== "Tab") return;
    const controls = Array.from(navigation.querySelectorAll('a[href], button:not([disabled])'))
      .filter((element) => element.getClientRects().length > 0);
    const first = controls[0];
    const last = controls[controls.length - 1];
    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  };

  const handleViewportChange = () => {
    const focusedElement = document.activeElement;
    closeMenu(false);
    if (!desktop.matches && navigation.contains(focusedElement)) {
      menu.focus();
    } else if (desktop.matches && focusedElement === menu) {
      navigation.querySelector('[aria-current="page"]')?.focus();
    }
  };

  try {
    setSidebarCollapsed(localStorage.getItem(storageKey) === "1");
  } catch {
    setSidebarCollapsed(false);
  }
  updateNavigation();

  sidebarToggle.addEventListener("click", toggleSidebar);
  menu.addEventListener("click", toggleMenu);
  closeButton.addEventListener("click", () => closeMenu());
  backdrop.addEventListener("click", () => closeMenu());
  document.addEventListener("keydown", handleMenuKeydown);
  desktop.addEventListener("change", handleViewportChange);
}

document.querySelectorAll("[data-reveal]").forEach((reveal) => {
  const togglePassword = () => {
    const input = reveal.closest(".field-wrap").querySelector("input");
    const show = input.type === "password";
    input.type = show ? "text" : "password";
    reveal.setAttribute("aria-label", show ? "Hide password" : "Show password");
    reveal.setAttribute("aria-pressed", String(show));
  };

  reveal.addEventListener("click", togglePassword);
});

const formatMoney = (amount) =>
  "Rp " + new Intl.NumberFormat("id-ID").format(amount);
const cart = document.querySelector("[data-cart]");
const updateCart = () => {
  const list = cart.querySelector("[data-summary]");
  const rows = [];
  let total = 0;
  cart.querySelectorAll("[data-line]").forEach((line) => {
    const checkbox = line.querySelector('[type="checkbox"]');
    const quantity = line.querySelector('[type="number"]');
    line.classList.toggle("is-selected", checkbox.checked);
    quantity.disabled = !checkbox.checked;
    quantity.required = checkbox.checked;
    if (!checkbox.checked || !quantity.validity.valid) return;
    const count = Number(quantity.value);
    const subtotal = count * Number(line.dataset.price);
    total += subtotal;
    const entry = document.createElement("div");
    const label = document.createElement("span");
    const value = document.createElement("strong");
    entry.className = "summary-line";
    label.textContent =
      count + " × " + line.querySelector("strong").textContent;
    value.textContent = formatMoney(subtotal);
    entry.append(label, value);
    rows.push(entry);
  });
  list.replaceChildren(...rows);
  if (!rows.length) list.textContent = "Select products to see your total.";
  cart.querySelector("[data-total]").textContent = formatMoney(total);
  cart.querySelector("[data-busy]").disabled = !total;
};
if (cart) {
  cart.addEventListener("input", updateCart);
  updateCart();
}
document.querySelectorAll("[data-submit]").forEach((form) => {
  form.addEventListener("submit", () => {
    const button = form.querySelector("[data-busy]");
    button.textContent = button.dataset.busy;
    button.setAttribute("aria-busy", "true");
    form.setAttribute("aria-busy", "true");
    button.disabled = true;
  });
});
window.addEventListener("pageshow", (event) => {
  if (event.persisted) window.location.reload();
});

const paymentTracker = document.querySelector("[data-payment-status]");

if (paymentTracker) {
  const checkoutButton = paymentTracker.querySelector("[data-open-snap]");
  const feedback = paymentTracker.querySelector("[data-payment-feedback]");
  const initialStatus = paymentTracker.dataset.initialStatus;
  const initialRetry = paymentTracker.dataset.retryAllowed === "1";
  const resultPage = paymentTracker.hasAttribute("data-payment-result");
  let polling = true;
  let timer = null;
  let checkoutMessage = "";

  const showResult = () => {
    polling = false;
    window.clearTimeout(timer);
    window.location.assign(paymentTracker.dataset.paymentResultUrl);
  };

  const closeCheckout = () => {
    checkoutButton.disabled = false;
    checkoutMessage = "Checkout closed. You can continue payment.";
    feedback.textContent = checkoutMessage;
  };

  const openPayment = () => {
    if (!window.snap || typeof window.snap.pay !== "function") {
      checkoutMessage = "Midtrans checkout could not load. Check your connection and try again.";
      feedback.textContent = checkoutMessage;
      return;
    }
    checkoutMessage = "";
    checkoutButton.disabled = true;
    try {
      window.snap.pay(checkoutButton.dataset.snapToken, {
        onSuccess: showResult,
        onPending: showResult,
        onError: showResult,
        onClose: closeCheckout,
      });
    } catch {
      checkoutButton.disabled = false;
      checkoutMessage = "Unable to open Midtrans checkout. Please try again.";
      feedback.textContent = checkoutMessage;
    }
  };

  const checkPayment = async () => {
    const controller = new AbortController();
    const timeout = window.setTimeout(() => controller.abort(), 30000);
    try {
      const response = await fetch(paymentTracker.dataset.paymentStatus, {
        headers: { Accept: "application/json" },
        cache: "no-store",
        credentials: "same-origin",
        signal: controller.signal,
      });
      if (response.status === 401) {
        polling = false;
        feedback.textContent = "Your session expired. Sign in again to check the payment.";
        return;
      }
      if (!response.ok) throw new Error("Payment status unavailable");
      const state = await response.json();
      if (!polling) return;
      const finished = state.status === "success" || state.status === "failed";
      if (finished && !resultPage) {
        polling = false;
        window.location.replace(state.result_url);
        return;
      }
      if (resultPage &&
          (state.status !== initialStatus || state.retry_allowed !== initialRetry)) {
        polling = false;
        window.location.reload();
        return;
      }
      feedback.textContent = checkoutMessage;
      if (finished && !state.checkout_open) polling = false;
    } catch {
      feedback.textContent = checkoutMessage || "Unable to check payment yet. Retrying automatically…";
    } finally {
      window.clearTimeout(timeout);
      if (polling) timer = window.setTimeout(checkPayment, 3000);
    }
  };

  const stopPaymentChecks = () => {
    polling = false;
    window.clearTimeout(timer);
  };

  if (checkoutButton) checkoutButton.addEventListener("click", openPayment);
  window.addEventListener("pagehide", stopPaymentChecks);
  checkPayment();
}
