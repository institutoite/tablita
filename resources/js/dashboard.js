document.addEventListener('DOMContentLoaded', function(){
    // sidebar toggle
    const sidebar = document.getElementById('sidebar');
    const toggle = document.getElementById('sidebar-toggle');
    if(toggle && sidebar){
        toggle.addEventListener('click', () => {
            sidebar.classList.toggle('collapsed');
        });
    }

    // Multiplication activity
    const activity = document.getElementById('activity');
    if(activity){
        const tables = JSON.parse(activity.dataset.tables || '[]');
        const questionEl = document.getElementById('question');
        const choicesEl = document.getElementById('choices');
        const statusEl = document.getElementById('status');
        const progressEl = document.getElementById('progress');
    const skipBtn = document.getElementById('skip');
    const resetBtn = document.getElementById('reset');
    const finishBtn = document.getElementById('finish');
        const drawer = document.getElementById('practice-drawer');
        const drawerToggle = document.getElementById('practice-menu-toggle');
        const drawerClose = document.getElementById('practice-menu-close');
        const backdrop = document.getElementById('drawer-backdrop');
    const summaryEl = document.getElementById('summary');
    const submitUrl = activity.dataset.submitUrl;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const target = Math.max(1, Math.min(50, parseInt(activity.dataset.target || '10', 10)));
    const timed = activity.dataset.timed === '1';
    const timerEl = document.getElementById('timer');
    const perQuestionMs = parseInt(activity.dataset.perMs || '10000', 10);

    let tickHandle = null;
    let remainingMs = perQuestionMs;
    let state = { correct:0, wrong:0, index:0, current: null, attempts: [], startedAt: new Date(), questionStartedAt: null, answered:false };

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
            if(state.index >= target){
                if(finishBtn){ finishBtn.click(); }
                return;
            }
            const t = randChoice(tables);
            const n = Math.floor(Math.random()*10)+1; // 1..10
            const answer = t * n;
            state.current = { t, n, answer };
            state.questionStartedAt = new Date();
            state.answered = false;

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
            newQuestion();
        });
    resetBtn.addEventListener('click', () => { state = { correct:0, wrong:0, index:0, current:null, attempts: [], startedAt: new Date(), questionStartedAt: null, answered:false }; if(summaryEl){ summaryEl.hidden = true; summaryEl.innerHTML=''; } if(tickHandle){ clearInterval(tickHandle); tickHandle = null; } setupProgress(); newQuestion(); statusEl.textContent=''; });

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

    // start
    setupProgress();
    newQuestion();

        // Drawer handlers
        function openDrawer(){
            if(!drawer) return;
            drawer.classList.add('open');
            drawer.setAttribute('aria-hidden','false');
            if(backdrop){ backdrop.hidden = false; }
        }
        function closeDrawer(){
            if(!drawer) return;
            drawer.classList.remove('open');
            drawer.setAttribute('aria-hidden','true');
            if(backdrop){ backdrop.hidden = true; }
        }
        if(drawerToggle) drawerToggle.addEventListener('click', openDrawer);
        if(drawerClose) drawerClose.addEventListener('click', closeDrawer);
        if(backdrop) backdrop.addEventListener('click', closeDrawer);
        document.addEventListener('keydown', (e)=>{ if(e.key==='Escape') closeDrawer(); });
    }
});
