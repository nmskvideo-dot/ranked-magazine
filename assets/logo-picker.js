const accentHex = document.getElementById('ranked-magazine-accent');
const accentPicker = document.getElementById('ranked-magazine-accent-picker');

if (accentHex && accentPicker) {
  accentPicker.hidden = false;
  accentPicker.addEventListener('change', () => {
    accentHex.value = accentPicker.value;
  });
  accentHex.addEventListener('input', () => {
    if (/^#[0-9a-f]{6}$/i.test(accentHex.value)) {
      accentPicker.value = accentHex.value;
    } else if (/^#[0-9a-f]{3}$/i.test(accentHex.value)) {
      accentPicker.value = accentHex.value.replace(/[0-9a-f]/gi, (digit) => digit + digit);
    }
  });
}

document.querySelectorAll('[data-ranked-logo]').forEach((field) => {
  const input = field.querySelector('input[type="hidden"]');
  const preview = field.querySelector('[data-logo-preview]');
  const choose = field.querySelector('[data-choose-logo]');
  const remove = field.querySelector('[data-remove-logo]');
  let frame;

  choose.addEventListener('click', () => {
    if (!frame) {
      frame = wp.media({
        title: field.dataset.title,
        button: { text: field.dataset.selectLabel },
        library: { type: 'image' },
        multiple: false,
      });

      frame.on('open', () => {
        const selection = frame.state().get('selection');
        selection.reset();
        if (input.value) selection.add(wp.media.attachment(Number(input.value)));
      });

      frame.on('select', () => {
        const image = frame.state().get('selection').first().toJSON();
        input.value = image.id;
        preview.src = image.sizes?.medium?.url ?? image.url;
        preview.hidden = false;
        remove.disabled = false;
        choose.focus();
      });
    }
    frame.open();
  });

  remove.addEventListener('click', () => {
    input.value = '';
    preview.hidden = true;
    preview.removeAttribute('src');
    remove.disabled = true;
    choose.focus();
  });
});
