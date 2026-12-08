</div>
<footer>© <?php echo date('Y'); ?> <?php echo tr('ক্যাম্পাস ক্যান্টিন — ভালো খাবার, দ্রুত সেবা।','Campus Canteen — Good food, served fast.'); ?></footer>
</div>
</div>
<script>
function setLang(l){ document.cookie = 'lang=' + l + '; path=/; max-age=31536000'; location.reload(); }
function toggleDark(){
  var d = document.body.classList.toggle('dark');
  localStorage.setItem('cc-theme', d ? 'dark' : 'light');
}
if (localStorage.getItem('cc-theme') === 'dark') document.body.classList.add('dark');
</script>
</body>
</html>
