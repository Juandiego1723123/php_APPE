/* =============================================
   APPE — Main JavaScript
   ============================================= */

const SVG_EYE     = `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>`;
const SVG_EYE_OFF = `<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>`;

/* ── Password Toggle ─────────────────────────── */
function initPasswordToggles() {
    document.querySelectorAll('.toggle-password').forEach(btn => {
        btn.addEventListener('click', () => {
            const input = btn.closest('.input-wrapper').querySelector('input');
            const isText = input.type === 'text';
            input.type = isText ? 'password' : 'text';
            btn.innerHTML = isText ? SVG_EYE : SVG_EYE_OFF;
        });
    });
}

/* ── Toast ───────────────────────────────────── */
function showToast(message, type = 'info', duration = 3500) {
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    const icons = { success: '✓', error: '✕', info: 'i' };
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `<span style="font-weight:700">${icons[type]||icons.info}</span><span>${message}</span>`;
    container.appendChild(toast);
    setTimeout(() => {
        toast.classList.add('hiding');
        toast.addEventListener('animationend', () => toast.remove(), { once: true });
    }, duration);
}

/* ── Form Validation ─────────────────────────── */
function showFieldError(input, message) {
    input.classList.add('error');
    input.classList.add('shake');
    input.addEventListener('animationend', () => input.classList.remove('shake'), { once: true });
    const errorEl = document.querySelector(`[data-error="${input.name}"]`);
    if (errorEl) { errorEl.textContent = message; errorEl.classList.add('visible'); }
}

function clearFieldError(input) {
    input.classList.remove('error');
    const errorEl = document.querySelector(`[data-error="${input.name}"]`);
    if (errorEl) errorEl.classList.remove('visible');
}

function validateRegisterForm() {
    const form = document.getElementById('registerForm');
    if (!form) return true;
    const fields = {
        nombre:   { el: form.nombre,   min: 2, msg: 'Name must be at least 2 characters.' },
        apellido: { el: form.apellido, min: 2, msg: 'Last name must be at least 2 characters.' },
        username: { el: form.username, min: 3, msg: 'Username must be at least 3 characters.' },
        email:    { el: form.email,    min: 0, msg: 'Please enter a valid email.' },
        password: { el: form.password, min: 6, msg: 'Password must be at least 6 characters.' },
    };
    let valid = true;
    Object.entries(fields).forEach(([key, { el, min, msg }]) => {
        if (!el) return;
        clearFieldError(el);
        const val = el.value.trim();
        if (!val || (min > 0 && val.length < min)) { showFieldError(el, msg); valid = false; }
        if (key === 'email' && val && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) { showFieldError(el, msg); valid = false; }
    });
    const pw = form.password, cpw = form.confirm_password;
    if (pw && cpw) {
        clearFieldError(cpw);
        if (pw.value !== cpw.value) { showFieldError(cpw, 'Passwords do not match.'); valid = false; }
    }
    return valid;
}

function initInputClear() {
    document.querySelectorAll('.form-input').forEach(input => {
        input.addEventListener('input', () => clearFieldError(input));
    });
}

/* ── Button Ripple ───────────────────────────── */
function initRipple() {
    document.querySelectorAll('.btn').forEach(btn => {
        btn.addEventListener('click', function (e) {
            const r = document.createElement('span');
            const rect = btn.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            r.style.cssText = `
                position:absolute;width:${size}px;height:${size}px;
                left:${e.clientX - rect.left - size/2}px;
                top:${e.clientY - rect.top  - size/2}px;
                border-radius:50%;background:rgba(255,255,255,0.18);
                transform:scale(0);pointer-events:none;
                animation:rippleAnim 0.55s ease forwards;
            `;
            btn.style.position = 'relative';
            btn.style.overflow = 'hidden';
            btn.appendChild(r);
            r.addEventListener('animationend', () => r.remove(), { once: true });
        });
    });
}

