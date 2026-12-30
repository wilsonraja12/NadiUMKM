"use strict";

const hermesInFlight = new Map();

function fetchHermesFactor(form, factorKey) {
 if (state.hermesForm === form && state.hermesQuestions[factorKey]) {
  return Promise.resolve(state.hermesQuestions[factorKey]);
 }
 const key = form + ':' + factorKey;
 if (hermesInFlight.has(key)) return hermesInFlight.get(key);
 const request = api('assessment_ai', {form_id: form, factor: factorKey})
  .then(({result}) => {
   if (state.hermesForm === form) {
    state.hermesQuestions[factorKey] = result;
    saveDraft();
   }
   return result;
  })
  .finally(() => {
   hermesInFlight.delete(key);
  });
 hermesInFlight.set(key, request);
 return request;
}

function prefetchNextHermesFactor(form) {
 if (state.busy || state.hermesForm !== form || hermesInFlight.size > 0) return;
 const ordered = factors.slice(state.step + 1).concat(factors.slice(0, state.step));
 const next = ordered.find(item => !state.hermesQuestions[item.key]);
 if (!next) return;
 fetchHermesFactor(form, next.key).catch(() => {});
}

function hermesQuestionMarkup(factor) {
 const card = state.hermesQuestions?.[factor.key];
 if (!card) {
  const rows = [1,2,3,4,5].map(n => `<div class="hermes-skeleton-row"><span class="answer-number">${n}</span><span class="hermes-skeleton-line"></span></div>`).join('');
  return `<div class="hermes-loading" role="status"><p class="hermes-question-status"><span class="hermes-spinner" aria-hidden="true"></span>Menyiapkan pertanyaan dan pilihan jawaban sesuai usahamu…</p><div class="hermes-skeleton" aria-hidden="true"><div class="hermes-skeleton-title"></div>${rows}</div></div>`;
 }
 return `<h2>${esc(card.question)}</h2><fieldset class="answer-options">
  <legend class="sr-only">${esc(factor.name)}</legend>
  ${card.choices.map((choice,index)=>{
   const score=index+1;
   const selected=state.answers[factor.key]===score;
   return `<label class="answer ${selected?'chosen':''}"><input type="radio" name="score" value="${score}" ${selected?'checked':''}><span class="answer-number">${score}</span><span>${esc(choice)}</span><span class="answer-check">${icon('check')}</span></label>`;
  }).join('')}
 </fieldset>`;
}

async function loadHermesQuestion() {
 const target = document.querySelector('#hermes-question');
 const factor = factors[state.step];
 if (!target || !factor) return;
 const form = state.hermesForm;
 if (state.hermesQuestions[factor.key]) {
  prefetchNextHermesFactor(form);
  return;
 }
 if (target.dataset.loading) return;
 target.dataset.loading = 'true';
 target.setAttribute('aria-busy','true');
 target.innerHTML = hermesQuestionMarkup(factor);
 try {
  await fetchHermesFactor(form, factor.key);
  if (!target.isConnected || state.hermesForm!==form || factors[state.step]?.key!==factor.key) return;
  target.innerHTML=hermesQuestionMarkup(factor);
  prefetchNextHermesFactor(form);
 } catch (error) {
  if (target.isConnected && factors[state.step]?.key===factor.key) {
   target.innerHTML=`<p class="notice error" role="alert">${esc(error.message)}</p><button type="button" class="btn secondary" data-hermes-retry>Coba muat pertanyaan lagi</button>`;
  }
 } finally {
  delete target.dataset.loading;
  target.removeAttribute('aria-busy');
 }
}

document.addEventListener('click',event=>{
 if (event.target.closest('[data-hermes-retry]')) loadHermesQuestion();
 if (event.target.closest('[data-hermes-restart]') && confirm('Mulai ulang penilaian ini? Jawaban draf akan dikosongkan.')) {
  try { sessionStorage.removeItem(draftKey()); } catch {}
  loadDraft();
  wizardRender();
 }
});

function hermesFeedback(result) {
 if (!result) return '';
 const fields = result.prioritas_faktor
  ? {rangkuman:'Rangkuman',kekuatan:'Kekuatan usaha'}
  : {rangkuman:'Rangkuman',kekuatan:'Yang sudah berjalan',prioritas:'Fokus perbaikan',saran:'Langkah minggu ini',cara_memantau:'Cara memantau'};
 return `<div class="hermes-feedback"><h2>Analisis NadiUMKM</h2><dl>${Object.entries(fields).filter(([key])=>result[key]).map(([key,label])=>
  `<dt><strong>${label}</strong></dt><dd>${esc(result[key])}</dd>`).join('')}</dl></div>`;
}
