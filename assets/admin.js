/* Settings page: open the collapsed section when the browser rejects a value inside it, so the message is visible. */
document.addEventListener('invalid', function (event) {
  var section = event.target.closest('.pish-settings details');
  if (section) section.open = true;
}, true);

/* Settings page: show the value of the opacity sliders. */
document.addEventListener('input', function (event) {
  if (!event.target.matches('.pish-settings input[type="range"]')) return;
  event.target.parentNode.querySelector('output').textContent = event.target.value + '%';
});
