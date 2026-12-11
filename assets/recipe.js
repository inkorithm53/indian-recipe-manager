(function () {
  function ready() {
    document.querySelectorAll('.irm-like-button').forEach(function (button) {
      var id = button.getAttribute('data-recipe');
      var key = 'irm-liked-' + id;
      var label = button.querySelector('.irm-like-label');
      if (window.localStorage && localStorage.getItem(key)) {
        button.disabled = true;
        label.textContent = irmRecipe.liked;
      }
      button.addEventListener('click', function () {
        if (button.disabled) return;
        button.disabled = true;
        var body = new URLSearchParams({ action: 'irm_like_recipe', nonce: irmRecipe.nonce, recipe_id: id });
        fetch(irmRecipe.ajaxUrl, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' }, body: body.toString() })
          .then(function (response) { return response.json(); })
          .then(function (result) {
            if (!result.success) throw new Error(irmRecipe.error);
            button.querySelector('.irm-like-count').textContent = result.data.count;
            label.textContent = irmRecipe.liked;
            if (window.localStorage) localStorage.setItem(key, '1');
          })
          .catch(function () { button.disabled = false; window.alert(irmRecipe.error); });
      });
    });
    document.querySelectorAll('.irm-copy-link').forEach(function (button) {
      button.addEventListener('click', function () {
        var url = button.getAttribute('data-url');
        if (navigator.clipboard && window.isSecureContext) {
          navigator.clipboard.writeText(url).then(function () { button.textContent = irmRecipe.copied; });
        } else {
          var input = document.createElement('textarea'); input.value = url; document.body.appendChild(input); input.select(); document.execCommand('copy'); input.remove(); button.textContent = irmRecipe.copied;
        }
      });
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ready); else ready();
})();
