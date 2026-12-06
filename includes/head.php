<?php
$pageTitle = $pageTitle ?? 'TiramKu — Monitoring & Otomasi Jamur Tiram';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            sans: ['"Inter"', 'system-ui', 'sans-serif'],
          },
          colors: {
            canvas: '#F8FAFC',
            surface: '#FFFFFF',
            subtle: '#E2E8F0',
            brand: {
              DEFAULT: '#16A34A',
              hover: '#15803D',
              light: '#DCFCE7',
              dark: '#064E3B',
            },
            ink: {
              primary: '#0F172A',
              muted: '#64748B',
            },
          },
          boxShadow: {
            card: '0 1px 2px 0 rgba(15, 23, 42, 0.04)',
            drawer: '-8px 0 24px rgba(15, 23, 42, 0.08)',
          },
        },
      },
    };
  </script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
  <link rel="stylesheet" href="../assets/css/custom.css?v=<?= filemtime(__DIR__ . '/../assets/css/custom.css') ?>" />
</head>

<body class="bg-canvas text-ink-primary font-sans antialiased selection:bg-emerald-100 selection:text-emerald-800">
<script>
  if (localStorage.getItem('tiramku_sidebar_collapsed') === '1') document.body.classList.add('sidebar-collapsed');
</script>
<a href="#mainContent" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[70] focus:px-4 focus:py-2 focus:rounded-lg focus:bg-white focus:text-sm focus:font-semibold focus:text-slate-900 focus:shadow-lg">Lewati ke konten</a>
