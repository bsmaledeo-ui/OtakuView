
(function () {
    'use strict';

    var pwInput = document.getElementById('register_password');
    var fillEl  = document.getElementById('strengthFill');
    var hintEl  = document.getElementById('strengthHint');

    if (!pwInput || !fillEl || !hintEl) return;

    // Strength level definitions: score ceiling, bar width, colour, label
    var levels = [
        { max: 0,  w: '0%',   color: 'transparent', label: 'Enter a password' },
        { max: 3,  w: '25%',  color: '#ef4444',      label: 'Weak' },
        { max: 5,  w: '50%',  color: '#f59e0b',      label: 'Fair' },
        { max: 7,  w: '75%',  color: '#06b6d4',      label: 'Good' },
        { max: 99, w: '100%', color: '#22c55e',       label: 'Strong' },
    ];

    // Update the strength bar whenever the password field changes
    pwInput.addEventListener('input', function () {
        var v     = this.value;
        var score = 0;

        if (v.length >= 6)           score++;
        if (v.length >= 10)          score++;
        if (/[A-Z]/.test(v))         score++;
        if (/[0-9]/.test(v))         score++;
        if (/[^A-Za-z0-9]/.test(v))  score++;
        if (v.length >= 14)          score++;
        if (v.length >= 18)          score++;

        var lvl = levels.find(function (l) { return score <= l.max; }) || levels[levels.length - 1];

        fillEl.style.width      = lvl.w;
        fillEl.style.background = lvl.color;
        hintEl.textContent      = lvl.label;
        hintEl.style.color      = lvl.color === 'transparent' ? '#475569' : lvl.color;
    });
})();
