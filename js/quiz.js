// ===== Nexas Académie — Student quiz taking =====
(function () {
  const QUIZ_ID = window.NEXAS_QUIZ_ID;
  const container = document.getElementById('quizContainer');
  let questions = [];
  const picked = {};

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  }

  async function api(url, opts) {
    const res = await fetch(url, opts);
    let data;
    try { data = await res.json(); } catch (e) { data = { ok: false, error: 'Réponse serveur invalide.' }; }
    if (!res.ok && !data.error) data.error = 'Erreur ' + res.status;
    return data;
  }

  function renderError(msg) {
    container.innerHTML = `<div class="empty-state"><p>${esc(msg)}</p></div>`;
  }

  function renderQuiz(data) {
    questions = data.questions;
    const quiz = data.quiz;
    container.innerHTML = `
      <div class="quiz-card">
        <h4>${esc(quiz.title)}</h4>
        <p style="font-size:13px; color:var(--text-mid);">${esc(quiz.description || '')}</p>
        <div class="quiz-meta">
          <span>${questions.length} question(s)</span>
          <span>Seuil de réussite : ${quiz.passing_score}%</span>
          <span>Tentative n° ${data.attempt_number}</span>
        </div>
      </div>
      <form id="quizForm">
        ${questions.map((q, qi) => `
          <div class="quiz-question">
            <h5>${qi + 1}. ${esc(q.question_text)}</h5>
            ${q.options.map(o => `
              <div class="quiz-option" data-qid="${q.id}" data-oid="${o.id}" onclick="NexasQuiz.pick(${q.id}, ${o.id})">
                <span>${esc(o.option_text)}</span>
              </div>
            `).join('')}
          </div>
        `).join('')}
        <button type="submit" class="btn btn-gold btn-block">Soumettre le quiz</button>
      </form>
    `;
    document.getElementById('quizForm').addEventListener('submit', submitQuiz);
  }

  function pick(questionId, optionId) {
    picked[questionId] = optionId;
    document.querySelectorAll(`.quiz-option[data-qid="${questionId}"]`).forEach(el => {
      el.classList.toggle('picked', Number(el.dataset.oid) === optionId);
    });
  }

  async function submitQuiz(e) {
    e.preventDefault();
    if (Object.keys(picked).length < questions.length) {
      if (!confirm('Certaines questions sont sans réponse. Soumettre quand même ?')) return;
    }
    const btn = e.target.querySelector('button[type="submit"]');
    btn.disabled = true; btn.textContent = 'Envoi...';

    const fd = new FormData();
    fd.append('action', 'submit');
    fd.append('quiz_id', QUIZ_ID);
    fd.append('answers', JSON.stringify(picked));
    const data = await api('api/quiz-attempts.php', { method: 'POST', body: fd });

    if (!data.ok) {
      btn.disabled = false; btn.textContent = 'Soumettre le quiz';
      alert(data.error || 'Une erreur est survenue.');
      return;
    }
    renderResult(data);
  }

  function renderResult(data) {
    // Mark each question's option as correct/incorrect using only the
    // per-question boolean the server returned — never a revealed answer
    // key for questions the student got wrong.
    const byQuestion = {};
    data.results.forEach(r => { byQuestion[r.question_id] = r.is_correct; });
    document.querySelectorAll('.quiz-option').forEach(el => {
      const qid = Number(el.dataset.qid);
      const oid = Number(el.dataset.oid);
      if (picked[qid] === oid) {
        el.classList.add(byQuestion[qid] ? 'correct' : 'incorrect');
      }
    });

    const resultHtml = `
      <div class="quiz-result">
        <h3>${data.passed ? '🎉 Quiz réussi !' : 'Quiz non réussi'}</h3>
        <div class="score">${data.score_percent}%</div>
        <p class="text-low">${data.correct_count} / ${data.total_questions} bonnes réponses — seuil requis : ${data.passing_score}%</p>
        <div class="flex gap-12 mt-24" style="justify-content:center;">
          ${data.attempts_remaining === null || data.attempts_remaining > 0
            ? '<a href="quiz.php?id=' + QUIZ_ID + '" class="btn btn-gold">Retenter le quiz</a>'
            : ''}
          <a href="quiz.php" class="btn btn-ghost">Retour aux quiz</a>
        </div>
      </div>`;
    document.getElementById('quizForm').insertAdjacentHTML('afterend', resultHtml);
    document.getElementById('quizForm').querySelector('button[type="submit"]').remove();
    document.querySelectorAll('.quiz-option').forEach(el => el.style.pointerEvents = 'none');
  }

  window.NexasQuiz = { pick };

  (async function init() {
    const data = await api('api/quiz-attempts.php?action=take&id=' + QUIZ_ID);
    if (!data.ok) { renderError(data.error || 'Impossible de charger ce quiz.'); return; }
    renderQuiz(data);
  })();
})();
