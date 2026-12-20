/* Skalička: vánoční motiv. Sníh s velkými vločkami, adventní kalendář podle data s otáčecími kartami, náhled pro správce. */
(function () {
	'use strict';

	var cfg = window.SK_XMAS || null;
	if (!cfg) { return; }

	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var year = cfg.year || 2026;
	var allOpen = !!cfg.preview; // správce vidí v náhledu všechna okénka otevřená

	function pad(n) { return (n < 10 ? '0' : '') + n; }
	function $(id) { return document.getElementById(id); }

	function pragueToday() {
		var p = {};
		new Intl.DateTimeFormat('en-GB', { timeZone: 'Europe/Prague', year: 'numeric', month: '2-digit', day: '2-digit' })
			.formatToParts(new Date()).forEach(function (x) { p[x.type] = x.value; });
		return p.year + '-' + p.month + '-' + p.day;
	}

	var realToday = pragueToday();
	var forced = null;
	if (cfg.preview) {
		var m = /[?&]vanoce_den=([0-9-]+)/.exec(location.search);
		if (m) { forced = /^\d{1,2}$/.test(m[1]) ? year + '-12-' + pad(parseInt(m[1], 10)) : m[1]; allOpen = false; }
	}
	var today = forced || realToday;

	function doorDate(n) { return year + '-12-' + pad(n); }
	function czDate(n) { return n + '. prosince'; }

	/* ---------- Lišta: po 1. 1. se schová ---------- */
	function updateBar() {
		var bar = $('sk-xbar');
		if (!bar) { return; }
		var after = bar.getAttribute('data-hide-after');
		bar.hidden = !!(after && today >= after && !cfg.preview);
	}

	/* ---------- Silvestr: odpočet do půlnoci v liště ---------- */
	function silvestrCountdown() {
		var out = $('sk-odpocet-cas');
		if (!out || !cfg.midnight) { return; }
		var end = Date.parse(cfg.midnight);
		function tick() {
			var ms = end - Date.now();
			if (ms <= 0) { out.textContent = '0:00:00 – šťastný nový rok!'; clearInterval(t); return; }
			var s = Math.floor(ms / 1000);
			var h = Math.floor(s / 3600), m = Math.floor((s % 3600) / 60), sec = s % 60;
			out.textContent = h + ':' + pad(m) + ':' + pad(sec);
		}
		var t = setInterval(tick, 1000);
		tick();
	}

	/* ---------- Adventní kalendář ---------- */
	var grid = $('sk-advent-grid');
	var dlg = $('sk-door-dlg');
	var card = $('sk-card');
	var note = $('sk-advent-note');
	var greet = $('sk-advent-greet');
	var count = $('sk-advent-count');
	var byNum = {};
	(cfg.doors || []).forEach(function (d) { byNum[d.n] = d; });

	function isOpen(n) { return allOpen || today >= doorDate(n); }

	function daysTo(a, b) { return Math.round((Date.parse(b + 'T12:00:00Z') - Date.parse(a + 'T12:00:00Z')) / 86400000); }

	function updateDoors() {
		if (!grid) { return; }
		var doors = grid.querySelectorAll('.sk-door');
		for (var i = 0; i < doors.length; i++) {
			var el = doors[i];
			var n = parseInt(el.getAttribute('data-n'), 10);
			var open = isOpen(n);
			var isToday = today === doorDate(n);
			el.classList.toggle('is-open', open);
			el.classList.toggle('is-locked', !open);
			el.classList.toggle('is-today', isToday);
			el.setAttribute('aria-disabled', open ? 'false' : 'true');
			var sr = el.querySelector('.sk-door-sr');
			if (sr) {
				sr.textContent = 'Okénko ' + n + (open ? ', klikněte pro otevření' : ', zatím zavřené, otevře se ' + czDate(n));
			}
		}
		if (greet) { greet.hidden = !(today >= year + '-12-25' && today <= year + '-12-27'); }
		if (count) {
			var d = daysTo(today, year + '-12-24');
			if (d > 1) { count.textContent = 'Do Štědrého dne zbývá ' + d + (d < 5 ? ' dny' : ' dní'); count.hidden = false; }
			else if (d === 1) { count.textContent = 'Zítra je Štědrý den'; count.hidden = false; }
			else if (d === 0) { count.textContent = 'Dnes je Štědrý den'; count.hidden = false; }
			else { count.hidden = true; }
		}
		if (note) {
			if (allOpen) { note.textContent = 'Náhled: všechna okénka jsou otevřená. Veřejnost je uvidí podle data.'; }
			else if (today < doorDate(1)) { note.textContent = 'První okénko se otevře 1. prosince.'; }
			else if (today < doorDate(24)) { note.textContent = 'Dnes je otevřeno ' + parseInt(today.slice(8), 10) + '. okénko. Další přibývají každý den.'; }
			else { note.textContent = ''; }
		}
	}

	function confetti(x, y) {
		if (reduce) { return; }
		var c = document.createElement('canvas');
		c.className = 'sk-konfety';
		c.setAttribute('aria-hidden', 'true');
		var dpr = Math.min(window.devicePixelRatio || 1, 2);
		var W = window.innerWidth, H = window.innerHeight;
		c.width = W * dpr; c.height = H * dpr;
		document.body.appendChild(c);
		var g = c.getContext('2d');
		g.scale(dpr, dpr);
		var colors = ['#FECC06', '#C0301F', '#2E8B57', '#ffffff', '#E24B37', '#FFF1B8'];
		var ps = [];
		for (var i = 0; i < 36; i++) {
			var a = Math.random() * Math.PI * 2, s = 3 + Math.random() * 6;
			ps.push({ x: x, y: y, vx: Math.cos(a) * s, vy: Math.sin(a) * s - 3, r: 3 + Math.random() * 4, c: colors[i % colors.length], rot: Math.random() * 6, vr: (Math.random() - .5) * .4, star: i % 3 === 0 });
		}
		var t0 = performance.now();
		(function frame(t) {
			var k = (t - t0) / 1300;
			g.clearRect(0, 0, W, H);
			ps.forEach(function (p) {
				p.x += p.vx; p.y += p.vy; p.vy += .22; p.vx *= .985; p.rot += p.vr;
				g.save();
				g.globalAlpha = Math.max(0, 1 - k);
				g.translate(p.x, p.y); g.rotate(p.rot);
				g.fillStyle = p.c;
				if (p.star) {
					g.beginPath();
					for (var j = 0; j < 5; j++) {
						g.lineTo(Math.cos(j * 1.2566 - 1.5708) * p.r * 1.6, Math.sin(j * 1.2566 - 1.5708) * p.r * 1.6);
						g.lineTo(Math.cos(j * 1.2566 - 0.9425) * p.r * .7, Math.sin(j * 1.2566 - 0.9425) * p.r * .7);
					}
					g.closePath(); g.fill();
				} else {
					g.fillRect(-p.r, -p.r / 2, p.r * 2, p.r);
				}
				g.restore();
			});
			if (k < 1) { requestAnimationFrame(frame); } else { c.remove(); }
		})(t0);
	}

	// Otočení karty: čelní strana (hádanka) ↔ zadní strana (řešení).
	function flip(on) {
		if (!card) { return; }
		card.classList.toggle('is-flipped', on);
		var f = $('sk-card-front'), b = $('sk-card-back');
		if (f) { if (on) { f.setAttribute('inert', ''); } else { f.removeAttribute('inert'); } }
		if (b) { if (on) { b.removeAttribute('inert'); } else { b.setAttribute('inert', ''); } }
	}

	function showDoor(n, el) {
		var d = byNum[n];
		if (!d || !dlg) { return; }
		flip(false);
		$('sk-door-big').textContent = n;
		$('sk-door-title').textContent = d.t;
		$('sk-door-text').textContent = d.x;
		var a = $('sk-door-link');
		if (d.u) { a.href = d.u; a.textContent = d.l || 'Více'; a.hidden = false; } else { a.hidden = true; }
		var cb = $('sk-door-candles'), tp = d.c ? $('sk-candles-' + d.c) : null;
		if (cb) { if (tp) { cb.innerHTML = tp.innerHTML; cb.hidden = false; } else { cb.innerHTML = ''; cb.hidden = true; } }
		var fb = $('sk-door-flip');
		if (d.a) { fb.textContent = d.b || 'Ukaž řešení'; fb.hidden = false; $('sk-door-ans').textContent = d.a; } else { fb.hidden = true; }
		if (typeof dlg.showModal === 'function') { dlg.showModal(); } else { dlg.setAttribute('open', ''); }
		var r = el.getBoundingClientRect();
		confetti(r.left + r.width / 2, r.top + r.height / 2);
	}

	if (grid) {
		grid.addEventListener('click', function (ev) {
			var el = ev.target.closest && ev.target.closest('.sk-door');
			if (!el) { return; }
			var n = parseInt(el.getAttribute('data-n'), 10);
			if (isOpen(n)) {
				showDoor(n, el);
			} else {
				el.classList.remove('is-shake'); void el.offsetWidth; el.classList.add('is-shake');
				if (note) { note.textContent = 'Okénko ' + n + ' se otevře ' + czDate(n) + '.'; }
			}
		});
	}
	if (dlg) {
		dlg.addEventListener('click', function (ev) { if (ev.target === dlg) { dlg.close(); } });
		var fl = $('sk-door-flip'), bk = $('sk-door-back');
		if (fl) { fl.addEventListener('click', function () { flip(true); }); }
		if (bk) { bk.addEventListener('click', function () { flip(false); }); }
	}

	// Sněhulák po klepnutí poskočí.
	var sneh = $('sk-snehulak');
	if (sneh) {
		sneh.addEventListener('click', function () {
			sneh.classList.remove('is-hop'); void sneh.offsetWidth; sneh.classList.add('is-hop');
		});
	}

	/* ---------- Sníh: velké rozeznatelné vločky + drobné tečky ---------- */
	function flakeSprite(size, dpr) {
		var s = Math.ceil(size * dpr), c = document.createElement('canvas');
		c.width = c.height = s;
		var g = c.getContext('2d');
		g.translate(s / 2, s / 2); g.lineCap = 'round';
		var L = s / 2 - 3 * dpr;
		function arms(width, color) {
			g.strokeStyle = color; g.lineWidth = width;
			for (var i = 0; i < 6; i++) {
				g.save(); g.rotate(i * Math.PI / 3);
				g.beginPath(); g.moveTo(0, 0); g.lineTo(0, -L);
				g.moveTo(0, -L * .55); g.lineTo(-L * .28, -L * .78);
				g.moveTo(0, -L * .55); g.lineTo(L * .28, -L * .78);
				g.moveTo(0, -L * .28); g.lineTo(-L * .16, -L * .42);
				g.moveTo(0, -L * .28); g.lineTo(L * .16, -L * .42);
				g.stroke(); g.restore();
			}
		}
		var w = Math.max(1.6 * dpr, s / 12);
		arms(w + 2.4 * dpr, 'rgba(30,70,55,.38)');
		arms(w, '#ffffff');
		return c;
	}

	function snow() {
		if (reduce || !document.querySelector('.sk-front')) { return; }
		if (navigator.connection && navigator.connection.saveData) { return; }
		var c = document.createElement('canvas');
		c.className = 'sk-snow';
		c.setAttribute('aria-hidden', 'true');
		document.body.appendChild(c);
		var g = c.getContext('2d');
		var dpr = Math.min(window.devicePixelRatio || 1, 1.5);
		var sprites = [flakeSprite(22, dpr), flakeSprite(34, dpr), flakeSprite(48, dpr)];
		var W = 0, H = 0, flakes = [], dots = [], running = true;

		function makeFlake(anywhere) {
			var k = Math.floor(Math.random() * 3);
			return { k: k, x: Math.random() * W, y: anywhere ? Math.random() * H : -50, v: .35 + (2 - k) * .12 + Math.random() * .25, d: Math.random() * 6.28, s: .004 + Math.random() * .008, a: Math.random() * 6.28, ra: (Math.random() - .5) * .012 };
		}
		function makeDot(anywhere) {
			var big = Math.random();
			return { x: Math.random() * W, y: anywhere ? Math.random() * H : -10, r: 1.2 + big * big * 2.4, v: .4 + big * .8, d: Math.random() * 6.28, s: .004 + Math.random() * .01 };
		}
		function size() {
			W = window.innerWidth; H = window.innerHeight;
			c.width = W * dpr; c.height = H * dpr;
			g.setTransform(dpr, 0, 0, dpr, 0, 0);
			var nf = W < 700 ? 7 : 15, nd = W < 700 ? 14 : 36;
			while (flakes.length < nf) { flakes.push(makeFlake(true)); }
			flakes.length = nf;
			while (dots.length < nd) { dots.push(makeDot(true)); }
			dots.length = nd;
		}
		function draw() {
			if (!running) { return; }
			g.clearRect(0, 0, W, H);
			var i, f, sp, sz;
			for (i = 0; i < flakes.length; i++) {
				f = flakes[i];
				f.y += f.v; f.d += f.s; f.a += f.ra; f.x += Math.sin(f.d) * .5;
				if (f.y > H + 50) { flakes[i] = makeFlake(false); continue; }
				sp = sprites[f.k]; sz = sp.width / dpr;
				g.save(); g.translate(f.x, f.y); g.rotate(f.a);
				g.drawImage(sp, -sz / 2, -sz / 2, sz, sz);
				g.restore();
			}
			g.fillStyle = cfg.silvestr ? 'rgba(254,204,6,.95)' : 'rgba(255,255,255,.92)';
			g.strokeStyle = 'rgba(30,70,55,.18)';
			g.lineWidth = 1;
			for (i = 0; i < dots.length; i++) {
				f = dots[i];
				f.y += f.v; f.d += f.s; f.x += Math.sin(f.d) * .45;
				if (f.y > H + 10) { dots[i] = makeDot(false); continue; }
				g.beginPath(); g.arc(f.x, f.y, f.r, 0, 6.2832); g.fill(); g.stroke();
			}
			requestAnimationFrame(draw);
		}
		size();
		window.addEventListener('resize', size);
		document.addEventListener('visibilitychange', function () {
			running = !document.hidden;
			if (running) { requestAnimationFrame(draw); }
		});
		requestAnimationFrame(draw);
	}

	/* ---------- Ovládání náhledu pro správce ---------- */
	function previewBox() {
		if (!cfg.preview) { return; }
		var box = document.createElement('div');
		box.className = 'sk-xprev';
		var opts = '<option value="">Dnešní datum</option>';
		for (var d = 1; d <= 28; d++) {
			opts += '<option value="' + year + '-12-' + pad(d) + '">' + d + '. 12.</option>';
		}
		opts += '<option value="' + (year + 1) + '-01-01">1. 1.</option>';
		box.innerHTML = '<b>Náhled vánočního motivu</b><br>Vidíš ho jen ty, veřejnost zatím nic nevidí.'
			+ '<label><input type="checkbox" id="sk-xprev-all"' + (allOpen ? ' checked' : '') + '>Všechna okénka otevřená</label>'
			+ '<label>Datum pro zkoušku<select id="sk-xprev-d">' + opts + '</select></label>'
			+ '<button type="button" id="sk-xprev-x">Skrýt</button>';
		document.body.appendChild(box);
		$('sk-xprev-all').addEventListener('change', function () { allOpen = this.checked; updateDoors(); });
		$('sk-xprev-d').addEventListener('change', function () {
			today = this.value || realToday;
			if (this.value) { allOpen = false; $('sk-xprev-all').checked = false; }
			updateDoors(); updateBar();
		});
		$('sk-xprev-x').addEventListener('click', function () { box.remove(); });
	}

	updateBar();
	updateDoors();
	previewBox();
	silvestrCountdown();
	snow();
})();
