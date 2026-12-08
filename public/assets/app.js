// The site works without this file. It adds the live basket, the countdown,
// photo shrinking and camera scanning.
const $ = (selector, from = document) => from.querySelector(selector);
const $$ = (selector, from = document) => [...from.querySelectorAll(selector)];

const pounds = (pence) => '£' + (pence / 100).toLocaleString('en-GB', { minimumFractionDigits: pence % 100 ? 2 : 0 });

/** Neighbouring free seats in one row or table, as near the front and middle as possible. */
function findTogether(boxes, size, zone) {
  const lines = new Map();
  for (const box of boxes) {
    if (box.dataset.zone !== zone) continue;
    const line = Number(box.dataset.line);
    if (!lines.has(line)) lines.set(line, []);
    lines.get(line).push(box);
  }
  let best = null;
  for (const [line, seats] of lines) {
    for (let start = 0; start + size <= seats.length; start++) {
      const group = seats.slice(start, start + size);
      if (group.some((seat) => seat.disabled)) continue;
      const middle = group.reduce((sum, seat) => sum + Number(seat.dataset.x), 0) / size;
      const cost = line * 2 + Math.abs(middle - 50) * 0.35;
      if (!best || cost < best.cost) best = { cost, group };
    }
  }
  return best?.group ?? null;
}

function seating(form) {
  const prices = JSON.parse(form.dataset.prices);
  const types = JSON.parse(form.dataset.types);
  const chosen = new Map(Object.entries(JSON.parse(form.dataset.mine)));
  const max = Number(form.dataset.max);
  const boxes = $$('.seat input', form);
  const warning = $('[data-warning]', form);

  function warn(text) {
    warning.textContent = text;
    warning.hidden = !text;
  }

  function draw() {
    const list = $('[data-list]', form);
    list.replaceChildren();
    let total = 0;
    for (const [code, type] of chosen) {
      const box = boxes.find((b) => b.value === code);
      const pence = prices[box.dataset.zone][type];
      total += pence;
      const row = document.createElement('li');
      const name = document.createElement('span');
      name.textContent = box.dataset.label;
      const select = document.createElement('select');
      select.name = `type[${code}]`;
      select.setAttribute('aria-label', `Ticket for ${box.dataset.label}`);
      for (const [key, label] of Object.entries(types)) select.add(new Option(label, key, false, key === type));
      select.addEventListener('change', () => {
        chosen.set(code, select.value);
        draw();
        $$('select', list).find((s) => s.name === select.name)?.focus();
      });
      const cost = document.createElement('b');
      cost.textContent = pounds(pence);
      const remove = document.createElement('button');
      remove.type = 'button';
      remove.className = 'link-danger';
      remove.textContent = 'Remove';
      remove.setAttribute('aria-label', `Remove ${box.dataset.label}`);
      remove.addEventListener('click', () => {
        box.checked = false;
        chosen.delete(code);
        draw();
      });
      row.append(name, select, cost, remove);
      list.append(row);
    }
    $('[data-empty]', form).hidden = chosen.size > 0;
    $('[data-total-row]', form).hidden = chosen.size === 0;
    $('[data-total]', form).textContent = pounds(total);
    const needsAdult = form.dataset.needsAdult === '1' && chosen.size > 0 && ![...chosen.values()].includes('adult');
    warn(needsAdult ? 'Children must come with a grown-up. Make at least one ticket an adult.' : '');
    const go = $('[data-go]', form);
    go.disabled = chosen.size === 0 || needsAdult;
    go.textContent = chosen.size ? `Hold ${chosen.size === 1 ? 'this seat' : `these ${chosen.size} seats`}` : 'Hold these seats';
  }

  for (const box of boxes) {
    box.addEventListener('change', () => {
      if (box.checked && chosen.size >= max) {
        box.checked = false;
        warn(`You can have up to ${max} seats at a time.`);
        return;
      }
      box.checked ? chosen.set(box.value, 'adult') : chosen.delete(box.value);
      draw();
    });
  }

  $('[data-picker]', form).hidden = false;
  $('[data-best]', form).addEventListener('click', () => {
    const size = Number($('[data-party]', form).value);
    const group = findTogether(boxes, size, $('[data-zone]', $('[data-picker]', form)).value);
    if (!group) return warn(`There are not ${size} seats left together there. Try the other kind, or pick them yourself.`);
    const before = [...chosen.values()];
    for (const box of boxes) box.checked = group.includes(box);
    chosen.clear();
    group.forEach((box, i) => chosen.set(box.value, before[i] ?? 'adult'));
    draw();
    group[0].closest('.seat').scrollIntoView({ block: 'nearest', inline: 'center' });
  });
  draw();
}

