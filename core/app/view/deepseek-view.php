<?php
// deepseek-view.php
// Lanzador directo a DeepSeek Platform en ventana externa
?>
<script>
window.addEventListener('DOMContentLoaded', function() {
  if (typeof launchAppWindow === 'function') {
    launchAppWindow('https://platform.deepseek.com/usage', 'DeepSeek Platform');
  } else {
    window.open('https://platform.deepseek.com/usage', '_blank');
  }
  window.location.replace('./?view=embed&app=superset');
});
</script>
