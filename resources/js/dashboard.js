document.addEventListener('DOMContentLoaded', function(){
    // sidebar toggle
    const sidebar = document.getElementById('sidebar');
    const toggle = document.getElementById('sidebar-toggle');
    if(toggle && sidebar){
        toggle.addEventListener('click', () => {
            sidebar.classList.toggle('collapsed');
        });
    }

    // Drawer/menu toggles (funciona en index y en actividad)
    (function(){
        const drawer = document.getElementById('practice-drawer');
        const drawerToggle = document.getElementById('practice-menu-toggle');
        const drawerClose = document.getElementById('practice-menu-close');
        const backdrop = document.getElementById('drawer-backdrop');
        const soundToggle = document.getElementById('celebration-sound-toggle');
        // Preferencias rápidas en Dashboard (sin botón guardar)
        const tablesWrap = document.querySelector('.fancy-tables');
        const timeSelect = document.getElementById('time-select');
        const timePill = document.getElementById('time-pill');
        const timedToggle = document.getElementById('timed-toggle');
        const formAction = (url, data) => fetch(url, { method:'POST', headers:{ 'Content-Type':'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' }, body: JSON.stringify(data) });
        const timeHidden = document.getElementById('time-per-question');
        // Endpoint opcional para auto-guardado; si no existe sólo se hace submit manual
        const saveUrl = (document.querySelector('meta[name="pref-save"]')?.content) || (window.routes && window.routes.prefSave) || null;
        const reinforceBtn = document.getElementById('reinforce-level1-btn');
        const modalReinforce = document.getElementById('modal-reinforce');
        const reinforceCancel = document.getElementById('reinforce-cancel');
        const reinforceAccept = document.getElementById('reinforce-accept');
        function openDrawer(){ if(!drawer) return; drawer.classList.add('open'); drawer.setAttribute('aria-hidden','false'); if(backdrop){ backdrop.hidden = false; } }
        function closeDrawer(){ if(!drawer) return; drawer.classList.remove('open'); drawer.setAttribute('aria-hidden','true'); if(backdrop){ backdrop.hidden = true; } }
    if(drawerToggle) drawerToggle.addEventListener('click', openDrawer);
        if(drawerClose) drawerClose.addEventListener('click', closeDrawer);
        if(backdrop) backdrop.addEventListener('click', closeDrawer);
        document.addEventListener('keydown', (e)=>{ if(e.key==='Escape') closeDrawer(); });

        // Preferencia de sonido en localStorage
        try{
            const key = 'tablyta_sound_on';
            if(soundToggle){
                const saved = localStorage.getItem(key);
                soundToggle.checked = saved === '1';
                soundToggle.addEventListener('change', ()=>{
                    localStorage.setItem(key, soundToggle.checked ? '1' : '0');
                });
            }
            // Interacciones de preferencias: sólo si estamos en dashboard
            if(tablesWrap){
                tablesWrap.addEventListener('change', async (e)=>{
                    const cb = e.target;
                    if(cb && cb.matches('input[type="checkbox"][name="tables[]"]')){
                        cb.closest('.table-choice')?.classList.toggle('active', cb.checked);
                        // Auto guardado opcional
                        if(saveUrl){
                            const chosen = Array.from(tablesWrap.querySelectorAll('input[name="tables[]"]:checked')).map(i=>parseInt(i.value,10));
                            await formAction(saveUrl, { tables: chosen });
                        }
                    }
                });
            }
            if(timedToggle){
                timedToggle.addEventListener('change', async ()=>{
                    if(timeSelect){ timeSelect.style.display = timedToggle.checked ? 'flex' : 'none'; }
                    if(saveUrl){ await formAction(saveUrl, { timed: timedToggle.checked ? 1 : 0 }); }
                });
            }
            if(timeSelect){
                timeSelect.addEventListener('click', async (e)=>{
                    const btn = e.target.closest('.time-btn');
                    if(!btn) return;
                    const secs = parseInt(btn.dataset.seconds,10);
                    timePill && (timePill.textContent = secs + 's');
                    if(timeHidden){ timeHidden.value = secs; }
                    Array.from(timeSelect.children).forEach(b=> b.classList?.remove('current'));
                    btn.classList.add('current');
                    if(saveUrl){ await formAction(saveUrl, { time_per_question: secs }); }
                });
            }
            // Refuerzo Nivel 1: abrir/cerrar modal y aceptar
            if(reinforceBtn && modalReinforce){
                reinforceBtn.addEventListener('click', ()=>{ modalReinforce.hidden = false; });
            }
            if(reinforceCancel && modalReinforce){
                reinforceCancel.addEventListener('click', ()=>{ modalReinforce.hidden = true; });
            }
            if(reinforceAccept){
                reinforceAccept.addEventListener('click', async ()=>{
                    try{
                        await fetch('/dashboard/reset-level', { method:'POST', headers:{ 'Content-Type':'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' }, body: JSON.stringify({ level: 1 }) });
                    }catch(e){}
                    window.location.href = '/dashboard?level=1';
                });
            }
        }catch(err){ /* ignore */ }
    })();

    // Multiplication activity
    const activity = document.getElementById('activity');
    if(activity){
        let tables = JSON.parse(activity.dataset.tables || '[]');
        const ops = JSON.parse(activity.dataset.ops || '[]'); // lista de {t,n}
    const opCounts = JSON.parse(activity.dataset.opCounts || '{}'); // {t:{n:count}} (acumulado histórico)
    // En modo mejorar llevamos un conteo por sesión que arranca en cero
    const opCountsSession = {};
        const level = parseInt(activity.dataset.level||'1',10);
        const threshold = parseInt(activity.dataset.threshold||String(level),10);
        const unlockedMax = parseInt(activity.dataset.unlockedMax||'1',10);
    const improveMode = (activity.dataset.improve === '1');
    const isCompleteServer = improveMode ? false : (activity.dataset.complete === '1');
    const isMasterCompleteServer = improveMode ? false : (activity.dataset.masterComplete === '1');
        const questionEl = document.getElementById('question');
        const choicesEl = document.getElementById('choices');
        const statusEl = document.getElementById('status');
        const progressEl = document.getElementById('progress');
        const skipBtn = document.getElementById('skip');
        const resetBtn = document.getElementById('reset');
        const finishBtn = document.getElementById('finish');
        const summaryEl = document.getElementById('summary');
    const submitUrl = activity.dataset.submitUrl;
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
        const target = Math.max(1, Math.min(50, parseInt(activity.dataset.target || '10', 10)));
        const timed = activity.dataset.timed === '1';
        const timerEl = document.getElementById('timer');
        const perQuestionMs = parseInt(activity.dataset.perMs || '10000', 10);
        const modePairs = (level === 2);
        const modeStdWrap = document.getElementById('mode-standard');
        const modePairsWrap = document.getElementById('mode-pairs');
        const pairsGrid = document.getElementById('pairs-grid');
        const pairsStatus = document.getElementById('pairs-status');
        const crowns = Array.from(document.querySelectorAll('.crown'));
        const crownByTable = new Map();
    crowns.forEach(el => {
        const t = parseInt(el.getAttribute('data-table')||'0',10);
        if(t) crownByTable.set(t, el);
    });
        // Helpers de conteo (histórico vs sesión)
        function getCount(t,n){
            if(improveMode){ return (opCountsSession?.[t]?.[n]) || 0; }
            return (opCounts?.[t]?.[n]) || 0;
        }
        function setCount(t,n,val){
            if(improveMode){ if(!opCountsSession[t]) opCountsSession[t] = {}; opCountsSession[t][n] = val; }
            else { if(!opCounts[t]) opCounts[t] = {}; opCounts[t][n] = val; }
        }

        let tickHandle = null;
        let remainingMs = perQuestionMs;
        let retryQueue = [];
    let state = { correct:0, wrong:0, index:0, current: null, attempts: [], startedAt: new Date(), questionStartedAt: null, answered:false, recent:[], firstSel:null, pairsBatch:[], pairsLock:false };
        const masteredByTable = {};
        function computeInitialMastered(){
        for(let t=1;t<=11;t++){
            let mastered = 0;
            for(let n=1;n<=11;n++){
                const cc = getCount(t,n);
                if(cc >= threshold) mastered++;
            }
            masteredByTable[t] = mastered;
            updateCrown(t);
        }
        }
        function updateCrown(t){
        const el = crownByTable.get(t);
        if(!el) return;
        // Porcentaje dinámico: suma parcial del avance hacia el umbral por cada operación (n=1..11)
        let partialSum = 0;
        for(let n=1;n<=11;n++){
            const cc = getCount(t,n);
            const frac = Math.min(cc, threshold) / threshold; // 0..1 por operación
            partialSum += frac;
        }
        const percent = Math.round((partialSum / 11) * 100);
        el.style.setProperty('--p', percent + '%');
        if((masteredByTable[t]||0) >= 11){
            el.classList.add('has-badge');
        } else {
            el.classList.remove('has-badge');
        }
        }
        function bumpOpCount(t,n,isCorrect){
        if(!isCorrect) return;
        const prev = getCount(t,n);
        const next = prev + 1;
        setCount(t,n,next);
        if(prev < threshold && next >= threshold){
            masteredByTable[t] = (masteredByTable[t]||0) + 1;
        }
        // En modo mejorar no removemos operaciones del pool por alcanzar el umbral, se gestiona más abajo
        updateCrown(t);
        }

        // ---- Mensaje motivador aleatorio (5 opciones) según progreso ----
        function formatListES(arr, limit = 6){
            if(!arr || arr.length === 0) return '';
            const a = arr.slice(0, limit);
            if(arr.length > limit){
                return `${a.join(', ')} y ${arr.length - a.length} más`;
            }
            if(a.length === 1) return String(a[0]);
            const last = a[a.length-1];
            const head = a.slice(0, -1).join(', ');
            return `${head} y ${last}`;
        }
        function calcProgressStats(){
            const completed = [];
            const missing = [];
            let masteredOpsTotal = 0;
            for(let t=1;t<=11;t++){
                const m = masteredByTable[t]||0;
                masteredOpsTotal += Math.min(m, 11);
                if(m >= 11) completed.push(t);
                else missing.push(t);
            }
            const percent = Math.round((masteredOpsTotal / (11*11)) * 100);
            return { completed, missing, percent };
        }
        function buildMotivationMessage(){
            const { completed, missing, percent } = calcProgressStats();
            const listCompleted = formatListES(completed);
            const listMissing = formatListES(missing);
            const msgs = [];
            // 1) Energía y meta
            msgs.push(`¡Vas volando! 🚀 Llevas ${percent}% del nivel. ¡A por el 100%!`);
            // 2) Destacar coronas ganadas
            if(completed.length > 0){
                msgs.push(`¡Crack de las tablas! ⭐ Ya coronaste: ${listCompleted}.`);
            } else {
                msgs.push(`Buen arranque 💪 Ya sumaste un ${percent}% del nivel.`);
            }
            // 3) Mostrar lo que falta de forma amistosa
            if(missing.length > 0){
                msgs.push(`Te faltan: ${listMissing}. ¡Un último empujón y desbloqueas el nivel! 🔓`);
            } else {
                msgs.push(`¡Nivel casi listo! ✨`);
            }
            // 4) Progreso por conteo de tablas
            msgs.push(`Vas genial: ${completed.length} de 11 tablas dominadas. ¡Tú puedes! 🙌`);
            // 5) Llamado a la acción divertido
            if(missing.length > 0){
                msgs.push(`Paso a paso 🧠 Completa ${listMissing} y dejas el nivel perfecto.`);
            } else {
                msgs.push(`¡Objetivo cumplido! 🏆`);
            }
            return msgs[Math.floor(Math.random()*msgs.length)];
        }

    function randChoice(arr){ return arr[Math.floor(Math.random()*arr.length)]; }

        let dynamicTarget = target; // podrá crecer con Seguir (+10)
        function setupProgress(count = dynamicTarget){
            if(!progressEl) return;
            progressEl.style.gridTemplateColumns = `repeat(${count}, 1fr)`;
            progressEl.innerHTML = '';
            for(let i=0;i<count;i++){
                const cell = document.createElement('div');
                cell.className = 'cell placeholder';
                cell.textContent = '·';
                progressEl.appendChild(cell);
            }
        }

        function newQuestion(){
            if(modePairs){
                // En modo parejas no hay "pregunta única"; gestionamos por batch
                if(state.index >= dynamicTarget || ops.length === 0){
                    if(finishBtn){ finishBtn.click(); }
                    return;
                }
                if(state.pairsBatch.length === 0){
                    buildPairsBatch();
                    renderPairs();
                }
                return;
            }
            // Asegura que el modo estándar esté visible
            if(modeStdWrap){ modeStdWrap.hidden = false; }
            if(modePairsWrap){ modePairsWrap.hidden = true; }
            if(state.index >= dynamicTarget){
                if(document.getElementById('continue-modal') && ops.length>0){ document.getElementById('continue-modal').hidden = false; }
                return;
            }
            if(!state.current){
                // Seleccionar operación pendiente: ops contiene solo las no dominadas
                let pool = ops.filter(o => !state.recent.some(r => r.t===o.t && r.n===o.n));
                if(pool.length === 0) pool = ops; // si se agotó no-repeat window
                if(pool.length === 0){ // no hay pendientes
                    if(finishBtn){ finishBtn.click(); return; }
                }
                const chosen = randChoice(pool);
                const t = chosen.t; const n = chosen.n;
                const answer = t * n;
                state.current = { t, n, answer };
            }
            state.questionStartedAt = new Date();
            state.answered = false;

            const { t, n } = state.current;
            questionEl.textContent = `${t} × ${n} = ?`;
            if(statusEl) statusEl.textContent = '';

            // build choices (1 correct + 3 distractors)
            const baseAnswer = state.current.answer;
            const choices = new Set([baseAnswer]);
            while(choices.size < 4){
                let delta = Math.floor(Math.random()*10)-5;
                let candidate = baseAnswer + (delta || 1);
                if(candidate <= 0) candidate = Math.abs(candidate)+1;
                choices.add(candidate);
            }

            const arr = Array.from(choices).sort(()=>Math.random()-0.5);
            choicesEl.innerHTML = '';
            arr.forEach(val => {
                const btn = document.createElement('div');
                btn.className = 'choice';
                btn.textContent = val;
                btn.dataset.value = val;
                btn.addEventListener('click', () => selectChoice(btn));
                choicesEl.appendChild(btn);
            });
            // Fallback defensivo: si por alguna razón no se crearon opciones, crea 4 básicas
            if(choicesEl.children.length === 0){
                const base = state.current.answer;
                const alt = [base, base+1, Math.max(1, base-1), base+2];
                alt.sort(()=>Math.random()-0.5).forEach(val => {
                    const btn = document.createElement('div');
                    btn.className = 'choice';
                    btn.textContent = val;
                    btn.dataset.value = val;
                    btn.addEventListener('click', () => selectChoice(btn));
                    choicesEl.appendChild(btn);
                });
            }
            if(statusEl){ statusEl.textContent = `Opciones: ${choicesEl.children.length}`; }

            statusEl.textContent = '';

            // Timer
            if(timed && timerEl){
                timerEl.hidden = false;
                remainingMs = perQuestionMs;
                timerEl.textContent = (remainingMs/1000).toFixed(1)+'s';
                if(tickHandle) clearInterval(tickHandle);
                tickHandle = setInterval(()=>{
                    remainingMs -= 100;
                    if(remainingMs <= 0){
                        clearInterval(tickHandle); tickHandle = null;
                        // tiempo agotado -> skip automático
                        if(!state.answered){
                            const elapsed = new Date() - state.questionStartedAt;
                            setProgressCell('skip');
                            state.attempts.push({ t: state.current.t, n: state.current.n, answer: state.current.answer, chosen: null, correct: false, elapsed_ms: elapsed });
                            state.index++;
                            newQuestion();
                        }
                    } else {
                        timerEl.textContent = (remainingMs/1000).toFixed(1)+'s';
                    }
                }, 100);
            } else if(timerEl) {
                timerEl.hidden = true;
            }
        }

        function setProgressCell(type){
            if(!progressEl) return;
            const idx = state.index;
            const cell = progressEl.children[idx];
            if(!cell) return;
            cell.className = `cell ${type}`;
            cell.textContent = type === 'win' ? '✓' : (type === 'lose' ? '✗' : '•');
        }

        function selectChoice(btn){
            const val = parseInt(btn.dataset.value,10);
            const correct = state.current.answer;
            // disable further clicks
            Array.from(choicesEl.children).forEach(ch=> ch.style.pointerEvents='none');

            const elapsed = new Date() - state.questionStartedAt;
            if(state.answered) return; // avoid double
            if(val === correct){
                btn.classList.add('correct');
                state.correct++;
                statusEl.textContent = `Correcto — ${state.correct} acertadas / ${state.wrong} fallos`;
                setProgressCell('win');
                state.attempts.push({ t: state.current.t, n: state.current.n, answer: state.current.answer, chosen: val, correct: true, elapsed_ms: elapsed });
                bumpOpCount(state.current.t, state.current.n, true);
                // Limpiar current
                state.index++;
                state.recent.push({t: state.current.t, n: state.current.n});
                if(state.recent.length>2) state.recent.shift();
                // Eliminar de ops si alcanzó threshold hipotético (no conocemos el count acumulado exacto aquí, pero si es correcto sumará en server).
                // Para evitar que salga demasiado, aplicamos heurística: quitarla temporalmente durante esta sesión.
                const idx = ops.findIndex(o=>o.t===state.current.t && o.n===state.current.n);
                if(idx>-1) ops.splice(idx,1);
                state.current = null;
                setTimeout(newQuestion, 150);
            } else {
                btn.classList.add('wrong');
                // mark the correct one
                Array.from(choicesEl.children).forEach(ch => {
                    if(parseInt(ch.dataset.value,10) === correct){
                        ch.classList.add('correct');
                    }
                });
                state.wrong++;
                statusEl.textContent = `Incorrecto — ${state.correct} acertadas / ${state.wrong} fallos`;
                setProgressCell('lose');
                state.attempts.push({ t: state.current.t, n: state.current.n, answer: state.current.answer, chosen: val, correct: false, elapsed_ms: elapsed });
                // Encolar para reintento al finalizar
                retryQueue.push({ t: state.current.t, n: state.current.n, answer: state.current.answer });
                state.index++;
                state.recent.push({t: state.current.t, n: state.current.n});
                if(state.recent.length>2) state.recent.shift();
                state.current = null;
                setTimeout(newQuestion, 150);
            }
            state.answered = true;
            if(tickHandle){ clearInterval(tickHandle); tickHandle = null; }
        }

        skipBtn.addEventListener('click', () => {
            // En modo parejas, ignoramos el botón Siguiente para evitar estados inconsistentes
            if(modePairs){ return; }
            const elapsed = state.questionStartedAt ? (new Date() - state.questionStartedAt) : 0;
            if(!state.answered){
                setProgressCell('skip');
                state.attempts.push({ t: state.current.t, n: state.current.n, answer: state.current.answer, chosen: null, correct: false, elapsed_ms: elapsed });
            }
            state.index++;
            // en skip, considerar como incorrecto a nivel de reintento
            retryQueue.push({ t: state.current.t, n: state.current.n, answer: state.current.answer });
            state.current = null;
            newQuestion();
        });
        resetBtn.addEventListener('click', () => { 
            state = { correct:0, wrong:0, index:0, current:null, attempts: [], startedAt: new Date(), questionStartedAt: null, answered:false, recent:[], firstSel:null, pairsBatch:[], pairsLock:false };
            retryQueue=[];
            if(summaryEl){ summaryEl.hidden = true; summaryEl.innerHTML=''; }
            if(tickHandle){ clearInterval(tickHandle); tickHandle = null; }
            setupProgress();
            if(modePairs){ buildPairsBatch(); renderPairs(); if(pairsStatus){ pairsStatus.textContent = `${state.correct} aciertos • ${state.wrong} errores • ${state.index}/${target}`; } }
            else { newQuestion(); if(statusEl) statusEl.textContent=''; }
        });

        if(finishBtn){
            finishBtn.addEventListener('click', async () => {
                const endedAt = new Date();
                const duration = endedAt - state.startedAt;
                const total = state.attempts.length;
                const correct = state.attempts.filter(a=>a.correct).length;
                const wrong = state.attempts.filter(a=>a.chosen !== null && a.correct === false).length;
                const skipped = state.attempts.filter(a=>a.chosen === null).length;
                const avg = total ? Math.round(duration/total) : 0;
                const grade = total ? Math.round((correct/total)*100) : 0;

                // Determinar si tras esta sesión se completaron todas las tablas (1..11)
                const clientMasterComplete = (function(){
                    for(let t=1;t<=11;t++){ if((masteredByTable[t]||0) < 11) return false; }
                    return true;
                })();
                // ¿Las tablas seleccionadas están completas? (todas las seleccionadas con 11/11)
                const selectedCompleteAfter = Array.isArray(tables) && tables.length>0
                    ? tables.every(t => (masteredByTable[t]||0) >= 11)
                    : false;

                // Si se completaron las tablas seleccionadas pero no el nivel completo, mostrar modal con 2 botones (Repetir nivel y Menú)
                if(selectedCompleteAfter && !clientMasterComplete){
                    const overlayTitleEl = document.getElementById('overlay-title');
                    const overlayTextEl = document.getElementById('overlay-text');
                    const goNextBtn = document.getElementById('go-next');
                    const addTablesBtn = document.getElementById('add-tables');
                    const repeatLevelBtn = document.getElementById('repeat-level');
                    if(summaryEl){ summaryEl.hidden = true; summaryEl.innerHTML = ''; }
                    if(overlayTitleEl) overlayTitleEl.textContent = '¡Bien hecho!';
                    if(overlayTextEl) overlayTextEl.textContent = buildMotivationMessage();
                    if(goNextBtn) goNextBtn.hidden = true;           // ocultar Siguiente nivel
                    if(addTablesBtn) addTablesBtn.hidden = true;      // ocultar Agregar más tablas
                    if(repeatLevelBtn) repeatLevelBtn.hidden = false; // mostrar Repetir nivel
                    if(overlay) overlay.hidden = false;
                } else {
                    // Mostrar resumen con acciones según estado en un modal
                    const baseUrl = new URL(window.location.href);
                    const nextLevel = Math.min(5, level+1);
                    const nextUrl = new URL(baseUrl);
                    nextUrl.searchParams.set('level', String(nextLevel));
                    const repeatUrl = new URL(baseUrl);

                    let actions = '';
                    if(clientMasterComplete){
                        actions += `<a class=\"btn primary\" href=\"${nextUrl.toString()}\">Siguiente nivel ${level<5?`(Nivel ${nextLevel})`:''}</a>`;
                        actions += `<a class=\"btn\" href=\"${repeatUrl.toString()}\">Repetir nivel</a>`;
                    } else {
                        actions += `<a class=\"btn\" href=\"/dashboard\">Agregar más tablas</a>`;
                        actions += `<a class=\"btn\" href=\"${repeatUrl.toString()}\">Repetir nivel</a>`;
                    }
                    actions += `<a class=\"btn\" href=\"/dashboard\">Menú</a>`;

                    const overlaySummary = document.getElementById('overlay-summary');
                    const overlaySummaryContent = document.getElementById('overlay-summary-content');
                    const perfClass = grade >= 80 ? 'performance-good' : (grade >= 50 ? 'performance-medium' : 'performance-low');
                    const improvedBadge = (result && result.improved) ? '<div class="record-badge">¡Nuevo récord! 🏆</div>' : '';
                    const html = `
                        <div class=\"summary ${perfClass}\">
                            <h3>Resumen de la prueba</h3>
                            ${improvedBadge}\
                            <div class=\"grade-ring\" style=\"--percent:${grade};\">
                                <div class=\"ring\"><div class=\"value\">${grade}%</div></div>
                            </div>
                            <div class=\"grid\">\n                                <div class=\"card\"><strong>${total}</strong><span>Preguntas</span></div>\n                                <div class=\"card\"><strong>${correct}</strong><span>Correctas</span></div>\n                                <div class=\"card\"><strong>${wrong}</strong><span>Incorrectas</span></div>\n                                <div class=\"card\"><strong>${skipped}</strong><span>Saltadas</span></div>\n                                <div class=\"card\"><strong>${(duration/1000).toFixed(1)}s</strong><span>Tiempo total</span></div>\n                                <div class=\"card\"><strong>${avg} ms</strong><span>Promedio</span></div>\n                            </div>
                            <div style=\"margin-top:1rem;display:flex;gap:.5rem;flex-wrap:wrap;justify-content:center\">${actions}</div>
                        </div>`;
                    if(overlaySummary && overlaySummaryContent){
                        overlaySummaryContent.innerHTML = html + `<div class=\"confetti\" id=\"confetti-layer\"></div>`;
                        overlaySummary.hidden = false;
                        overlaySummary.classList.add('fade-in');
                        // Celebración si >= 80% o si se dominó todo el nivel
                        if(grade >= 80 || clientMasterComplete){
                            fireConfetti(document.getElementById('confetti-layer'));
                            try{ if(isCelebrationSoundOn()){ playCelebrationSound(); } }catch(err){}
                        }
                    } else if(summaryEl){
                        summaryEl.hidden = false; summaryEl.innerHTML = html;
                    }
                }

                // Persist to server
                let result = null;
                if(submitUrl){
                    try{
                        const r = await fetch(submitUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrf || ''
                            },
                            body: JSON.stringify({
                                tables: tables,
                                timed: timed,
                                per_question_ms: perQuestionMs,
                                attempts: state.attempts,
                                level: level,
                                started_at: state.startedAt.toISOString(),
                                ended_at: endedAt.toISOString(),
                                duration_ms: duration,
                                improve: improveMode ? 1 : 0
                            })
                        });
                        if(r && r.ok){ result = await r.json(); }
                    }catch(err){
                        console.error('No se pudo guardar la sesión', err);
                    }
                }
            });
        }

    // --- Pairs mode helpers ---
        function buildPairsBatch(){
        // elegir hasta 6 pares (12 tiles) desde ops
        let k = Math.min(6, ops.length);
        if(k % 2 === 1) k -= 1;
        if(k < 2) k = Math.min(ops.length, 2);
        const clone = ops.slice().sort(()=>Math.random()-0.5);
        const selected = clone.slice(0, k);
        const tiles = [];
        selected.forEach(o => {
            tiles.push({ key:`${o.t}x${o.n}-q`, t:o.t, n:o.n, answer:o.t*o.n, type:'q', matched:false });
            tiles.push({ key:`${o.t}x${o.n}-a`, t:o.t, n:o.n, answer:o.t*o.n, type:'a', matched:false });
        });
        state.pairsBatch = tiles.sort(()=>Math.random()-0.5);
        state.firstSel = null;
        if(timerEl){ timerEl.hidden = !timed; }
        if(timed){
            remainingMs = perQuestionMs;
            timerEl.textContent = (remainingMs/1000).toFixed(1)+'s';
            if(tickHandle) clearInterval(tickHandle);
            tickHandle = setInterval(()=>{
                remainingMs -= 100;
                if(remainingMs <= 0){
                    clearInterval(tickHandle); tickHandle = null;
                    // penalizamos el batch como skips (no incrementamos index)
                    if(pairsStatus) pairsStatus.textContent = 'Tiempo agotado';
                } else {
                    timerEl.textContent = (remainingMs/1000).toFixed(1)+'s';
                }
            },100);
        }
    }

        function renderPairs(){
        if(!pairsGrid) return;
        modeStdWrap && (modeStdWrap.hidden = true);
        modePairsWrap && (modePairsWrap.hidden = false);
        pairsGrid.innerHTML = '';
        // Estado en tiempo real
        if(pairsStatus){
            pairsStatus.textContent = `${state.correct} aciertos • ${state.wrong} errores • ${state.index}/${target}`;
        }
        state.pairsBatch.forEach(tile => {
            if(tile.matched) return;
            const el = document.createElement('div');
            el.className = `tile ${tile.type}`;
            el.dataset.key = tile.key;
            el.textContent = tile.type==='q' ? `${tile.t} × ${tile.n}` : String(tile.answer);
            el.addEventListener('click', ()=> onTileClick(tile, el));
            pairsGrid.appendChild(el);
        });
        if(state.pairsBatch.filter(t=>!t.matched).length === 0){
            // batch resuelto
            if(state.index >= dynamicTarget || ops.length === 0){ if(finishBtn) finishBtn.click(); }
            else { buildPairsBatch(); renderPairs(); }
        }
    }

        function onTileClick(tile, el){
        if(tile.matched || state.pairsLock) return;
        if(!state.firstSel){
            state.firstSel = { tile, el };
            el.classList.add('selected');
            return;
        }
        if(state.firstSel.el === el) return; // mismo tile
        const a = state.firstSel.tile; const b = tile; const firstEl = state.firstSel.el;
        // Nueva lógica: coincide si son de tipo distinto (q vs a) y el valor numérico (answer) es igual.
        // Esto permite que 5x4=20 y 10x2=20 compartan cualquier ficha de respuesta "20".
        const isMatch = (a.type !== b.type) && (a.answer === b.answer);
        const elapsed = 0; // no por pregunta individual
        if(isMatch){
            // Determinar ficha de operación
            const qTile = a.type === 'q' ? a : (b.type === 'q' ? b : null);
            // Marcar visualmente antes de incrementar índice para no desplazar la celda
            setProgressCell('win');
            a.matched = b.matched = true;
            firstEl.classList.add('match');
            el.classList.add('match');
            if(qTile){
                state.correct++;
                // Registrar intento y actualizar conteo
                state.attempts.push({ t:qTile.t, n:qTile.n, answer:qTile.answer, chosen:qTile.answer, correct:true, elapsed_ms:elapsed });
                bumpOpCount(qTile.t, qTile.n, true);
                // Sólo eliminar del pool si ya está dominada (count >= threshold)
                const currentCount = getCount(qTile.t, qTile.n);
                if(currentCount >= threshold){
                    const remIdx = ops.findIndex(o=>o.t===qTile.t && o.n===qTile.n);
                    if(remIdx>-1) ops.splice(remIdx,1);
                }
            } else {
                // Fallback improbable sin ficha de pregunta
                state.correct++;
                state.attempts.push({ t:a.t, n:a.n, answer:a.answer, chosen:a.answer, correct:true, elapsed_ms:elapsed });
            }
            state.index++;
        if(pairsStatus){ pairsStatus.textContent = `${state.correct} aciertos • ${state.wrong} errores • ${state.index}/${dynamicTarget}`; }
            setTimeout(()=>{ firstEl.remove(); el.remove(); renderPairs(); }, 180);
            if(state.index >= dynamicTarget){
                if(document.getElementById('continue-modal') && ops.length>0){ document.getElementById('continue-modal').hidden = false; }
                return;
            }
        } else {
            // marcar como error momentáneo
            state.wrong++;
            firstEl.classList.add('wrong','wrong-anim');
            el.classList.add('wrong','wrong-anim');
            // Cuenta como intento fallido y el jugador puede seguir con el mismo batch
            setProgressCell('lose');
            state.index++;
            if(pairsStatus){ pairsStatus.textContent = `${state.correct} aciertos • ${state.wrong} errores • ${state.index}/${dynamicTarget}`; }
            state.pairsLock = true;
            if(state.index >= dynamicTarget){ if(finishBtn) finishBtn.click(); }
            setTimeout(()=>{ 
                firstEl.classList.remove('wrong','wrong-anim','selected');
                el.classList.remove('wrong','wrong-anim');
                // hint visual neutro breve para ambas fichas
                firstEl.classList.add('reset-hint');
                el.classList.add('reset-hint');
                setTimeout(()=>{ firstEl.classList.remove('reset-hint'); el.classList.remove('reset-hint'); state.pairsLock = false; }, 400);
                if(pairsStatus){ pairsStatus.textContent = `${state.correct} aciertos • ${state.wrong} errores • ${state.index}/${dynamicTarget}`; }
            }, 450);
            // chosen: si el segundo es respuesta, usar ese número; si no, null
            const chosenVal = (b.type==='a') ? b.answer : null;
            state.attempts.push({ t:a.t, n:a.n, answer:a.answer, chosen: chosenVal, correct:false, elapsed_ms:elapsed });
            // (finalización ya comprobada arriba)
        }
        state.firstSel = null;
    }

    // Normaliza tablas seleccionadas (fallback a [2])
        if(!Array.isArray(tables) || tables.length === 0){ tables = [2]; }

    // start
        setupProgress();
        computeInitialMastered();
        if(ops.length === 0 && !isCompleteServer){
        // Safety: si no hay operaciones y el servidor NO dijo que esté completo, genera un lote
        for(const t of tables){ for(let n=1;n<=11;n++){ ops.push({t,n}); } }
    }
        const overlay = document.getElementById('overlay-completed');
    if(ops.length === 0 && isCompleteServer){
        const overlayTitle = document.getElementById('overlay-title');
        const overlayText = document.getElementById('overlay-text');
        const goNext = document.getElementById('go-next');
        const addTables = document.getElementById('add-tables');
        const repeatLevel = document.getElementById('repeat-level');
            const confettiCompleteLayer = document.getElementById('confetti-complete-layer');
                if(overlay){
            overlay.hidden = false;
            if(isMasterCompleteServer){
                if(overlayTitle) overlayTitle.textContent = 'Nivel completado';
                if(overlayText) overlayText.textContent = '¡Has dominado todas las tablas de este nivel!';
                if(goNext) goNext.hidden = false;
                    if(addTables) addTables.hidden = true;
                    if(repeatLevel) repeatLevel.hidden = false;
                        if(confettiCompleteLayer){ 
                            fireConfetti(confettiCompleteLayer);
                            try{ if(isCelebrationSoundOn()){ playCelebrationSound(); } }catch(err){}
                        }
            } else {
                    if(overlayTitle) overlayTitle.textContent = '¡Bien hecho!';
                    if(overlayText) overlayText.textContent = buildMotivationMessage();
                    if(goNext) goNext.hidden = true;           // ocultar Siguiente nivel
                    if(addTables) addTables.hidden = true;      // ocultar Agregar más tablas
                    if(repeatLevel) repeatLevel.hidden = false; // mostrar Repetir nivel
            }
        }
        } else if(modePairs){
        if(overlay) overlay.hidden = true;
        buildPairsBatch();
        renderPairs();
        } else {
        if(overlay) overlay.hidden = true;
        newQuestion();
    }

    // Enlaces del overlay (fallback para asegurar navegación)
        const goNext = document.getElementById('go-next');
        const repeatLevel = document.getElementById('repeat-level');
        if(goNext){ goNext.addEventListener('click', (e)=>{ e.preventDefault(); const href = goNext.getAttribute('href'); if(href) window.location.href = href; }); }
        const addTables = document.getElementById('add-tables');
        if(addTables){ addTables.addEventListener('click', (e)=>{ e.preventDefault(); const href = addTables.getAttribute('href'); if(href) window.location.href = href; }); }
        if(repeatLevel){ repeatLevel.addEventListener('click', (e)=>{ e.preventDefault(); const href = repeatLevel.getAttribute('href'); if(href) window.location.href = href; }); }

        // Modal continuar listeners (se añaden aquí para disponibilidad de elementos)
        const continueModal = document.getElementById('continue-modal');
        const continueMoreBtn = document.getElementById('continue-more');
        const continueFinishBtn = document.getElementById('continue-finish');
        if(continueMoreBtn){
            continueMoreBtn.addEventListener('click', ()=>{
                dynamicTarget += 10;
                for(let i=0;i<10;i++){
                    const cell = document.createElement('div');
                    cell.className = 'cell placeholder';
                    cell.textContent = '·';
                    progressEl.appendChild(cell);
                }
                progressEl.style.gridTemplateColumns = `repeat(${dynamicTarget}, 1fr)`;
                if(continueModal) continueModal.hidden = true;
                if(modePairs){
                    if(state.pairsBatch.length === 0){ buildPairsBatch(); }
                    renderPairs();
                } else {
                    newQuestion();
                }
            });
        }
        if(continueFinishBtn){
            continueFinishBtn.addEventListener('click', ()=>{
                if(continueModal) continueModal.hidden = true;
                if(finishBtn) finishBtn.click();
            });
        }

        // Drawer handlers manejados globalmente
    }
});

