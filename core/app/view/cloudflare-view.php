<?php
// cloudflare-view.php
// Lanzador directo a Cloudflare Dashboard en ventana externa
?>
<script>
window.addEventListener('DOMContentLoaded', function() {
  if (typeof launchAppWindow === 'function') {
    launchAppWindow('https://dash.cloudflare.com/', 'Cloudflare Dashboard');
  } else {
    window.open('https://dash.cloudflare.com/', '_blank');
  }
  window.location.replace('./?view=embed&app=superset');
});
</script>
