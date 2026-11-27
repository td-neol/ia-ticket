<?php
// n8n-view.php
// Lanzador directo a n8n Workflows en ventana externa
?>
<script>
window.addEventListener('DOMContentLoaded', function() {
  if (typeof launchAppWindow === 'function') {
    launchAppWindow('https://neolpharma.app.n8n.cloud/home/workflows', 'n8n Workflows');
  } else {
    window.open('https://neolpharma.app.n8n.cloud/home/workflows', '_blank');
  }
  window.location.replace('./?view=embed&app=superset');
});
</script>
