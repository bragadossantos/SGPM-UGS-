<!DOCTYPE html>
<html lang="pt-PT">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <meta name="author" content="Alunos da UGS do 3º Ano no Curso de Engenharia Informática" />
  <title>@yield('title', 'UGS Clínica Universitária')</title>
  <link rel="icon" type="image/png" href="{{ asset('assets/shared/img/logo-ugs-transparent.png') }}?v=2" />
  <link rel="apple-touch-icon" href="{{ asset('assets/shared/img/logo-ugs.png') }}?v=2" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" />
  <script>window.__UGS_BOOTSTRAP__ = @json($bootstrap);</script>
  <script src="{{ asset('assets/shared/js/core.js') }}"></script>
  <script src="{{ asset('assets/shared/js/loader.js') }}"></script>
  <link rel="stylesheet" href="{{ asset('assets/shared/css/base.css') }}" />
  <link rel="stylesheet" href="{{ asset('assets/shared/css/layout.css') }}" />
  <link rel="stylesheet" href="{{ asset('assets/shared/css/components.css') }}" />
  @stack('styles')
  <link rel="stylesheet" href="{{ asset('assets/shared/css/motion.css') }}" />
  <link rel="stylesheet" href="{{ asset('assets/shared/css/responsive.css') }}" />
</head>
<body data-page="@yield('page')">
  <div id="pageContent">
    @yield('content')
  </div>

  @stack('modals')

  <script src="{{ asset('assets/shared/js/ui.js') }}"></script>
  <script src="{{ asset('assets/shared/js/shell.js') }}"></script>
  @stack('scripts')
</body>
</html>
