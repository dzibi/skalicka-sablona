/* Skalička: vánoční motiv. Sníh na hlavní stránce, adventní kalendář podle data, náhled pro správce. */
(function () {
	'use strict';

	var cfg = window.SK_XMAS || null;
	if (!cfg) { return; }

	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var year = cfg.year || 2026;

	function pad(n) { return (n < 10 ? '0' : '') + n; }

	// Dnešní datum v Praze ve tvaru 2026-12-02.
	function pragueToday() {
		var p = {};
		new Intl.DateTimeFormat('en-GB', { timeZone: 'Europe/Prague', year: 'numeric', month: '2-digit', day: '2-digit' })
			.formatToParts(new Date()).forEach(function (x) { p[x.type] = x.value; });
		return p.year + '-' + p.month + '-' + p.day;
	}

	// Náhled správce: ?vanoce_den=15 (den v prosinci) nebo ?vanoce_den=2026-12-26.
	var forced = null;
	if (cfg.preview) {
		var m = /[?&]vanoce_den=([0-9-]+)/.exec(location.search);
		if (m) { forced = /^\d{1,2}$/.test(m[1]) ? year + '-12-' + pad(parseInt(m[1], 10)) : m[1]; }
	}
	var today = forced || pragueToday();

	function doorDate(n) { return year + '-12-' + pad(n); }

	/* ---------- Lišta: po 1. 1. se schová ---------- */
	function updateBar() {
		var bar = document.getElementById('sk-xbar');
		if (!bar) { return; }
		var after = bar.getAttribute('data-hide-after');
		bar.hidden = !!(after && today >= after && !cfg.preview);
	}

	/* ---------- Adventní kalendář ---------- */
	var grid = document.getElementById('sk-advent-grid');
	var dlg = document.getElementById('sk-door-dlg');
	var note = document.getElementById('sk-advent-note');
	var greet = document.getElementById('sk-advent-greet');
	var byNum = {};
	(cfg.doors || []).forEach(function (d) { byNum[d.n] = d; });

	function czDate(n) { return n + '. prosince'; }

	function updateDoors() {
		if (!grid) { return; }
		var doors = grid.querySelectorAll('.sk-door');
		for (var i = 0; i < doors.length; i++) {
			var el = doors[i];
			var n = parseInt(el.getAttribute('data-n'), 10);
			var open = today >= doorDate(n);
			var isToday = today === doorDate(n);
			el.classList.toggle('is-open', open);
			el.classList.toggle('is-locked', !open);
			el.classList.toggle('is-today', isToday);
			el.setAttribute('aria-disabled', open ? 'false' : 'true');
			var sr = el.querySelector('.sk-door-sr');
			if (sr) {
				sr.textContent = 'Okénko ' + n + (open ? (isToday ? ', dnešní, klikněte pro otevření' : ', klikněte pro otevření') : ', zatím zavřené, otevře se ' + czDate(n));
			}
		}
		if (greet) { greet.hidden = !(today >= year + '-12-25' && today <= year + '-12-27'); }
		if (note) {
			if (today < doorDate(1)) { note.textContent = 'První okénko se otevře 1. prosince.'; }
			else if (today <= doorDate(24)) { note.textContent = 'Dnes je otevřeno ' + parseInt(today.slice(8), 10) + '. okénko.'; }
			else { note.textContent = ''; }
			if (today >= doorDate(1) && today < doorDate(24)) {
				note.textContent += ' Další okénka se otevírají každý den.';
			}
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
		var colors = ['#FECC06', '#E84F37', '#B2DCD9', '#A3CBD6', '#ffffff', '#E9B679'];
		var ps = [];
		for (var i = 0; i < 34; i++) {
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

	function showDoor(n, el, ev) {
		var d = byNum[n];
		if (!d || !dlg) { return; }
		document.getElementById('sk-door-big').textContent = n;
		document.getElementById('sk-door-title').textContent = d.t;
		document.getElementById('sk-door-text').textContent = d.x;
		var a = document.getElementById('sk-door-link');
		if (d.u) { a.href = d.u; a.textContent = d.l || 'Více'; a.hidden = false; } else { a.hidden = true; }
		if (typeof dlg.showModal === 'function') { dlg.showModal(); } else { dlg.setAttribute('open', ''); }
		var r = el.getBoundingClientRect();
		confetti(r.left + r.width / 2, r.top + r.height / 2);
	}

	if (grid) {
		grid.addEventListener('click', function (ev) {
			var el = ev.target.closest && ev.target.closest('.sk-door');
			if (!el) { return; }
			var n = parseInt(el.getAttribute('data-n'), 10);
			if (today >= doorDate(n)) {
				showDoor(n, el, ev);
			} else {
				el.classList.remove('is-shake'); void el.offsetWidth; el.classList.add('is-shake');
				if (note) { note.textContent = 'Okénko ' + n + ' se otevře ' + czDate(n) + '.'; }
			}
		});
	}
	if (dlg) {
		dlg.addEventListener('click', function (ev) { if (ev.target === dlg) { dlg.close(); } });
	}

	/* ---------- Sníh (jen hlavní stránka, lehký) ---------- */
	function snow() {
		if (reduce || !document.querySelector('.sk-front')) { return; }
		if (navigator.connection && navigator.connection.saveData) { return; }
		var c = document.createElement('canvas');
		c.className = 'sk-snow';
		c.setAttribute('aria-hidden', 'true');
		document.body.appendChild(c);
		var g = c.getContext('2d');
		var dpr = Math.min(window.devicePixelRatio || 1, 1.5);
		var W = 0, H = 0, flakes = [], running = true;

		function size() {
			W = window.innerWidth; H = window.innerHeight;
			c.width = W * dpr; c.height = H * dpr;
			g.setTransform(dpr, 0, 0, dpr, 0, 0);
			var n = W < 700 ? 24 : 55;
			while (flakes.length < n) { flakes.push(make(true)); }
			flakes.length = n;
		}
		function make(anywhere) {
			var big = Math.random();
			return { x: Math.random() * W, y: anywhere ? Math.random() * H : -10, r: 1.4 + big * big * 3.2, v: .35 + big * .9, d: Math.random() * 6.28, s: .004 + Math.random() * .01 };
		}
		function draw() {
			if (!running) { return; }
			g.clearRect(0, 0, W, H);
			g.fillStyle = 'rgba(255,255,255,.92)';
			g.strokeStyle = 'rgba(60,50,49,.10)';
			g.lineWidth = 1;
			for (var i = 0; i < flakes.length; i++) {
				var f = flakes[i];
				f.y += f.v; f.d += f.s; f.x += Math.sin(f.d) * .45;
				if (f.y > H + 10) { flakes[i] = make(false); continue; }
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
		box.innerHTML = '<b>Náhled vánočního motivu</b><br>Vidíš ho jen ty. Veřejnost zatím nic nevidí.<label>Zkusit jiné datum<select id="sk-xprev-d">' + opts + '</select></label><button type="button" id="sk-xprev-x">Skrýt</button>';
		document.body.appendChild(box);
		document.getElementById('sk-xprev-d').addEventListener('change', function () {
			today = this.value || pragueToday();
			updateDoors(); updateBar();
		});
		document.getElementById('sk-xprev-x').addEventListener('click', function () { box.remove(); });
	}

	updateBar();
	updateDoors();
	previewBox();
	snow();
})();
