{{-- ضغط الصور في المتصفح قبل الرفع (أطول ضلع 1600px، JPEG بجودة 0.8؛ لا يُستبدل الأصل إن لم يصغر). مصدره سند الشراء؛ يُضمَّن بصفحات المستندات ذات الصور.
     window.pushImg(arr, file) يضيف {src,file} للمصفوفة ويضغط بالخلفية؛ window.imgPending > 0 = ضغط جارٍ (انتظره قبل الحفظ). --}}
<script>
(function () {
  window.imgPending = 0;
  function compress(file) {
    return new Promise(function (ok) {
      if (!/^image\/(jpeg|png|webp)$/.test(file.type) || !window.createImageBitmap) return ok(file);
      createImageBitmap(file).then(function (bm) {
        var sc = Math.min(1, 1600 / Math.max(bm.width, bm.height)), c = document.createElement('canvas');
        c.width = Math.round(bm.width * sc); c.height = Math.round(bm.height * sc);
        var x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(bm, 0, 0, c.width, c.height);
        c.toBlob(function (b) {
          if (!b || b.size >= file.size) return ok(file);
          ok(new File([b], (file.name || 'image').replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' }));
        }, 'image/jpeg', 0.8);
      }).catch(function () { ok(file); });
    });
  }
  window.pushImg = function (arr, fl) {
    var m = { src: URL.createObjectURL(fl), file: fl }; arr.push(m); window.imgPending++;
    compress(fl).then(function (f) { m.file = f; window.imgPending--; });
    return m;
  };
})();
</script>