// Simple confetti generator (sin dependencias)
function fireConfetti(container){
    if(!container) return;
    const colors = ['#f94144','#f3722c','#f9c74f','#90be6d','#43aa8b','#577590','#ffd166'];
    const count = 60;
    container.innerHTML = '';
    for(let i=0;i<count;i++){
        const piece = document.createElement('i');
        const left = Math.random()*100; // vw
        const delay = Math.random()*300; // ms
        const rot = Math.round(Math.random()*260+100) + 'deg';
        const color = colors[i % colors.length];
        piece.style.left = left + '%';
        piece.style.setProperty('--c', color);
        piece.style.setProperty('--r', rot);
        piece.style.animationDelay = (delay/1000)+'s, '+(delay/1000)+'s';
        container.appendChild(piece);
    }
    // limpiar después
    setTimeout(()=>{ if(container){ container.innerHTML=''; } }, 2200);
}

function isCelebrationSoundOn(){
    try{ return localStorage.getItem('tablyta_sound_on') === '1'; }catch(e){ return false; }
}

// Pequeño sonido de celebración usando Web Audio API
function playCelebrationSound(){
    try{
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const now = ctx.currentTime;
        const seq = [
            { f: 659, t: 0.00, d: .10, g: .2 },
            { f: 784, t: 0.10, d: .10, g: .22 },
            { f: 987, t: 0.20, d: .12, g: .24 },
        ];
        seq.forEach(note => {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.value = note.f;
            gain.gain.setValueAtTime(0, now + note.t);
            gain.gain.linearRampToValueAtTime(note.g, now + note.t + 0.01);
            gain.gain.exponentialRampToValueAtTime(0.0001, now + note.t + note.d);
            osc.connect(gain).connect(ctx.destination);
            osc.start(now + note.t);
            osc.stop(now + note.t + note.d + 0.02);
        });
        // Final quick chord
        const osc2 = ctx.createOscillator();
        const gain2 = ctx.createGain();
        osc2.type = 'triangle';
        osc2.frequency.value = 1318; // E6
        gain2.gain.setValueAtTime(0, now + 0.34);
        gain2.gain.linearRampToValueAtTime(.18, now + 0.35);
        gain2.gain.exponentialRampToValueAtTime(0.0001, now + 0.55);
        osc2.connect(gain2).connect(ctx.destination);
        osc2.start(now + 0.34);
        osc2.stop(now + 0.56);
    }catch(e){ /* ignore */ }
}