function countdown(element) {
  const ends = Date.now() + Number(element.dataset.countdown) * 1000;
  const tick = () => {
    const left = Math.max(0, Math.round((ends - Date.now()) / 1000));
    element.firstChild.textContent = 'We are holding your seats for ';
    $('strong', element).textContent = `${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}`;
    element.classList.toggle('soon', left < 60);
    if (left === 0) location.assign(element.dataset.expired);
    else setTimeout(tick, 1000);
  };
  // Screen readers hear the time once, not every second.
  element.setAttribute('aria-live', 'off');
  tick();
}

/** Shrinks the photo in the browser. Drawing it again also drops the location hidden inside. */
function photo(field) {
  const own = $('[data-own]', field);
  const sample = $('[data-sample]', field);
  sample?.addEventListener('change', () => { own.hidden = sample.checked; });
  const input = $('input[type=file]', field);
  input.addEventListener('change', async () => {
    const file = input.files[0];
    if (!file) return;
    try {
      const picture = await createImageBitmap(file);
      const scale = Math.min(1, 480 / Math.max(picture.width, picture.height));
      const canvas = document.createElement('canvas');
      canvas.width = Math.round(picture.width * scale);
      canvas.height = Math.round(picture.height * scale);
      canvas.getContext('2d').drawImage(picture, 0, 0, canvas.width, canvas.height);
      const small = await new Promise((done) => canvas.toBlob(done, 'image/jpeg', 0.85));
      const files = new DataTransfer();
      files.items.add(new File([small], 'photo.jpg', { type: 'image/jpeg' }));
      input.files = files.files;
      const preview = $('[data-preview]', field);
      preview.src = URL.createObjectURL(small);
      preview.hidden = false;
    } catch {
      // Not a picture: the server will explain.
    }
  });
}

async function gate(form) {
  if (!('BarcodeDetector' in window)) return;
  const button = $('[data-camera]', form);
  const video = $('video', form);
  button.hidden = false;
  button.addEventListener('click', async () => {
    try {
      video.srcObject = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
    } catch {
      button.textContent = 'The camera is blocked';
      return;
    }
    video.hidden = false;
    await video.play();
    const detector = new BarcodeDetector({ formats: ['qr_code'] });
    const look = async () => {
      const [found] = await detector.detect(video).catch(() => []);
      if (!found) return requestAnimationFrame(look);
      video.srcObject.getTracks().forEach((track) => track.stop());
      $('#code').value = found.rawValue;
      form.submit();
    };
    look();
  });
}

$$('[data-seating]').forEach(seating);
$$('[data-countdown]').forEach(countdown);
$$('[data-photo]').forEach(photo);
$$('[data-gate]').forEach(gate);
$$('[data-print]').forEach((button) => { button.hidden = false; button.addEventListener('click', () => print()); });
$$('[data-confirm]').forEach((form) => form.addEventListener('submit', (event) => { if (!confirm(form.dataset.confirm)) event.preventDefault(); }));
$$('form').forEach((form) => form.addEventListener('submit', (event) => {
  // One press, one payment.
  const button = $('[data-once]', form);
  if (button && !event.defaultPrevented) setTimeout(() => { button.disabled = true; button.textContent = 'Paying…'; });
}));
// Coming back with the browser's Back button must not leave the button stuck.
addEventListener('pageshow', (event) => { if (event.persisted) location.reload(); });
