<!-- Dark mode init - HARUS di <head> sebelum CSS render -->
<script>
(function(){
  if(localStorage.getItem('siarsip_dark')==='1'){
    document.documentElement.classList.add('dark-mode');
  }
})();
</script>
<style>
/* Terapkan dark-mode ke html element juga */
html.dark-mode body,
html.dark-mode { background: #0a0f1e !important; }
</style>
