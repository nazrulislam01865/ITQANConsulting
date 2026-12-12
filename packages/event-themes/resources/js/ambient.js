/*
 * Festive effects for an event (Itqan event themes): snow, stars, petals and
 * sparkles, drawn on one transparent canvas over the page. Settings come from
 * <div data-event-ambient> (EventTheme::ambient() writes them).
 *
 * - Visitors who ask their device for less motion get nothing at all.
 * - Drawing stops while the tab is hidden and starts again when it is shown.
 * - The canvas ignores the mouse, so links and buttons work as before.
 * - Without this script the page is the same, only without the decoration.
 */
(function () {
  'use strict';

  var host = document.querySelector('[data-event-ambient]');

  if (!host || !window.requestAnimationFrame || !window.matchMedia) {
    return;
  }

  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)');

  if (reduce.matches) {
    return;
  }

  var cfg;

  try {
    cfg = JSON.parse(host.getAttribute('data-event-ambient'));
  } catch (e) {
    return;
  }

  var canvas = document.createElement('canvas');
  var ctx = canvas.getContext('2d');

  if (!ctx) {
    return;
  }

  canvas.className = 'event-ambient';
  canvas.setAttribute('aria-hidden', 'true');
  canvas.style.cssText = 'position:fixed;left:0;top:0;width:100%;height:100%;pointer-events:none;z-index:1;';
  document.body.appendChild(canvas);

  var ratio = Math.min(window.devicePixelRatio || 1, 2);
  var width = 0;
  var height = 0;
  var particles = [];
  var frame = 0;
  var last = 0;
  var clock = 0;
  var running = false;

  function between(range) {
    return range[0] + Math.random() * (range[1] - range[0]);
  }

  function pick(list) {
    return list[Math.floor(Math.random() * list.length)];
  }

  // A particle. Speeds are pixels a second (the config's speed is multiplied by 40).
  function make(scatter) {
    var size = between(cfg.size);

    return {
      x: Math.random() * width,
      y: scatter ? Math.random() * height : -size * 2,
      s: size,
      v: between(cfg.speed) * 40,
      a: Math.random() * Math.PI * 2,
      w: (Math.random() - 0.5) * 1.6,
      p: Math.random() * Math.PI * 2,
      c: pick(cfg.colors)
    };
  }

  function populate() {
    var count = Math.round(cfg.count * cfg.density * (width < 640 ? 0.6 : 1));

    particles = [];

    for (var i = 0; i < Math.min(count, 240); i++) {
      particles.push(make(true));
    }
  }

  function resize() {
    width = window.innerWidth;
    height = window.innerHeight;
    canvas.width = Math.round(width * ratio);
    canvas.height = Math.round(height * ratio);
    ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
  }

  function star(s) {
    ctx.beginPath();

    for (var k = 0; k < 10; k++) {
      var radius = k % 2 ? s * 0.45 : s;
      var angle = (k * Math.PI) / 5 - Math.PI / 2;
      var x = Math.cos(angle) * radius;
      var y = Math.sin(angle) * radius;

      if (k === 0) {
        ctx.moveTo(x, y);
      } else {
        ctx.lineTo(x, y);
      }
    }

    ctx.closePath();
    ctx.fill();
  }

  function sparkle(s) {
    ctx.beginPath();

    for (var k = 0; k < 8; k++) {
      var radius = k % 2 ? s * 0.3 : s;
      var angle = (k * Math.PI) / 4 - Math.PI / 2;
      var x = Math.cos(angle) * radius;
      var y = Math.sin(angle) * radius;

      if (k === 0) {
        ctx.moveTo(x, y);
      } else {
        ctx.lineTo(x, y);
      }
    }

    ctx.closePath();
    ctx.fill();
  }

  function flake(s) {
    ctx.lineWidth = Math.max(1, s / 3);
    ctx.lineCap = 'round';
    ctx.beginPath();

    for (var i = 0; i < 6; i++) {
      var angle = (i * Math.PI) / 3;
      ctx.moveTo(0, 0);
      ctx.lineTo(Math.cos(angle) * s * 2, Math.sin(angle) * s * 2);
    }

    ctx.stroke();
  }

  function petal(s) {
    ctx.beginPath();
    ctx.ellipse(0, 0, s, s * 0.55, 0, 0, Math.PI * 2);
    ctx.fill();
  }

  function dot(s) {
    ctx.beginPath();
    ctx.arc(0, 0, s, 0, Math.PI * 2);
    ctx.fill();
  }

  function draw(p, alpha) {
    ctx.save();
    ctx.translate(p.x, p.y);
    ctx.rotate(p.a);
    ctx.globalAlpha = alpha;
    ctx.fillStyle = p.c;
    ctx.strokeStyle = p.c;

    if (cfg.shape === 'star') {
      star(p.s);
    } else if (cfg.shape === 'sparkle') {
      sparkle(p.s);
    } else if (cfg.shape === 'flake') {
      flake(p.s);
    } else if (cfg.shape === 'petal') {
      petal(p.s);
    } else {
      dot(p.s);
    }

    ctx.restore();
  }

  function tick(now) {
    frame = window.requestAnimationFrame(tick);

    var dt = Math.min((now - last) / 1000, 0.05);
    last = now;
    clock += dt;

    ctx.clearRect(0, 0, width, height);

    for (var i = 0; i < particles.length; i++) {
      var p = particles[i];

      p.y += p.v * dt;

      if (cfg.sway) {
        p.x += Math.sin(clock * 0.9 + p.p) * 18 * dt;
      }

      if (cfg.spin) {
        p.a += p.w * dt;
      }

      if (p.y - p.s * 2 > height) {
        particles[i] = make(false);
        continue;
      }

      draw(p, cfg.twinkle ? 0.3 + 0.7 * (0.5 + 0.5 * Math.sin(clock * 2.2 + p.p)) : 0.9);
    }
  }

  function start() {
    if (running || document.hidden) {
      return;
    }

    running = true;
    last = window.performance ? window.performance.now() : Date.now();
    frame = window.requestAnimationFrame(tick);
  }

  function stop() {
    if (!running) {
      return;
    }

    running = false;
    window.cancelAnimationFrame(frame);
  }

  function onVisibility() {
    if (document.hidden) {
      stop();
    } else {
      start();
    }
  }

  function onMotionChange() {
    if (reduce.matches) {
      stop();
      canvas.remove();
    }
  }

  resize();
  populate();
  window.addEventListener('resize', resize);
  document.addEventListener('visibilitychange', onVisibility);

  if (reduce.addEventListener) {
    reduce.addEventListener('change', onMotionChange);
  } else if (reduce.addListener) {
    reduce.addListener(onMotionChange);
  }

  start();
})();
