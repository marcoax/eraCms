{{-- Admin fonts and colour scheme. The script runs before the CSS so the dark theme never flashes light; `resources/js/admin/theme.ts` toggles and stores the choice. --}}
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans:wght@400;500;600&display=swap" />
<script>
    document.documentElement.classList.toggle('dark', (localStorage.getItem('admin-theme') ?? (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')) === 'dark');
</script>