/* ── Number Counter Animation ────────────────── */
function animateCounter(el, target, duration = 1100) {
    const suffix = el.dataset.suffix || '';
    const start  = performance.now();
    function tick(now) {
        const pct = Math.min((now - start) / duration, 1);
        const ease = 1 - Math.pow(1 - pct, 3);
        el.textContent = Math.round(target * ease) + suffix;
        if (pct < 1) requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
}

function initCounters() {
    document.querySelectorAll('[data-counter]').forEach(el => {
        const target = parseFloat(el.dataset.counter);
        const obs = new IntersectionObserver(entries => {
            if (entries[0].isIntersecting) {
                animateCounter(el, target);
                obs.disconnect();
            }
        }, { threshold: 0.5 });
        obs.observe(el);
    });
}

/* ── Accordion ───────────────────────────────── */
function initAccordion() {
    document.querySelectorAll('.content-card-header').forEach(header => {
        header.addEventListener('click', () => {
            const card   = header.closest('.content-card');
            const isOpen = card.classList.contains('open');
            document.querySelectorAll('.content-card.open').forEach(c => c.classList.remove('open'));
            if (!isOpen) card.classList.add('open');
        });
    });
}

/* ── Quiz Logic ──────────────────────────────── */
let quizState = { questions: [], current: 0, score: 0, answered: false };

function initQuiz() {
    const dataEl = document.getElementById('quizData');
    if (!dataEl) return;
    quizState.questions = JSON.parse(dataEl.dataset.questions || '[]');
    quizState.current   = 0;
    quizState.score     = 0;
    renderQuestion();
}

function renderQuestion(direction = 1) {
    const qCard = document.getElementById('quizContainer') || document.querySelector('.quiz-question-card');

    if (qCard && direction !== 0) {
        qCard.style.animation = 'questionIn 0.35s cubic-bezier(0.22,1,0.36,1) both';
    }

    const q     = quizState.questions[quizState.current];
    const total = quizState.questions.length;
    const idx   = quizState.current;

    quizState.answered = false;

    const pct = (idx / total) * 100;
    const bar = document.getElementById('quizProgressBar');
    if (bar) bar.style.width = pct + '%';
    const counter = document.getElementById('quizCounter');
    if (counter) counter.textContent = `Question ${idx + 1}/${total}`;
    const qText = document.getElementById('quizQuestion');
    if (qText) qText.textContent = q.pregunta;

    const opts   = ['a','b','c','d'];
    const labels = { a: q.opcion_a, b: q.opcion_b, c: q.opcion_c, d: q.opcion_d };
    const optList = document.getElementById('optionsList');
    if (!optList) return;
    optList.innerHTML = '';

    opts.forEach((letter, i) => {
        const btn = document.createElement('button');
        btn.className = 'option-btn';
        btn.dataset.letter = letter;
        btn.style.opacity = '0';
        btn.style.transform = 'translateX(20px)';
        btn.innerHTML = `<span class="option-letter">${letter.toUpperCase()}</span><span>${labels[letter]}</span>`;
        btn.addEventListener('click', () => selectOption(letter, q.respuesta_correcta));
        optList.appendChild(btn);

        // Stagger entrance
        setTimeout(() => {
            btn.style.transition = 'opacity 0.3s ease, transform 0.3s cubic-bezier(0.22,1,0.36,1)';
            btn.style.opacity    = '1';
            btn.style.transform  = 'translateX(0)';
        }, i * 60 + 80);
    });

    const nextBtn = document.getElementById('quizNextBtn');
    if (nextBtn) nextBtn.classList.remove('visible');
}

function selectOption(selected, correct) {
    if (quizState.answered) return;
    quizState.answered = true;
    if (selected === correct) quizState.score++;

    document.querySelectorAll('.option-btn').forEach(btn => {
        btn.disabled = true;
        if (btn.dataset.letter === correct) btn.classList.add('correct');
        else if (btn.dataset.letter === selected) btn.classList.add('wrong');
    });

    const nextBtn = document.getElementById('quizNextBtn');
    if (nextBtn) {
        nextBtn.classList.add('visible');
        nextBtn.textContent = quizState.current + 1 < quizState.questions.length ? 'Next →' : 'See Results';
    }
}

function nextQuestion() {
    quizState.current++;
    if (quizState.current >= quizState.questions.length) {
        submitQuiz();
    } else {
        const qCard = document.querySelector('.quiz-question-card');
        if (qCard) {
            qCard.style.animation = 'questionOut 0.22s ease forwards';
            setTimeout(() => {
                qCard.style.animation = '';
                renderQuestion(1);
            }, 220);
        } else {
            renderQuestion(1);
        }
    }
}

function submitQuiz() {
    const form = document.getElementById('quizSubmitForm');
    if (!form) return;
    form.querySelector('[name="score"]').value   = quizState.score;
    form.querySelector('[name="total"]').value   = quizState.questions.length;
    form.querySelector('[name="percent"]').value = Math.round((quizState.score / quizState.questions.length) * 100);
    form.submit();
}

/* ── Circular Progress ───────────────────────── */
function initCircularProgress() {
    document.querySelectorAll('[data-circle-progress]').forEach(el => {
        const pct    = parseFloat(el.dataset.circleProgress) || 0;
        const circle = el.querySelector('.circle-fill');
        if (!circle) return;
        const r = 52, c = 2 * Math.PI * r;
        circle.style.strokeDasharray  = c;
        circle.style.strokeDashoffset = c;
        const obs = new IntersectionObserver(entries => {
            if (entries[0].isIntersecting) {
                requestAnimationFrame(() => {
                    circle.style.strokeDashoffset = c - (pct / 100) * c;
                });
                obs.disconnect();
            }
        });
        obs.observe(el);
    });
}

/* ── Search ──────────────────────────────────── */
function initSearch() {
    const input = document.getElementById('searchInput');
    if (!input) return;
    input.addEventListener('input', () => {
        const q = input.value.toLowerCase().trim();
        document.querySelectorAll('[data-searchable]').forEach(el => {
            el.style.display = el.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });
}

/* ── Modal ───────────────────────────────────── */
function openModal(id) {
    const overlay = document.getElementById(id);
    if (overlay) overlay.classList.add('open');
}

function closeModal(id) {
    const overlay = document.getElementById(id);
    if (overlay) overlay.classList.remove('open');
}

document.addEventListener('click', e => {
    if (e.target.classList.contains('modal-overlay')) e.target.classList.remove('open');
});

/* ── Nav active state ────────────────────────── */
function setActiveNav() {
    const path = window.location.pathname;
    document.querySelectorAll('.nav-item').forEach(item => {
        const href = item.getAttribute('href') || '';
        if (href && path.includes(href.split('/').pop().replace('.php',''))) {
            item.classList.add('active');
        }
    });
}

/* ── Page link transitions ───────────────────── */
function initPageTransitions() {
    document.querySelectorAll('a[href]:not([href^="#"]):not([href^="mailto"])').forEach(link => {
        link.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            if (!href || href.startsWith('http') || href.startsWith('javascript')) return;
            e.preventDefault();
            const wrapper = document.querySelector('.app-wrapper');
            if (wrapper) {
                wrapper.style.animation = 'pageSweepOut 0.22s ease forwards';
                setTimeout(() => { window.location.href = href; }, 200);
            } else {
                window.location.href = href;
            }
        });
    });
}

/* ── Scroll-reveal via IntersectionObserver ──── */
function initScrollReveal() {
    const els = document.querySelectorAll('.card, .topic-card, .stat-card, .historial-card, .topic-progress-card');
    const obs = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity  = '1';
                entry.target.style.transform = 'translateY(0)';
                obs.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1, rootMargin: '0px 0px -30px 0px' });

    els.forEach(el => {
        if (!el.closest('.stagger')) {
            el.style.opacity   = '0';
            el.style.transform = 'translateY(14px)';
            el.style.transition = 'opacity 0.4s ease, transform 0.4s cubic-bezier(0.22,1,0.36,1)';
            obs.observe(el);
        }
    });
}

/* ── Init ────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {
    initPasswordToggles();
    initInputClear();
    initAccordion();
    initQuiz();
    initCircularProgress();
    initSearch();
    initRipple();
    initCounters();
    initScrollReveal();
    setActiveNav();

    // Page transitions — exclude forms to avoid blocking submit
    setTimeout(initPageTransitions, 100);
});
