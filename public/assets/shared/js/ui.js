/* ==========================================================================
   UGS UI — toast, modais, contadores animados, esqueletos de carregamento.
   ========================================================================== */
(function (w, d) {
  "use strict";
  var reduceMotion = w.matchMedia && w.matchMedia("(prefers-reduced-motion: reduce)").matches;

  /* ---------- toast ---------- */
  var toastTimer;
  function toast(message, isError) {
    var el = d.getElementById("toast");
    if (!el) {
      el = d.createElement("div");
      el.id = "toast"; el.className = "toast"; el.setAttribute("role", "status"); el.setAttribute("aria-live", "polite");
      el.innerHTML = '<span class="toast-dot" aria-hidden="true"></span><span id="toastMsg"></span>';
      d.body.appendChild(el);
    }
    d.getElementById("toastMsg").textContent = message;
    el.classList.toggle("is-error", !!isError);
    el.classList.add("is-visible");
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { el.classList.remove("is-visible"); }, 3200);
  }

  /* ---------- modais ---------- */
  var lastFocus = null;
  function openModal(el) {
    if (!el) return;
    lastFocus = d.activeElement;
    el.classList.add("is-open");
    var f = el.querySelector("input:not([type=hidden]):not([readonly]),select,button.btn-primary");
    if (f) setTimeout(function () { f.focus(); }, 60);
  }
  function closeModal(el) {
    if (!el) return;
    el.classList.remove("is-open");
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }
  d.addEventListener("keydown", function (e) {
    if (e.key === "Escape") d.querySelectorAll(".modal-backdrop.is-open").forEach(closeModal);
  });
  d.addEventListener("mousedown", function (e) {
    if (e.target.classList && e.target.classList.contains("modal-backdrop")) closeModal(e.target);
  });

  /* ---------- números animados ---------- */
  function countUp(el, to, opts) {
    opts = opts || {};
    var fmt = opts.format || function (n) { return String(Math.round(n)); };
    var target = Number(to) || 0;
    if (reduceMotion || target === 0) { el.textContent = fmt(target); return; }
    var dur = opts.duration || 900, t0 = null;
    function frame(t) {
      if (t0 === null) t0 = t;
      var p = Math.min(1, (t - t0) / dur);
      var eased = 1 - Math.pow(1 - p, 3);
      el.textContent = fmt(target * eased);
      if (p < 1) requestAnimationFrame(frame); else el.textContent = fmt(target);
    }
    requestAnimationFrame(frame);
  }

  /* Anima todos os números dentro de um selector (ex.: KPIs do admin). */
  function countUpAll(selector) {
    d.querySelectorAll(selector).forEach(function (el) {
      var raw = el.textContent.trim();
      if (!/^\d+$/.test(raw)) return;
      countUp(el, parseInt(raw, 10));
    });
  }

  /* ---------- entrada escalonada ---------- */
  function reveal(root, selector) {
    var nodes = (root || d).querySelectorAll(selector || ".glass-card, .kpi-box, .panel-card");
    nodes.forEach(function (n, i) {
      n.style.setProperty("--i", i);
      n.classList.remove("reveal"); void n.offsetWidth; n.classList.add("reveal");
    });
  }

  w.UGS = w.UGS || {};
  w.UGS.ui = {
    toast: toast, openModal: openModal, closeModal: closeModal,
    countUp: countUp, countUpAll: countUpAll, reveal: reveal,
    reduceMotion: reduceMotion
  };
})(window, document);
