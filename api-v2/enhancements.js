(() => {
'use strict';
const en = document.documentElement.lang === 'en';
const t = (fr, eng) => en ? eng : fr;
const css = document.createElement('style');
css.textContent = '.ai8-help{margin:18px auto;padding:12px;max-width:900px;text-align:center;font-size:14px}.ai8-mic{display:inline-block;margin:4px 0 12px;padding:7px 12px;border:1px solid #ccd5e3;border-radius:8px;background:#fff;color:#244775;cursor:pointer}.ai8-dialog{border:1px solid #ccd5e3;border-radius:14px;padding:24px;max-width:90vw;color:#17253c}.ai8-dialog::backdrop{background:#17253c66}';
document.head.append(css);
const footer = document.createElement('footer'); footer.className='ai8-help';
for(const [label,url] of [[t('Guide utilisateur','User guide'),'https://github.com/MarouaBenjelloun/ArtificialInquiries_8/blob/main/api-v2/docs/UTILISATEUR.md'],
[t('Documentation technique','Technical documentation'),'https://github.com/MarouaBenjelloun/ArtificialInquiries_8/blob/main/api-v2/docs/TECHNIQUE.md'],
[t("Guide d'installation",'Installation guide'),'https://github.com/MarouaBenjelloun/ArtificialInquiries_8/blob/main/api-v2/docs/INSTALLATION.md'],['Omeka S API','https://omeka.org/s/docs/developer/api/']]) { const a=document.createElement('a'); a.href=url;a.textContent=label;a.target='_blank';a.rel='noopener noreferrer';footer.append(a,document.createTextNode('  ·  ')); }
footer.lastChild.remove();document.body.append(footer);
const dialog=document.createElement('dialog');dialog.className='ai8-dialog';dialog.setAttribute('aria-label',t('Traitement en cours','Processing'));dialog.textContent=t('Traitement en cours… Veuillez patienter.','Processing… Please wait.');dialog.addEventListener('cancel',e=>e.preventDefault());document.body.append(dialog);
const pendingForms = new WeakSet();
const resumedForms = new WeakSet();

window.addEventListener('submit', e => {
    const form = e.target;

    if (!(form instanceof HTMLFormElement)
        || e.defaultPrevented
        || form.method.toLowerCase() !== 'post') return;

    if (resumedForms.has(form)) {
        resumedForms.delete(form);
        return;
    }

    e.preventDefault();

    if (pendingForms.has(form)) return;
    pendingForms.add(form);

    const submitter = e.submitter;

    if (dialog.showModal && !dialog.open) {
        dialog.showModal();
    }

    requestAnimationFrame(() => {
        requestAnimationFrame(() => {
            pendingForms.delete(form);
            resumedForms.add(form);

            try {
                form.requestSubmit(submitter || undefined);
            } finally {
                resumedForms.delete(form);
            }
        });
    });
});
window.addEventListener('pageshow',()=>{if(dialog.open)dialog.close();});
const Recognition=window.SpeechRecognition||window.webkitSpeechRecognition;
let active=null;
for(const field of document.querySelectorAll('textarea, input[name="title"], input[name="name"], input[name="provider"], input[name="version"]')){
if(field.readOnly||field.disabled)continue;
const b=document.createElement('button');b.type='button';b.className='ai8-mic';b.textContent=t('🎙 Dicter','🎙 Dictate');
const status=document.createElement('small');status.setAttribute('role','status');status.style.cssText='display:block;color:#475569;font-size:12px;max-width:100%';const wrap=document.createElement('span');wrap.style.cssText='display:inline-flex;flex-direction:column;align-items:flex-start;max-width:100%';field.after(wrap);wrap.append(b,status);
if(!Recognition){b.addEventListener('click',()=>{field.focus();status.textContent=t('Sous Windows, appuyez sur Windows + H.','On Windows, press Windows + H.');});continue;}
b.addEventListener('click',()=>{if(active){active.stop();return;}const r=new Recognition();r.lang=en?'en-US':'fr-FR';r.interimResults=false;active=r;r.onstart=()=>{b.textContent=t('Arrêter','Stop');status.textContent=t(' Écoute…',' Listening…');};r.onresult=e=>{const words=e.results[0][0].transcript;const next=(field.value?field.value+' ':'')+words;field.value=field.maxLength>0?next.slice(0,field.maxLength):next;field.dispatchEvent(new Event('input',{bubbles:true}));status.textContent='';};r.onerror=e=>{status.textContent=t('Erreur de dictée : ','Dictation error: ')+e.error+t('. Essayez Google Chrome. Sous Windows, cliquez dans le champ puis utilisez Windows + H.','. On Windows, focus the field and press Windows + H.');};r.onend=()=>{active=null;b.textContent=t('🎙 Dicter','🎙 Dictate');};try{r.start();}catch{active=null;status.textContent=t(' Impossible de démarrer.',' Unable to start.');}});
}
const data=document.getElementById('ai8-resources');
if(data){const rows=JSON.parse(data.textContent);const model=!!document.getElementById('llm-names');const field=document.querySelector(model?'input[name="name"]':'input[name="title"]');if(field){const form=field.form;const picker=document.createElement('select');picker.setAttribute('aria-label',t('Ressource existante','Existing resource'));picker.style.cssText='width:100%;margin:8px 0;padding:8px';const hint=document.createElement('p');hint.textContent=t('Réutiliser une ressource existante (ou saisir une nouvelle ressource).','Reuse an existing resource (or enter a new one).');field.before(hint,picker);const submit=form.querySelector('button:not([type=button])');const original=submit.textContent;const fill=()=>{submit.textContent=original;const q=field.value.trim().toLowerCase();picker.replaceChildren(new Option(t('Choisir une ressource existante','Choose an existing resource'),''));for(const r of rows){const label=model?[r.name,r.provider,r.version].filter(Boolean).join(' — '):r.code+' — '+r.title;if(!q||label.toLowerCase().includes(q))picker.add(new Option(label+' (#'+r.id+')'+((model?(!r.provider||!r.version):(!r.code||!r.instruction))?' — '+t('Incomplet','Incomplete'):''),String(r.id)));}};fill();field.addEventListener('input',fill);form.addEventListener('submit',e=>{if(!picker.value)return;e.preventDefault();const c=document.querySelector('input[name="'+(model?'models':'tasks')+'[]"][value="'+picker.value+'"]');if(c&&!c.disabled){c.checked=true;c.dispatchEvent(new Event('change',{bubbles:true}));c.scrollIntoView({block:'center'});alert(t('Ressource sélectionnée. Enregistrez les quatre choix.','Resource selected. Save the four choices.'));}else alert(t('Ressource incomplète ou quatre choix déjà sélectionnés.','Incomplete resource or four choices already selected.'));});picker.addEventListener('change',()=>{const r=rows.find(x=>String(x.id)===picker.value);if(!r){submit.textContent=original;return;}submit.textContent=t('Réutiliser la ressource','Reuse resource');for(const k of (model?['name','provider','version','description']:['code','title','instruction']))if(form.elements.namedItem(k))form.elements.namedItem(k).value=r[k]||'';if(!model)for(const c of form.querySelectorAll('input[name="documents[]"]'))c.checked=r.documents.includes(Number(c.value));const existing=document.querySelector('input[name="'+(model?'models':'tasks')+'[]"][value="'+r.id+'"]');if(existing){existing.scrollIntoView({block:'center',behavior:'smooth'});existing.focus({preventScroll:true});} });}}
const search=document.getElementById('modelSearch'), hide=document.getElementById('hideIncomplete');if(search&&hide){const filter=()=>{for(const card of document.querySelectorAll('.model[data-resource-id]')){const check=card.querySelector('input[type=checkbox]');card.style.display=check?.checked?'':((hide.checked&&card.dataset.incomplete==='1')||!card.textContent.toLowerCase().includes(search.value.toLowerCase())?'none':'');}};search.addEventListener('input',filter);hide.addEventListener('change',filter);}
})();
