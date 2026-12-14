/* LU3G Login Brand – generatore di QR code (solo per la verifica in due passaggi).
   Scritto per il plugin, nessuna libreria esterna e nessuna chiamata a servizi: il segreto dell'utente non lascia il sito.
   Segue lo standard QR (ISO/IEC 18004), con lo stesso procedimento del generatore di Project Nayuki (MIT):
   - modalità byte (UTF-8), correzione d'errore M (circa 15% del codice si può rovinare), versioni 1–15 (fino a ~410 byte);
   - Reed–Solomon su GF(256) con polinomio 0x11D, blocchi interlacciati come da tabella dello standard;
   - delle 8 maschere sceglie quella con la penalità più bassa (regole 1, 2 e 4 dello standard).
   Uso: LU3GQR.svg(testo, { size: 200, dark: '#09090b', light: '#ffffff' }) → stringa <svg>. */
(function (root) {
	'use strict';

	// tabelle dello standard per il livello M, indice = versione (0 non usato)
	var ECC_PER_BLOCK = [-1, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24];
	var NUM_BLOCKS = [-1, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10];
	var FORMAT_M = 0; // bit del livello M nel formato

	function utf8(s) {
		var out = [], b = unescape(encodeURIComponent(s));
		for (var i = 0; i < b.length; i++) out.push(b.charCodeAt(i));
		return out;
	}

	function rawModules(ver) {
		var r = (16 * ver + 128) * ver + 64;
		if (ver >= 2) {
			var n = Math.floor(ver / 7) + 2;
			r -= (25 * n - 10) * n - 55;
			if (ver >= 7) r -= 36;
		}
		return r;
	}
	function dataCodewords(ver) {
		return Math.floor(rawModules(ver) / 8) - ECC_PER_BLOCK[ver] * NUM_BLOCKS[ver];
	}

	/* ---------- Reed–Solomon ---------- */
	function mul(x, y) {
		var z = 0;
		for (var i = 7; i >= 0; i--) {
			z = (z << 1) ^ ((z >>> 7) * 0x11d);
			z ^= ((y >>> i) & 1) * x;
		}
		return z & 0xff;
	}
	function rsDivisor(degree) {
		var r = [];
		for (var i = 0; i < degree - 1; i++) r.push(0);
		r.push(1);
		var root = 1;
		for (i = 0; i < degree; i++) {
			for (var j = 0; j < r.length; j++) {
				r[j] = mul(r[j], root);
				if (j + 1 < r.length) r[j] ^= r[j + 1];
			}
			root = mul(root, 0x02);
		}
		return r;
	}
	function rsRemainder(data, div) {
		var r = div.map(function () { return 0; });
		data.forEach(function (b) {
			var f = b ^ r.shift();
			r.push(0);
			div.forEach(function (c, i) { r[i] ^= mul(c, f); });
		});
		return r;
	}

	function encode(text) {
		var bytes = utf8(text), ver, cap;
		for (ver = 1; ver <= 15; ver++) {
			cap = dataCodewords(ver) * 8;
			if (4 + (ver <= 9 ? 8 : 16) + bytes.length * 8 <= cap) break;
		}
		if (ver > 15) throw new Error('Testo troppo lungo per il QR code');

		// bit dei dati: modalità byte, lunghezza, byte, terminatore, riempimento
		var bits = [];
		function put(val, len) { for (var i = len - 1; i >= 0; i--) bits.push((val >>> i) & 1); }
		put(4, 4);
		put(bytes.length, ver <= 9 ? 8 : 16);
		bytes.forEach(function (b) { put(b, 8); });
		put(0, Math.min(4, cap - bits.length));
		put(0, (8 - bits.length % 8) % 8);
		for (var pad = 0xec; bits.length < cap; pad ^= 0xec ^ 0x11) put(pad, 8);
		var data = [];
		for (var i = 0; i < bits.length; i += 8) {
			var v = 0;
			for (var j = 0; j < 8; j++) v = (v << 1) | bits[i + j];
			data.push(v);
		}

		// blocchi con la loro correzione d'errore, poi interlacciati
		var nb = NUM_BLOCKS[ver], eccLen = ECC_PER_BLOCK[ver], raw = Math.floor(rawModules(ver) / 8);
		var nShort = nb - raw % nb, shortLen = Math.floor(raw / nb), div = rsDivisor(eccLen), blocks = [], k = 0;
		for (i = 0; i < nb; i++) {
			var dat = data.slice(k, k + shortLen - eccLen + (i < nShort ? 0 : 1));
			k += dat.length;
			var ecc = rsRemainder(dat, div);
			if (i < nShort) dat.push(0);
			blocks.push(dat.concat(ecc));
		}
		var all = [];
		for (i = 0; i < blocks[0].length; i++) {
			for (j = 0; j < blocks.length; j++) {
				if (i !== shortLen - eccLen || j >= nShort) all.push(blocks[j][i]);
			}
		}
		return { ver: ver, codewords: all };
	}

	function build(text) {
		var enc = encode(text), ver = enc.ver, size = ver * 4 + 17;
		var mod = [], fn = [];
		for (var y = 0; y < size; y++) { mod.push(new Array(size).fill(false)); fn.push(new Array(size).fill(false)); }
		function setF(x, y, dark) { mod[y][x] = dark; fn[y][x] = true; }

		// motivi fissi: righe di sincronismo, quadrati agli angoli, allineamento
		for (var i = 0; i < size; i++) { setF(6, i, i % 2 === 0); setF(i, 6, i % 2 === 0); }
		[[3, 3], [size - 4, 3], [3, size - 4]].forEach(function (c) {
			for (var dy = -4; dy <= 4; dy++) {
				for (var dx = -4; dx <= 4; dx++) {
					var d = Math.max(Math.abs(dx), Math.abs(dy)), xx = c[0] + dx, yy = c[1] + dy;
					if (xx >= 0 && xx < size && yy >= 0 && yy < size) setF(xx, yy, d !== 2 && d !== 4);
				}
			}
		});
		var align = [];
		if (ver > 1) {
			var na = Math.floor(ver / 7) + 2, step = Math.ceil((ver * 4 + 4) / (na * 2 - 2)) * 2;
			align = [6];
			for (var pos = size - 7; align.length < na; pos -= step) align.splice(1, 0, pos);
		}
		for (i = 0; i < align.length; i++) {
			for (var j = 0; j < align.length; j++) {
				if ((i === 0 && j === 0) || (i === 0 && j === align.length - 1) || (i === align.length - 1 && j === 0)) continue;
				for (var ay = -2; ay <= 2; ay++) {
					for (var ax = -2; ax <= 2; ax++) setF(align[i] + ax, align[j] + ay, Math.max(Math.abs(ax), Math.abs(ay)) !== 1);
				}
			}
		}
		function drawFormat(mask) {
			var data = (FORMAT_M << 3) | mask, rem = data;
			for (var i = 0; i < 10; i++) rem = (rem << 1) ^ ((rem >>> 9) * 0x537);
			var b = ((data << 10) | rem) ^ 0x5412;
			var bit = function (i) { return ((b >>> i) & 1) !== 0; };
			for (i = 0; i <= 5; i++) setF(8, i, bit(i));
			setF(8, 7, bit(6)); setF(8, 8, bit(7)); setF(7, 8, bit(8));
			for (i = 9; i < 15; i++) setF(14 - i, 8, bit(i));
			for (i = 0; i < 8; i++) setF(size - 1 - i, 8, bit(i));
			for (i = 8; i < 15; i++) setF(8, size - 15 + i, bit(i));
			setF(8, size - 8, true);
		}
		drawFormat(0);
		if (ver >= 7) {
			var rem = ver;
			for (i = 0; i < 12; i++) rem = (rem << 1) ^ ((rem >>> 11) * 0x1f25);
			var vb = (ver << 12) | rem;
			for (i = 0; i < 18; i++) {
				var bt = ((vb >>> i) & 1) !== 0, a = size - 11 + i % 3, c2 = Math.floor(i / 3);
				setF(a, c2, bt); setF(c2, a, bt);
			}
		}

		// dati a zig-zag, a coppie di colonne da destra verso sinistra
		var cw = enc.codewords, n = 0;
		for (var right = size - 1; right >= 1; right -= 2) {
			if (right === 6) right = 5;
			for (var vert = 0; vert < size; vert++) {
				for (j = 0; j < 2; j++) {
					var x = right - j, up = ((right + 1) & 2) === 0, yy2 = up ? size - 1 - vert : vert;
					if (!fn[yy2][x] && n < cw.length * 8) {
						mod[yy2][x] = ((cw[n >>> 3] >>> (7 - (n & 7))) & 1) !== 0;
						n++;
					}
				}
			}
		}

		function applyMask(m) {
			for (var y = 0; y < size; y++) {
				for (var x = 0; x < size; x++) {
					if (fn[y][x]) continue;
					var inv;
					switch (m) {
						case 0: inv = (x + y) % 2 === 0; break;
						case 1: inv = y % 2 === 0; break;
						case 2: inv = x % 3 === 0; break;
						case 3: inv = (x + y) % 3 === 0; break;
						case 4: inv = (Math.floor(x / 3) + Math.floor(y / 2)) % 2 === 0; break;
						case 5: inv = x * y % 2 + x * y % 3 === 0; break;
						case 6: inv = (x * y % 2 + x * y % 3) % 2 === 0; break;
						default: inv = ((x + y) % 2 + x * y % 3) % 2 === 0;
					}
					if (inv) mod[y][x] = !mod[y][x];
				}
			}
		}
		function penalty() {
			var p = 0, dark = 0, x, y;
			for (y = 0; y < size; y++) {
				var runR = 1, runC = 1;
				for (x = 0; x < size; x++) {
					if (mod[y][x]) dark++;
					if (x > 0) {
						if (mod[y][x] === mod[y][x - 1]) { runR++; if (runR === 5) p += 3; else if (runR > 5) p++; } else runR = 1;
						if (mod[x][y] === mod[x - 1][y]) { runC++; if (runC === 5) p += 3; else if (runC > 5) p++; } else runC = 1;
					}
					if (x > 0 && y > 0 && mod[y][x] === mod[y][x - 1] && mod[y][x] === mod[y - 1][x] && mod[y][x] === mod[y - 1][x - 1]) p += 3;
				}
			}
			var total = size * size;
			p += Math.floor(Math.abs(dark * 20 - total * 10) / total) * 10;
			return p;
		}
		var best = 0, bestP = Infinity;
		for (var m = 0; m < 8; m++) {
			applyMask(m); drawFormat(m);
			var pp = penalty();
			if (pp < bestP) { bestP = pp; best = m; }
			applyMask(m); // annulla (la maschera è uno XOR)
		}
		applyMask(best); drawFormat(best);
		return { size: size, modules: mod, version: ver, mask: best };
	}

	function svg(text, opt) {
		opt = opt || {};
		var q = build(text), border = 4, dim = q.size + border * 2, d = '';
		for (var y = 0; y < q.size; y++) {
			for (var x = 0; x < q.size; x++) {
				if (q.modules[y][x]) d += 'M' + (x + border) + ',' + (y + border) + 'h1v1h-1z';
			}
		}
		var px = opt.size || 200;
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + dim + ' ' + dim + '" width="' + px + '" height="' + px + '" shape-rendering="crispEdges" role="img" aria-label="' + (opt.label || 'QR code') + '">'
			+ '<rect width="100%" height="100%" fill="' + (opt.light || '#ffffff') + '"/><path d="' + d + '" fill="' + (opt.dark || '#09090b') + '"/></svg>';
	}

	root.LU3GQR = { build: build, svg: svg };
})(window);
