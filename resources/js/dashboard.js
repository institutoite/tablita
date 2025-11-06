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
        function openDrawer(){ if(!drawer) return; drawer.classList.add('open'); drawer.setAttribute('aria-hidden','false'); if(backdrop){ backdrop.hidden = false; } }
        function closeDrawer(){ if(!drawer) return; drawer.classList.remove('open'); drawer.setAttribute('aria-hidden','true'); if(backdrop){ backdrop.hidden = true; } }
        if(drawerToggle) drawerToggle.addEventListener('click', openDrawer);
        if(drawerClose) drawerClose.addEventListener('click', closeDrawer);
        if(backdrop) backdrop.addEventListener('click', closeDrawer);
        document.addEventListener('keydown', (e)=>{ if(e.key==='Escape') closeDrawer(); });
    })();

    // Multiplication activity
    const activity = document.getElementById('activity');
    if(activity){
    const tables = JSON.parse(activity.dataset.tables || '[]');
    const ops = JSON.parse(activity.dataset.ops || '[]'); // lista de {t,n}
    const level = parseInt(activity.dataset.level||'1',10);
    const threshold = parseInt(activity.dataset.threshold||String(level),10);
    const unlockedMax = parseInt(activity.dataset.unlockedMax||'1',10);
        const questionEl = document.getElementById('question');
        const choicesEl = document.getElementById('choices');
        const statusEl = document.getElementById('status');
        const progressEl = document.getElementById('progress');
    const skipBtn = document.getElementById('skip');
    const resetBtn = document.getElementById('reset');
    const finishBtn = document.getElementById('finish');
    // drawer ya está inicializado arriba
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

    let tickHandle = null;
    let remainingMs = perQuestionMs;
    let retryQueue = [];
    let state = { correct:0, wrong:0, index:0, current: null, attempts: [], startedAt: new Date(), questionStartedAt: null, answered:false, recent:[], firstSel:null, pairsBatch:[] };

        function randChoice(arr){ return arr[Math.floor(Math.random()*arr.length)]; }

        function setupProgress(){
            if(!progressEl) return;
            progressEl.style.gridTemplateColumns = `repeat(${target}, 1fr)`;
            progressEl.innerHTML = '';
            for(let i=0;i<target;i++){
                const cell = document.createElement('div');
                cell.className = 'cell placeholder';
                cell.textContent = '·';
                progressEl.appendChild(cell);
            }
        }

        function newQuestion(){
            if(modePairs){
                // En modo parejas no hay "pregunta única"; gestionamos por batch
                if(state.index >= target || ops.length === 0){
                    if(finishBtn){ finishBtn.click(); }
                    return;
                }
                if(state.pairsBatch.length === 0){
                    buildPairsBatch();
                    renderPairs();
                }
                return;
            }
            if(state.index >= target){
                // Si hay pendientes por reintentar, los continuamos antes de terminar
                if(retryQueue.length > 0){
                    const item = retryQueue.shift();
                    state.current = { t: item.t, n: item.n, answer: item.answer };
                } else {
                    if(finishBtn){ finishBtn.click(); }
                    return;
                }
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

            // build choices (1 correct + 3 distractors)
            const choices = new Set([answer]);
            while(choices.size < 4){
                let delta = Math.floor(Math.random()*10)-5;
                let candidate = answer + (delta || 1);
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
    resetBtn.addEventListener('click', () => { state = { correct:0, wrong:0, index:0, current:null, attempts: [], startedAt: new Date(), questionStartedAt: null, answered:false, recent:[] }; retryQueue=[]; if(summaryEl){ summaryEl.hidden = true; summaryEl.innerHTML=''; } if(tickHandle){ clearInterval(tickHandle); tickHandle = null; } setupProgress(); newQuestion(); statusEl.textContent=''; });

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

                // Show summary
                                if(summaryEl){
                                        summaryEl.hidden = false;
                                        const baseUrl = new URL(window.location.href);
                                        const nextLevel = Math.min(5, level+1);
                                        const nextUrl = new URL(baseUrl);
                                        nextUrl.searchParams.set('level', String(nextLevel));
                                        const repeatUrl = new URL(baseUrl);

                                        summaryEl.innerHTML = `
                                                <h3>Resumen de la prueba</h3>
                                                <div class="grid">
                                                    <div class="card"><strong>${grade}%</strong><span>Calificación</span></div>
                                                    <div class="card"><strong>${total}</strong><span>Preguntas</span></div>
                                                    <div class="card"><strong>${correct}</strong><span>Correctas</span></div>
                                                    <div class="card"><strong>${wrong}</strong><span>Incorrectas</span></div>
                                                    <div class="card"><strong>${skipped}</strong><span>Saltadas</span></div>
                                                    <div class="card"><strong>${(duration/1000).toFixed(1)}s</strong><span>Tiempo total</span></div>
                                                    <div class="card"><strong>${avg} ms</strong><span>Promedio por pregunta</span></div>
                                                </div>
                                                <div style="margin-top:1rem;display:flex;gap:.5rem;flex-wrap:wrap">
                                                    <a class="btn primary" href="${nextUrl.toString()}">Siguiente nivel ${level<5?`(Nivel ${nextLevel})`:''}</a>
                                                    <a class="btn" href="${repeatUrl.toString()}">Repetir nivel</a>
                                                    <a class="btn" href="/dashboard">Menú</a>
                                                </div>
                                        `;
                                }

                // Persist to server
                if(submitUrl){
                    try{
                        await fetch(submitUrl, {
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
                                duration_ms: duration
                            })
                        });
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
            if(state.index >= target || ops.length === 0){ if(finishBtn) finishBtn.click(); }
            else { buildPairsBatch(); renderPairs(); }
        }
    }

    function onTileClick(tile, el){
        if(tile.matched) return;
        if(!state.firstSel){
            state.firstSel = { tile, el };
            el.classList.add('selected');
            return;
        }
        if(state.firstSel.el === el) return; // mismo tile
        const a = state.firstSel.tile; const b = tile;
        // coincidencia si misma operación (t,n) y tipos distintos
        const isMatch = (a.t===b.t && a.n===b.n && a.type!==b.type);
        const elapsed = 0; // no por pregunta individual
        if(isMatch){
            a.matched = b.matched = true;
            state.correct++;
            state.index++;
            // quitar op de pool
            const idx = ops.findIndex(o=>o.t===a.t && o.n===a.n);
            if(idx>-1) ops.splice(idx,1);
            // marcar UI
            state.firstSel.el.classList.add('match');
            el.classList.add('match');
            setTimeout(()=>{ state.firstSel.el.remove(); el.remove(); renderPairs(); }, 200);
            // registrar intento correcto
            state.attempts.push({ t:a.t, n:a.n, answer:a.answer, chosen:a.answer, correct:true, elapsed_ms:elapsed });
            // progreso visual por pregunta
            setProgressCell('win');
        } else {
            // marcar como error momentáneo
            state.wrong++;
            state.firstSel.el.classList.add('wrong');
            el.classList.add('wrong');
            setTimeout(()=>{ state.firstSel.el.classList.remove('wrong','selected'); el.classList.remove('wrong'); }, 350);
            // chosen: si el segundo es respuesta, usar ese número; si no, null
            const chosenVal = (b.type==='a') ? b.answer : null;
            state.attempts.push({ t:a.t, n:a.n, answer:a.answer, chosen: chosenVal, correct:false, elapsed_ms:elapsed });
        }
        state.firstSel = null;
    }

    // start
    setupProgress();
    if(ops.length === 0){
        // Si no hay operaciones y estamos en nivel 1, es primera vez -> generar lote inicial local
        if(level === 1){
            for(const t of tables){ for(let n=1;n<=11;n++){ ops.push({t,n}); } }
        }
    }
    if(ops.length === 0){
        const overlay = document.getElementById('overlay-completed');
        if(overlay) overlay.hidden = false;
    } else if(modePairs){
        buildPairsBatch();
        renderPairs();
    } else {
        newQuestion();
    }

        // Drawer handlers manejados globalmente
    }
});
