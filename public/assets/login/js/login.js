(function () {
  function showToast(msg, isError) {
    const toast = document.getElementById("toast");
    const text = document.getElementById("toastText");
    text.textContent = msg;
    toast.classList.toggle("is-error", Boolean(isError));
    toast.classList.add("is-visible");
    clearTimeout(toast._timer);
    toast._timer = setTimeout(() => toast.classList.remove("is-visible"), 3200);
  }

  function setFieldError(inputId, errorId, message) {
    const input = document.getElementById(inputId);
    const err = document.getElementById(errorId);
    if (!input || !err) return;
    if (message) {
      input.classList.add("has-error");
      err.textContent = message;
      err.classList.add("is-visible");
    } else {
      input.classList.remove("has-error");
      err.textContent = "";
      err.classList.remove("is-visible");
    }
  }

  const views = {
    login: document.getElementById("viewLogin"),
    register: document.getElementById("viewRegister"),
    forgot: document.getElementById("viewForgot")
  };

  let currentMode = "login";
  const heroContent = document.getElementById("heroContent");
  const heroTitle = document.getElementById("heroTitle");
  const heroSubtitle = document.getElementById("heroSubtitle");
  const btnHeroToggle = document.getElementById("btnHeroToggle");

  function switchView(target) {
    currentMode = target;
    Object.keys(views).forEach((k) => {
      views[k].classList.toggle("is-active", k === target);
    });

    heroContent.classList.add("is-fading");
    setTimeout(() => {
      if (target === "register") {
        heroTitle.textContent = "Já possui credencial?";
        heroSubtitle.textContent = "Aceda directamente ao painel clínico ou administrativo com o seu e-mail institucional.";
        btnHeroToggle.textContent = "Iniciar Sessão";
      } else {
        heroTitle.textContent = "Comunidade Gregoriana Protegida";
        heroSubtitle.textContent = "Atendimento médico e de enfermagem, triagem de Manchester, Escala de Glasgow e gestão clínica integrada da UGS.";
        btnHeroToggle.textContent = "Registar Colaborador";
      }
      heroContent.classList.remove("is-fading");
    }, 180);
  }

  btnHeroToggle.addEventListener("click", () => {
    switchView(currentMode === "register" ? "login" : "register");
  });

  document.getElementById("btnMobileRegister").addEventListener("click", () => switchView("register"));
  document.getElementById("btnBackToLoginFromReg").addEventListener("click", () => switchView("login"));
  document.getElementById("btnShowForgot").addEventListener("click", () => {
    resetForgotSteps();
    switchView("forgot");
  });

  document.querySelectorAll(".toggle-pw").forEach((btn) => {
    btn.addEventListener("click", () => {
      const target = document.getElementById(btn.dataset.target);
      if (target) target.type = target.type === "password" ? "text" : "password";
    });
  });

  document.querySelectorAll(".chip-cred").forEach((chip) => {
    chip.addEventListener("click", () => {
      document.getElementById("loginEmail").value = chip.dataset.email;
      document.getElementById("loginPassword").value = chip.dataset.pass;
      setFieldError("loginEmail", "loginEmailError", "");
      setFieldError("loginPassword", "loginPasswordError", "");
    });
  });

  function redirectAfterAuth(redirectUrl, message) {
    showToast(message || "Autenticado com sucesso. A redirecionar...");
    setTimeout(() => UGS.loader.show("A entrar no sistema…"), 250);
    setTimeout(() => { window.location.href = redirectUrl || "/dashboard"; }, 650);
  }

  document.getElementById("loginForm").addEventListener("submit", (e) => {
    e.preventDefault();
    const email = document.getElementById("loginEmail").value.trim().toLowerCase();
    const password = document.getElementById("loginPassword").value;
    const remember = document.getElementById("rememberSession").checked;
    let valid = true;

    if (!email || !email.includes("@")) {
      setFieldError("loginEmail", "loginEmailError", "Introduza um e-mail institucional válido.");
      valid = false;
    } else {
      setFieldError("loginEmail", "loginEmailError", "");
    }

    if (!password || password.length < 4) {
      setFieldError("loginPassword", "loginPasswordError", "Introduza a sua palavra-passe.");
      valid = false;
    } else {
      setFieldError("loginPassword", "loginPasswordError", "");
    }
    if (!valid) return;

    const submitBtn = document.getElementById("btnLoginSubmit");
    submitBtn.classList.add("is-loading");
    submitBtn.disabled = true;

    UGS.api("/auth/login", { method: "POST", body: { email, password, remember } })
      .then((res) => redirectAfterAuth(res.redirect, "Autenticado com sucesso. A redirecionar..."))
      .catch((err) => {
        submitBtn.classList.remove("is-loading");
        submitBtn.disabled = false;
        setFieldError("loginPassword", "loginPasswordError", err.message || "Credenciais inválidas para o sistema UGS.");
        showToast(err.message || "Credenciais incorrectas.", true);
      });
  });

  document.getElementById("registerForm").addEventListener("submit", (e) => {
    e.preventDefault();
    const name = document.getElementById("regName").value.trim();
    const email = document.getElementById("regEmail").value.trim().toLowerCase();
    const role = document.getElementById("regRole").value;
    const password = document.getElementById("regPassword").value;
    let ok = true;

    if (name.length < 3) {
      setFieldError("regName", "regNameError", "Indique o nome completo.");
      ok = false;
    } else setFieldError("regName", "regNameError", "");

    if (!email.includes("@")) {
      setFieldError("regEmail", "regEmailError", "E-mail inválido.");
      ok = false;
    } else setFieldError("regEmail", "regEmailError", "");

    if (password.length < 6) {
      setFieldError("regPassword", "regPasswordError", "A palavra-passe deve ter pelo menos 6 caracteres.");
      ok = false;
    } else setFieldError("regPassword", "regPasswordError", "");

    if (!ok) return;

    UGS.api("/auth/register", { method: "POST", body: { name, email, role, password } })
      .then((res) => redirectAfterAuth(res.redirect, "Colaborador registado com sucesso!"))
      .catch((err) => {
        setFieldError("regEmail", "regEmailError", err.message || "Não foi possível criar a conta.");
        showToast(err.message || "Erro ao registar colaborador.", true);
      });
  });

  let recoveryEmail = "";

  function showForgotStep(stepNum) {
    [1, 2, 3].forEach((n) => {
      document.getElementById("forgotStep" + n).classList.toggle("is-active", n === stepNum);
    });
  }

  function resetForgotSteps() {
    recoveryEmail = "";
    document.getElementById("forgotEmailInput").value = "";
    document.getElementById("recCodeInput").value = "";
    document.getElementById("newPassInput").value = "";
    showForgotStep(1);
  }

  document.getElementById("btnCancelForgot").addEventListener("click", () => switchView("login"));
  document.getElementById("btnBackStep1").addEventListener("click", () => showForgotStep(1));
  document.getElementById("btnCancelReset").addEventListener("click", () => switchView("login"));

  function requestRecoveryCode(email) {
    return UGS.api("/auth/forgot/find", { method: "POST", body: { email } })
      .then((res) => {
        recoveryEmail = res.user.email;
        document.getElementById("recName").textContent = res.user.name;
        document.getElementById("recMeta").textContent = res.user.email;
        document.getElementById("recAvatar").textContent = UGS.initials(res.user.name);
        document.getElementById("demoCodeDisplay").textContent = res.code;
        return res;
      });
  }

  document.getElementById("btnRegenCode").addEventListener("click", () => {
    if (!recoveryEmail) return;
    requestRecoveryCode(recoveryEmail)
      .then(() => showToast("Novo código gerado."))
      .catch((err) => showToast(err.message, true));
  });

  document.getElementById("btnFindAccount").addEventListener("click", () => {
    const email = document.getElementById("forgotEmailInput").value.trim().toLowerCase();
    requestRecoveryCode(email)
      .then(() => {
        setFieldError("forgotEmailInput", "forgotStep1Error", "");
        showForgotStep(2);
      })
      .catch((err) => {
        setFieldError("forgotEmailInput", "forgotStep1Error", err.message || "Conta institucional não encontrada.");
      });
  });

  document.getElementById("btnVerifyCode").addEventListener("click", () => {
    const code = document.getElementById("recCodeInput").value.trim();
    UGS.api("/auth/forgot/verify", { method: "POST", body: { email: recoveryEmail, code } })
      .then(() => {
        setFieldError("recCodeInput", "forgotStep2Error", "");
        showForgotStep(3);
      })
      .catch((err) => {
        setFieldError("recCodeInput", "forgotStep2Error", err.message || "Código incorrecto.");
      });
  });

  document.getElementById("btnSaveNewPass").addEventListener("click", () => {
    const password = document.getElementById("newPassInput").value;
    const code = document.getElementById("recCodeInput").value.trim();
    if (password.length < 6) {
      setFieldError("newPassInput", "forgotStep3Error", "Mínimo de 6 caracteres.");
      return;
    }
    UGS.api("/auth/forgot/reset", { method: "POST", body: { email: recoveryEmail, code, password } })
      .then((res) => redirectAfterAuth(res.redirect, "Palavra-passe actualizada!"))
      .catch((err) => {
        setFieldError("newPassInput", "forgotStep3Error", err.message || "Não foi possível redefinir a palavra-passe.");
      });
  });
})();
