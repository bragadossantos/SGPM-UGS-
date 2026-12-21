<!DOCTYPE html>
<html lang="pt-PT">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <meta name="author" content="Alunos da UGS do 3º Ano no Curso de Engenharia Informática" />
  <meta name="description" content="Sistema de Gestão da Clínica Universitária - Universidade Gregório Semedo" />
  <title>UGS Clínica Universitária — Autenticação</title>
  <link rel="icon" type="image/png" href="{{ asset('assets/shared/img/logo-ugs-transparent.png') }}?v=2" />
  <link rel="apple-touch-icon" href="{{ asset('assets/shared/img/logo-ugs.png') }}?v=2" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" />
  <link rel="stylesheet" href="{{ asset('assets/login/css/login.css') }}" />
  <script src="{{ asset('assets/shared/js/core.js') }}"></script>
  <script src="{{ asset('assets/shared/js/loader.js') }}"></script>
</head>
<body>
  <div class="bg-stage">
    <div class="bg-orb bg-orb--1" aria-hidden="true"></div>
    <div class="bg-orb bg-orb--2" aria-hidden="true"></div>
    <div class="bg-orb bg-orb--3" aria-hidden="true"></div>
    <div class="bg-orb bg-orb--4" aria-hidden="true"></div>

    <main class="auth-shell" aria-label="Sistema de Gestão da Clínica Universitária UGS">
      <section class="form-panel">
        <div class="brand">
          <div class="brand-logo-wrap">
            <img class="brand-logo" src="{{ asset('assets/shared/img/logo-ugs.png') }}" alt="Logotipo Universidade Gregório Semedo" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';" />
            <span class="brand-logo-fallback">UGS</span>
          </div>
          <div class="brand-text">
            <span class="brand-name">Universidade Gregório Semedo</span>
            <span class="brand-tagline">Gestão Clínica Universitária</span>
          </div>
        </div>

        <div id="viewLogin" class="form-view is-active">
          <h1 class="form-title">Acesso Clínico e Gestão</h1>
          <p class="form-subtitle">Introduza as suas credenciais institucionais para aceder à Clínica Universitária da UGS.</p>

          <form id="loginForm" novalidate>
            <div class="field-group">
              <label class="field-label" for="loginEmail">E-mail Institucional</label>
              <div class="input-wrap">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <rect x="2" y="4" width="20" height="16" rx="3"></rect>
                  <path d="m22 7-10 6L2 7"></path>
                </svg>
                <input class="field-input" type="email" id="loginEmail" placeholder="clinica@ugs.edu.ao" autocomplete="email" required />
              </div>
              <span class="field-error" id="loginEmailError"></span>
            </div>

            <div class="field-group">
              <label class="field-label" for="loginPassword">Palavra-passe</label>
              <div class="input-wrap">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <rect x="3" y="11" width="18" height="11" rx="2"></rect>
                  <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
                <input class="field-input" type="password" id="loginPassword" placeholder="••••••••" autocomplete="current-password" required />
                <button type="button" class="toggle-pw" data-target="loginPassword" aria-label="Mostrar palavra-passe">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                  </svg>
                </button>
              </div>
              <span class="field-error" id="loginPasswordError"></span>
            </div>

            <div class="options-row">
              <label class="custom-checkbox">
                <input type="checkbox" id="rememberSession" checked />
                <span class="checkmark-box">
                  <svg viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="2.2">
                    <polyline points="2 6 5 9 10 3"></polyline>
                  </svg>
                </span>
                <span>Manter turno activo</span>
              </label>
              <button type="button" class="forgot-link" id="btnShowForgot">Recuperar acesso?</button>
            </div>

            <button type="submit" class="btn-primary" id="btnLoginSubmit">
              <span class="spinner" aria-hidden="true"></span>
              <span>Entrar no Sistema</span>
            </button>
          </form>

          <div class="demo-credentials">
            <button type="button" class="chip-cred" data-email="clinica@ugs.edu.ao" data-pass="ugs2026">Enfermagem</button>
            <button type="button" class="chip-cred chip-cred--admin" data-email="admin@ugs.edu.ao" data-pass="admin2026">Direção</button>
            <button type="button" class="chip-cred" data-email="psicologia@ugs.edu.ao" data-pass="psico2026">Psicologia</button>
          </div>

          <div class="campus-note">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
            </svg>
            <span>Dados clínicos protegidos. Acesso restrito por perfil de turno.</span>
          </div>

          <div class="mobile-switch">
            <span>Novo colaborador no turno?</span>
            <button type="button" id="btnMobileRegister">Solicitar Credencial</button>
          </div>
        </div>

        <div id="viewRegister" class="form-view">
          <h1 class="form-title">Registo de Colaborador</h1>
          <p class="form-subtitle">Crie uma credencial de acesso para o corpo clínico ou direção administrativa.</p>

          <form id="registerForm" novalidate>
            <div class="field-group">
              <label class="field-label" for="regName">Nome Completo</label>
              <div class="input-wrap">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                  <circle cx="12" cy="7" r="4"></circle>
                </svg>
                <input class="field-input" type="text" id="regName" placeholder="Ex: Dra. Helena Mateus" required />
              </div>
              <span class="field-error" id="regNameError"></span>
            </div>

            <div class="field-group">
              <label class="field-label" for="regEmail">E-mail Institucional UGS</label>
              <div class="input-wrap">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <rect x="2" y="4" width="20" height="16" rx="3"></rect>
                  <path d="m22 7-10 6L2 7"></path>
                </svg>
                <input class="field-input" type="email" id="regEmail" placeholder="nome@ugs.edu.ao" required />
              </div>
              <span class="field-error" id="regEmailError"></span>
            </div>

            <div class="field-group">
              <label class="field-label" for="regRole">Perfil de Acesso</label>
              <div class="input-wrap">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                  <circle cx="8.5" cy="7" r="4"></circle>
                  <polyline points="17 11 19 13 23 9"></polyline>
                </svg>
                <select class="field-input field-select" id="regRole">
                  <option value="WEB">Enfermeiro(a) — Posto de Primeiros Socorros</option>
                  <option value="PSICOLOGIA">Psicólogo(a) — Apoio ao Estudante (Separado)</option>
                  <option value="ADMIN">Direção / Administração UGS</option>
                </select>
              </div>
            </div>

            <div class="field-group">
              <label class="field-label" for="regPassword">Definir Palavra-passe</label>
              <div class="input-wrap">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <rect x="3" y="11" width="18" height="11" rx="2"></rect>
                  <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
                <input class="field-input" type="password" id="regPassword" placeholder="Mínimo 6 caracteres" required />
              </div>
              <span class="field-error" id="regPasswordError"></span>
            </div>

            <div class="btn-row">
              <button type="button" class="btn-secondary" id="btnBackToLoginFromReg">Voltar</button>
              <button type="submit" class="btn-primary">Criar Conta</button>
            </div>
          </form>
        </div>

        <div id="viewForgot" class="form-view">
          <h1 class="form-title">Recuperar Credencial</h1>
          <p class="form-subtitle">Valide a sua conta institucional para redefinir a palavra-passe.</p>

          <div id="forgotStep1" class="fb-step is-active">
            <div class="field-group">
              <label class="field-label" for="forgotEmailInput">E-mail Institucional</label>
              <div class="input-wrap">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <circle cx="11" cy="11" r="8"></circle>
                  <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input class="field-input" type="email" id="forgotEmailInput" placeholder="clinica@ugs.edu.ao" />
              </div>
              <span class="field-error" id="forgotStep1Error"></span>
            </div>
            <div class="btn-row">
              <button type="button" class="btn-secondary" id="btnCancelForgot">Cancelar</button>
              <button type="button" class="btn-primary" id="btnFindAccount">Localizar Conta</button>
            </div>
          </div>

          <div id="forgotStep2" class="fb-step">
            <div class="fb-account-card">
              <div class="fb-avatar" id="recAvatar">UG</div>
              <div class="fb-account-info">
                <span class="fb-account-name" id="recName">Colaborador UGS</span>
                <span class="fb-account-meta" id="recMeta">clinica@ugs.edu.ao</span>
              </div>
            </div>
            <div class="code-hint">
              <span>Código de segurança gerado: <strong id="demoCodeDisplay">000000</strong></span>
              <button type="button" class="resend-link" id="btnRegenCode">Novo código</button>
            </div>
            <div class="field-group">
              <label class="field-label" for="recCodeInput">Código de 6 dígitos</label>
              <div class="input-wrap">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <rect x="3" y="11" width="18" height="11" rx="2"></rect>
                  <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
                <input class="field-input" type="text" id="recCodeInput" maxlength="6" placeholder="000000" />
              </div>
              <span class="field-error" id="forgotStep2Error"></span>
            </div>
            <div class="btn-row">
              <button type="button" class="btn-secondary" id="btnBackStep1">Voltar</button>
              <button type="button" class="btn-primary" id="btnVerifyCode">Verificar</button>
            </div>
          </div>

          <div id="forgotStep3" class="fb-step">
            <div class="field-group">
              <label class="field-label" for="newPassInput">Nova Palavra-passe</label>
              <div class="input-wrap">
                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <rect x="3" y="11" width="18" height="11" rx="2"></rect>
                  <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
                <input class="field-input" type="password" id="newPassInput" placeholder="Mínimo 6 caracteres" />
              </div>
              <span class="field-error" id="forgotStep3Error"></span>
            </div>
            <div class="btn-row">
              <button type="button" class="btn-secondary" id="btnCancelReset">Cancelar</button>
              <button type="button" class="btn-primary" id="btnSaveNewPass">Guardar e Entrar</button>
            </div>
          </div>
        </div>
      </section>

      <aside class="hero-panel" aria-label="Campus Universidade Gregório Semedo">
        <img class="hero-bg-img" src="{{ asset('assets/shared/img/campus-ugs.jpg') }}" alt="Instalações da Universidade Gregório Semedo" />
        <div class="hero-overlay"></div>

        <div class="clinical-motion-layer" aria-hidden="true">
          <svg class="ecg-wave" viewBox="0 0 400 80" preserveAspectRatio="none">
            <path d="M0,45 L95,45 L110,45 L120,20 L132,68 L144,12 L156,56 L166,45 L260,45 L275,45 L285,24 L296,62 L308,16 L320,52 L330,45 L400,45" />
          </svg>
          <span class="pulse-cross pulse-cross--1">+</span>
          <span class="pulse-cross pulse-cross--2">+</span>
          <span class="pulse-cross pulse-cross--3">+</span>
        </div>

        <div class="hero-top">
          <div class="hero-badge">
            <span class="hero-badge-dot"></span>
            <span>CLÍNICA UNIVERSITÁRIA • UGS</span>
          </div>
        </div>

        <div class="hero-content" id="heroContent">
          <h2 class="hero-title" id="heroTitle">Comunidade Gregoriana Protegida</h2>
          <p class="hero-subtitle" id="heroSubtitle">
            Atendimento médico e de enfermagem, triagem clínica, consultas de especialidade e gestão assistencial integrada para discentes, docentes e colaboradores da UGS.
          </p>
          <button type="button" class="btn-ghost" id="btnHeroToggle">Registar Colaborador</button>
        </div>

        <div class="hero-pills">
          <span class="hero-pill">Triagem Manchester</span>
          <span class="hero-pill">Escala de Glasgow</span>
          <span class="hero-pill">Consultas &amp; Exames</span>
        </div>
      </aside>
    </main>
  </div>

  <div class="toast" id="toast" role="status" aria-live="polite">
    <span class="toast-dot"></span>
    <span id="toastText"></span>
  </div>

  <script src="{{ asset('assets/login/js/login.js') }}"></script>
</body>
</html>
