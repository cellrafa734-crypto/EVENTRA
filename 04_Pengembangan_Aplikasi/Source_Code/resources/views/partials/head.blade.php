<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="icon" type="image/svg+xml" href="{{ asset('assets/img/favicon.svg') }}">
<script>
(() => {
  let theme = 'dark';
  try {
    const savedTheme = localStorage.getItem('eventra-theme');
    if (savedTheme === 'light' || savedTheme === 'dark') theme = savedTheme;
  } catch (error) {
    console.warn('EVENTRA could not read the saved theme preference.', error);
  }
  document.documentElement.dataset.theme = theme;
})();
</script>
<link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=2">
