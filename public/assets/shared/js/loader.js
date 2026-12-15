/* ==========================================================================
   UGS Loader — ecrã de carregamento em TODAS as páginas.
   ========================================================================== */
(function (w, d) {
  "use strict";

  var MIN_MS = 450;
  var MAX_MS = 6000;
  var MESSAGES = ["A verificar sessão…", "A carregar dados…", "A preparar o painel…", "Quase pronto…"];

  var css = [
    "#ugs-loader{position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:22px;",
    "background:radial-gradient(circle at 30% 20%,#165296 0%,#0d2f54 45%,#081e36 100%);color:#e6eef7;",
    "font-family:Inter,-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;opacity:1;visibility:visible;transition:opacity .45s ease,visibility .45s ease}",
    "#ugs-loader.is-hidden{opacity:0;visibility:hidden;pointer-events:none}",
    "#ugs-loader .ugs-orb{position:absolute;border-radius:50%;filter:blur(60px);opacity:.35;animation:ugsFloat 7s ease-in-out infinite}",
    "#ugs-loader .ugs-orb--a{width:320px;height:320px;background:#f37021;top:-80px;right:-60px}",
    "#ugs-loader .ugs-orb--b{width:280px;height:280px;background:#165296;bottom:-90px;left:-60px;animation-delay:-3s}",
    "#ugs-loader .ugs-mark{position:relative;width:104px;height:104px;display:flex;align-items:center;justify-content:center}",
    "#ugs-loader .ugs-ring{position:absolute;inset:0;border-radius:50%;border:3px solid rgba(230,238,247,.16);border-top-color:#f37021;border-right-color:#ff9248;animation:ugsSpin 1s linear infinite}",
    "#ugs-loader .ugs-ring--2{inset:9px;border-width:2px;border-top-color:rgba(230,238,247,.7);border-right-color:transparent;animation-duration:1.6s;animation-direction:reverse}",
    "#ugs-loader .ugs-logo{width:64px;height:64px;border-radius:50%;object-fit:contain;background:transparent;filter:drop-shadow(0 8px 20px rgba(0,0,0,.35));animation:ugsPulse 1.8s ease-in-out infinite}",
    "#ugs-loader .ugs-fallback{width:64px;height:64px;border-radius:50%;background:#f37021;color:#fff;font-weight:800;display:none;align-items:center;justify-content:center;letter-spacing:.5px}",
    "#ugs-loader .ugs-title{font-size:15px;font-weight:700;letter-spacing:.3px;text-align:center;position:relative}",
    "#ugs-loader .ugs-title small{display:block;margin-top:3px;font-size:11.5px;font-weight:500;color:rgba(230,238,247,.72);letter-spacing:.2px}",
    "#ugs-loader .ugs-bar{position:relative;width:190px;height:4px;border-radius:99px;background:rgba(230,238,247,.16);overflow:hidden}",
    "#ugs-loader .ugs-bar i{position:absolute;left:0;top:0;bottom:0;width:0;border-radius:inherit;background:linear-gradient(90deg,#f37021,#ff9248);transition:width .35s ease}",
    "#ugs-loader .ugs-msg{position:relative;font-size:11.5px;color:rgba(230,238,247,.78);min-height:16px}",
    "html.ugs-loading,html.ugs-loading body{overflow:hidden!important}",
    "@keyframes ugsSpin{to{transform:rotate(360deg)}}",
    "@keyframes ugsPulse{0%,100%{transform:scale(1)}50%{transform:scale(1.07)}}",
    "@keyframes ugsFloat{0%,100%{transform:translate(0,0)}50%{transform:translate(18px,-14px)}}",
    "@media (prefers-reduced-motion:reduce){#ugs-loader *{animation-duration:2.4s!important}}"
  ].join("");

  var style = d.createElement("style");
  style.id = "ugs-loader-css";
  style.textContent = css;
  d.documentElement.appendChild(style);

  var el = d.createElement("div");
  el.id = "ugs-loader";
  el.setAttribute("role", "status");
  el.setAttribute("aria-live", "polite");
  el.innerHTML =
    '<span class="ugs-orb ugs-orb--a"></span><span class="ugs-orb ugs-orb--b"></span>' +
    '<div class="ugs-mark"><span class="ugs-ring"></span><span class="ugs-ring ugs-ring--2"></span>' +
    '<img class="ugs-logo" alt="UGS" src="/assets/shared/img/logo-ugs.png">' +
    '<span class="ugs-fallback">UGS</span></div>' +
    '<div class="ugs-title">UGS Clínica Universitária<small>Universidade Gregório Semedo</small></div>' +
    '<div class="ugs-bar"><i></i></div><div class="ugs-msg">' + MESSAGES[0] + "</div>";
  d.documentElement.appendChild(el);
  d.documentElement.classList.add("ugs-loading");

  var logo = el.querySelector(".ugs-logo");
  logo.addEventListener("error", function () { logo.style.display = "none"; el.querySelector(".ugs-fallback").style.display = "flex"; });

  var bar = el.querySelector(".ugs-bar i");
  var msg = el.querySelector(".ugs-msg");
  var progress = 0, timer = null, msgTimer = null, shownAt = Date.now(), finished = false, hideTimer = null;

  function setProgress(p) { progress = Math.min(100, p); bar.style.width = progress + "%"; }
  function startTicking() {
    clearInterval(timer); clearInterval(msgTimer);
    var step = 0;
    timer = setInterval(function () { if (progress < 88) setProgress(progress + (88 - progress) * 0.12 + 1); }, 140);
    msgTimer = setInterval(function () { step = Math.min(step + 1, MESSAGES.length - 1); msg.textContent = MESSAGES[step]; }, 900);
  }

  function show(text) {
    clearTimeout(hideTimer);
    finished = false;
    shownAt = Date.now();
    setProgress(6);
    msg.textContent = text || MESSAGES[0];
    el.classList.remove("is-hidden");
    d.documentElement.classList.add("ugs-loading");
    startTicking();
    if (text) { clearInterval(msgTimer); }
  }

  function hide() {
    if (finished) return;
    finished = true;
    var wait = Math.max(0, MIN_MS - (Date.now() - shownAt));
    clearTimeout(hideTimer);
    hideTimer = setTimeout(function () {
      clearInterval(timer); clearInterval(msgTimer);
      setProgress(100);
      msg.textContent = "Pronto";
      setTimeout(function () {
        el.classList.add("is-hidden");
        d.documentElement.classList.remove("ugs-loading");
        d.documentElement.classList.add("ugs-ready");
        w.dispatchEvent(new Event("ugs:ready"));
      }, 220);
    }, wait);
  }

  var domLoaded = false, pageReady = false, hasPageHook = false;
  function maybeHide() { if (domLoaded && (pageReady || !hasPageHook)) hide(); }
  w.addEventListener("load", function () { domLoaded = true; setProgress(Math.max(progress, 70)); setTimeout(maybeHide, 60); });
  setTimeout(function () { hide(); }, MAX_MS);

  d.addEventListener("click", function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = e.target.closest && e.target.closest("a[href]");
    if (!a || a.target === "_blank" || a.hasAttribute("download")) return;
    var href = a.getAttribute("href");
    if (!href || href.charAt(0) === "#" || /^(mailto:|tel:|javascript:)/i.test(href)) return;
    if (a.origin && a.origin !== location.origin) return;
    e.preventDefault();
    show("A abrir página…");
    setProgress(30);
    setTimeout(function () { location.href = a.href; }, 220);
  });

  w.addEventListener("pageshow", function (e) { if (e.persisted) { finished = false; hide(); } });

  startTicking();

  w.UGS = w.UGS || {};
  w.UGS.loader = {
    show: show,
    hide: hide,
    expectReady: function () { hasPageHook = true; },
    ready: function () { hasPageHook = true; pageReady = true; maybeHide(); }
  };
})(window, document);
