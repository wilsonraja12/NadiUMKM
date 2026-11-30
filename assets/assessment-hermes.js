"use strict";

function hermesQuestionMarkup(factor) {
 const card = state.hermesQuestions[factor.key];
 if (!card) return '<p class="hermes-question-status" role="status">NadiUMKM sedang menyiapkan pertanyaan dan pilihan jawaban…</p>';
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
 if (!target || !factor || state.hermesQuestions[factor.key] || target.dataset.loading) return;
 const form = state.hermesForm;
 target.dataset.loading = 'true';
 target.setAttribute('aria-busy','true');
 target.innerHTML = hermesQuestionMarkup(factor);
 try {
  const {result}=await api('assessment_ai',{form_id:form,factor:factor.key});
  if (!target.isConnected || state.hermesForm!==form) return;
  state.hermesQuestions[factor.key]=result;
  saveDraft();
  target.innerHTML=hermesQuestionMarkup(factor);
 } catch (error) {
  if (target.isConnected) target.innerHTML=`<p class="notice error" role="alert">${esc(error.message)}</p><button type="button" class="btn secondary" data-hermes-retry>Coba muat pertanyaan lagi</button>`;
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

