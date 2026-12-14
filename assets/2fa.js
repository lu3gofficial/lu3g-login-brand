/* LU3G Login Brand – riquadro "Verifica in due passaggi" nel profilo utente.
   Azioni (AJAX lu3g_2fa, includes/class-2fa.php):
   - start: il sito crea il segreto; qui si disegna il QR code (assets/qr.js, niente servizi esterni) e la chiave;
   - confirm: primo codice dell'app → verifica attiva, compaiono i 10 codici di recupero (copia / scarica .txt);
   - regen: nuovi codici di recupero (serve il codice attuale); disable: spegne (serve il codice);
   - reset: un amministratore la spegne a un altro utente.
   Dopo ogni cambio di stato la pagina si ricarica, così il riquadro mostra lo stato vero. */
(function () {
	'use strict';
	var box = document.getElementById('lu3g-2fa');
	if (!box || !window.LU3G2FA) return;
	var panel = box.querySelector('[data-panel]'), msg = box.querySelector('[data-msg]');

	function say(text, bad) {
		msg.textContent = text || '';
		msg.classList.toggle('is-bad', !!bad);
	}
	function call(act, data) {
		var body = new FormData();
		body.append('action', 'lu3g_2fa');
		body.append('act', act);
		body.append('user', box.getAttribute('data-user'));
		body.append('nonce', box.getAttribute('data-nonce'));
		Object.keys(data || {}).forEach(function (k) { body.append(k, data[k]); });
		return fetch(LU3G2FA.ajax, { method: 'POST', credentials: 'same-origin', body: body })
			.then(function (r) { return r.json(); })
			.then(function (j) {
				if (!j || !j.success) throw new Error((j && j.data && j.data.msg) || 'Operazione non riuscita.');
				return j.data || {};
			});
	}
	function busy(btn, on) {
		if (!btn) return;
		btn.disabled = on;
		btn.classList.toggle('is-busy', on);
	}
	function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

	/* ---------- codici di recupero: elenco, copia, scarica ---------- */
	function showCodes(codes, done) {
		var text = 'Codici di recupero – ' + LU3G2FA.site + '\n' + 'Ognuno vale una volta sola.\n\n' + codes.join('\n') + '\n';
		panel.hidden = false;
		panel.innerHTML =
			'<h3>Codici di recupero</h3>' +
			'<p>Servono per entrare se non hai il telefono. Ognuno vale <strong>una volta sola</strong>. Salvali adesso in un posto sicuro (gestore di password, file protetto, stampa): non verranno più mostrati.</p>' +
			'<ol class="lu3g-2fa__codes">' + codes.map(function (c) { return '<li><code>' + esc(c) + '</code></li>'; }).join('') + '</ol>' +
			'<div class="lu3g-2fa__actions">' +
			'<button type="button" class="button" data-copy>Copia</button>' +
			'<button type="button" class="button" data-download>Scarica .txt</button>' +
			'<button type="button" class="button button-primary" data-done>Ho salvato i codici</button></div>';
		panel.querySelector('[data-copy]').addEventListener('click', function () {
			(navigator.clipboard ? navigator.clipboard.writeText(text) : Promise.reject()).then(
				function () { say('Codici copiati.'); },
				function () { say('Copia non riuscita: selezionali e copiali a mano.', true); }
			);
		});
		panel.querySelector('[data-download]').addEventListener('click', function () {
			var a = document.createElement('a');
			a.href = URL.createObjectURL(new Blob([text], { type: 'text/plain' }));
			a.download = 'codici-recupero-' + (location.hostname || 'sito') + '.txt';
			document.body.appendChild(a); a.click(); a.remove();
		});
		panel.querySelector('[data-done]').addEventListener('click', done || function () { location.reload(); });
		panel.querySelector('[data-done]').focus();
	}

	/* ---------- attivazione: QR code + primo codice ---------- */
	function start(btn) {
		busy(btn, true); say('');
		call('start').then(function (d) {
			var qr = '';
			try { qr = LU3GQR.svg(d.uri, { size: 200, label: 'QR code per l\'app di autenticazione' }); } catch (e) { qr = ''; }
			btn.closest('.lu3g-2fa__body').hidden = true;
			panel.hidden = false;
			panel.innerHTML =
				'<div class="lu3g-2fa__setup">' +
				'<div class="lu3g-2fa__qr">' + qr + '</div>' +
				'<div class="lu3g-2fa__setup-text">' +
				'<h3>1. Inquadra il QR code con l\'app</h3>' +
				'<p>Non riesci a inquadrarlo? Nell\'app scegli "Inserisci una chiave" e scrivi questa:</p>' +
				'<p><code class="lu3g-2fa__key">' + esc(d.secret) + '</code></p>' +
				'<h3>2. Scrivi il codice che compare nell\'app</h3>' +
				'<div class="lu3g-2fa__row"><input type="text" class="regular-text lu3g-2fa__code" id="lu3g-2fa-first" inputmode="numeric" autocomplete="one-time-code" maxlength="8" placeholder="000 000" aria-label="Codice dell\'app"> ' +
				'<button type="button" class="button button-primary" data-confirm>Conferma e attiva</button> ' +
				'<button type="button" class="button-link" data-cancel>Annulla</button></div>' +
				'</div></div>';
			var input = panel.querySelector('#lu3g-2fa-first'), ok = panel.querySelector('[data-confirm]');
			input.focus();
			input.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); ok.click(); } });
			ok.addEventListener('click', function () {
				busy(ok, true); say('');
				call('confirm', { code: input.value }).then(function (r) {
					box.querySelector('[data-pill]').textContent = 'Attiva';
					box.querySelector('[data-pill]').classList.add('is-on');
					say('Verifica in due passaggi attiva.');
					showCodes(r.codes);
				}).catch(function (e) { busy(ok, false); say(e.message, true); input.select(); });
			});
			panel.querySelector('[data-cancel]').addEventListener('click', function () { location.reload(); });
		}).catch(function (e) { busy(btn, false); say(e.message, true); });
	}

	box.addEventListener('click', function (e) {
		var btn = e.target.closest('[data-act]');
		if (!btn) return;
		e.preventDefault();
		var act = btn.getAttribute('data-act');
		var code = (box.querySelector('#lu3g-2fa-code-own') || {}).value || '';
		if (act === 'start') return start(btn);
		if (act === 'reset' && !window.confirm('Disattivare la verifica in due passaggi per questo utente? Al prossimo accesso basterà la password.')) return;
		if ((act === 'regen' || act === 'disable') && !code.trim()) {
			say('Scrivi prima il codice attuale dell\'app (o un codice di recupero).', true);
			box.querySelector('#lu3g-2fa-code-own').focus();
			return;
		}
		if (act === 'disable' && !window.confirm('Disattivare la verifica in due passaggi? All\'accesso basterà di nuovo la password.')) return;
		busy(btn, true); say('');
		call(act, { code: code }).then(function (r) {
			if (r.codes) return showCodes(r.codes);
			say(r.msg || 'Fatto.');
			window.setTimeout(function () { location.reload(); }, 900);
		}).catch(function (err) { busy(btn, false); say(err.message, true); });
	});

	// arrivando da "obbligatoria" (profile.php#lu3g-2fa) il riquadro si vede subito
	if (location.hash === '#lu3g-2fa') box.scrollIntoView({ block: 'start' });
})();
