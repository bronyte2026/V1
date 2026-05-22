// =============================================
// SIUVIMO OPERATORIAUS TESTŲ SISTEMA
// Su multi-choice palaikymu ir SQLite statistika
// =============================================

let tests = [];
let currentTest = null;
let currentQuestion = 0;
let answers = [];
let timer;
let timeLeft;
let attemptId = null;

// NENAUDOJAME let currentUser, naudojame window.currentUser
window.currentUser = window.currentUser || null;
// ================= VARTOTOJO NUSTATYMAS =================
window.setCurrentUser = function(user) {
    currentUser = user;
    console.log("Prisijungta kaip:", currentUser);
    // Pridėti šią eilutę:
    setTimeout(function() { loadUserStats(); }, 500);
};

// ================= LOAD TESTS =================
function loadTestsFromAPI() {
    fetch('api/get-tests.php?v=' + Date.now())
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                tests = data.tests || [];
                renderTestList();
            } else {
                console.error("Klaida:", data.error);
                tests = [];
                renderTestList();
            }
        })
        .catch(err => {
            console.error(err);
            tests = [];
            renderTestList();
        });
}

// ================= VARTOOTOJO STATISTIKA =================
function loadUserStats() {
    if (!currentUser) return;
    
    fetch('api/get-user-stats.php?user_id=' + currentUser.id)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const attemptsEl = document.getElementById('userAttempts');
                const avgEl = document.getElementById('userAvgScore');
                const bestEl = document.getElementById('userBestScore');
                const rankEl = document.getElementById('userRank');
                const msgEl = document.getElementById('motivationMessage');
                
                if (attemptsEl) attemptsEl.innerText = data.total_attempts || 0;
                if (avgEl) avgEl.innerText = (data.avg_score || 0) + '%';
                if (bestEl) bestEl.innerText = (data.best_score || 0) + '%';
                
                // Vieta tarp visų
                let rankEmoji = '🏆';
                if (data.rank === 1) rankEmoji = '👑';
                else if (data.rank === 2) rankEmoji = '🥈';
                else if (data.rank === 3) rankEmoji = '🥉';
                else rankEmoji = '📊';
                
                if (rankEl) rankEl.innerHTML = `${rankEmoji} ${data.rank} vieta`;
                
                // Motyvacinė žinutė
                if (msgEl) {
                    const avg = data.avg_score || 0;
                    if (avg === 0) {
                        msgEl.innerHTML = '🎯 Pradėk spręsti testus ir kaupk taškus!';
                    } else if (avg < 50) {
                        msgEl.innerHTML = '💪 Nepasiduok! Kiekvienas bandymas priartina prie tikslo!';
                    } else if (avg < 70) {
                        msgEl.innerHTML = '📈 Gerai! Dar šiek tiek pastangų ir rezultatas pagerės!';
                    } else if (avg < 85) {
                        msgEl.innerHTML = '🌟 Puiku! Esi arti aukščiausio lygio!';
                    } else if (avg < 100) {
                        msgEl.innerHTML = '🏆 Esi tikras profesionalas! Taip ir toliau!';
                    } else {
                        msgEl.innerHTML = '🎉 Tobulai! Esi ekspertas! Dalinkis patirtimi su kitais!';
                    }
                }
                
                const panel = document.getElementById('userStatsPanel');
                if (panel) panel.style.display = 'block';
            }
        })
        .catch(err => console.error(err));
}

function renderTestList() {
    const list = document.getElementById('testList');
    if (!list) return;
    list.innerHTML = '';

    tests.forEach(test => {
        const div = document.createElement('div');
        div.className = 'test-card';
        div.innerHTML = `<h3>${test.title}</h3><p>Laikas: ${test.timeLimit} min.</p>`;
        div.onclick = () => loadTest(test);
        list.appendChild(div);
    });
}

// ================= LOAD TEST =================
function loadTest(test) {
    // Sumaišome klausimus ir atsakymus prieš pradedant testą
    currentTest = shuffleQuestionsAndAnswers(test);
    startTest();
}

function startTest() {
    currentQuestion = 0;
    answers = new Array(currentTest.questions.length).fill().map(() => []);
    timeLeft = currentTest.timeLimit * 60;

    document.getElementById('test-list-screen').style.display = 'none';
    document.getElementById('test-screen').style.display = 'flex';
    document.getElementById('result-screen').style.display = 'none';

    document.getElementById('testTitle').innerText = currentTest.title;

    createAttempt();
    startTimer();
    showQuestion();
}

function startTimer() {
    clearInterval(timer);
    timer = setInterval(() => {
        const min = Math.floor(timeLeft / 60);
        const sec = timeLeft % 60;
        const timerEl = document.getElementById('timer');
        if (timerEl) timerEl.innerText = `${min}:${sec.toString().padStart(2, '0')}`;
        if (timeLeft <= 0) finishTest();
        timeLeft--;
    }, 1000);
}

function createAttempt() {
    if (!currentUser) return;
    
    fetch('api/create-attempt.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            user_id: currentUser.id,
            test_title: currentTest.title,
            total_questions: currentTest.questions.length
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) attemptId = data.attempt_id;
    })
    .catch(err => console.error(err));
}

function showQuestion() {
    const q = currentTest.questions[currentQuestion];
    const container = document.getElementById('questionContainer');
    if (!container) return;

    const isMulti = q.correct && q.correct.length > 1;
    let html = `<div class="question-card"><h3>${currentQuestion + 1}. ${q.question}</h3>`;

    if (q.image) html += `<div class="question-image"><img src="${q.image}" alt="Klausimo iliustracija"></div>`;

    if (isMulti) html += `<div class="multi-info">✅ Pažymėkite <strong>${q.correct.length}</strong> tinkamus atsakymus.</div>`;

    q.options.forEach((option, i) => {
        const letter = String.fromCharCode(65 + i) + '. ';
        if (isMulti) {
            const checked = answers[currentQuestion].includes(i) ? 'checked' : '';
            html += `
                <label class="option-label ${answers[currentQuestion].includes(i) ? 'selected' : ''}">
                    <input type="checkbox" ${checked} onchange="toggleAnswer(${i})">
                    ${letter}${option}
                </label>`;
        } else {
            const selected = answers[currentQuestion][0] === i ? 'selected' : '';
            html += `
                <button class="option ${selected}" onclick="selectAnswer(${i})">
                    ${letter}${option}
                </button>`;
        }
    });

    html += '</div>';
    container.innerHTML = html;

    renderQuestionGrid();
    updateProgress();
    updateNavButtons();
}

function selectAnswer(i) { 
    answers[currentQuestion] = [i]; 
    saveCurrentQuestionStats();
    
    // Automatinis perėjimas į kitą klausimą (tik ne paskutiniame)
    if (currentQuestion < currentTest.questions.length - 1) {
        currentQuestion++;
        showQuestion();
    } else {
        // Jei paskutinis klausimas – užbaigiame testą
        finishTest();
    }
}

function toggleAnswer(i) {
    const arr = answers[currentQuestion];
    const pos = arr.indexOf(i);
    if (pos === -1) arr.push(i);
    else arr.splice(pos, 1);
    saveCurrentQuestionStats();
    showQuestion();  // Tik atnaujina vaizdą, bet nepereina
}

function saveCurrentQuestionStats() {
    if (!attemptId) return;
    
    const q = currentTest.questions[currentQuestion];
    const selectedOptions = answers[currentQuestion] || [];
    
    const userAnswersJson = JSON.stringify(selectedOptions);
    const correctArray = q.correct;
    
    let isCorrect = false;
    if (Array.isArray(correctArray) && selectedOptions.length === correctArray.length) {
        const sortedSelected = [...selectedOptions].sort();
        const sortedCorrect = [...correctArray].sort();
        isCorrect = JSON.stringify(sortedSelected) === JSON.stringify(sortedCorrect);
    }
    
    fetch('api/save-question-response.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            attempt_id: attemptId,
            question_text: q.question,
            image: q.image || "",
            user_answers: userAnswersJson,
            correct_answers: JSON.stringify(correctArray),
            is_correct: isCorrect ? 1 : 0
        })
    }).catch(err => console.error(err));
}

function renderQuestionGrid() {
    const grid = document.getElementById('questionGrid');
    if (!grid) return;
    grid.innerHTML = '';
    
    currentTest.questions.forEach((_, i) => {
        const btn = document.createElement('button');
        btn.className = 'question-btn';
        if (i === currentQuestion) btn.classList.add('current');
        if (answers[i] && answers[i].length > 0) btn.classList.add('answered');
        btn.textContent = i + 1;
        btn.onclick = () => { 
            saveCurrentQuestionStats();
            currentQuestion = i; 
            showQuestion(); 
        };
        grid.appendChild(btn);
    });
}

function updateProgress() {
    const bar = document.getElementById('progressBar');
    if (!bar) return;
    const percent = Math.round(((currentQuestion + 1) / currentTest.questions.length) * 100);
    bar.style.width = percent + '%';
}

function updateNavButtons() {
    const nextBtn = document.querySelector('.nav-buttons .primary-btn');
    if (nextBtn) {
        const isLast = currentQuestion === currentTest.questions.length - 1;
        nextBtn.textContent = isLast ? 'Baigti testą ✓' : 'Toliau →';
    }
}

function prevQuestion() {
    if (currentQuestion > 0) { 
        saveCurrentQuestionStats();
        currentQuestion--; 
        showQuestion(); 
    }
}

function nextQuestion() {
    saveCurrentQuestionStats();
    if (currentQuestion < currentTest.questions.length - 1) {
        currentQuestion++;
        showQuestion();
    } else {
        finishTest();
    }
}

function finishTestEarly() {
    if (confirm("Ar tikrai nori baigti testą dabar?")) {
        saveCurrentQuestionStats();
        finishTest();
    }
}

function getGrade(percent) {
    if (percent < 40) return { grade: 1, text: "NEĮSKAITYTA", color: "#ef4444", emoji: "😞" };
    if (percent < 50) return { grade: 4, text: "4 (NEĮSKAITYTA)", color: "#f59e0b", emoji: "😕" };
    if (percent < 60) return { grade: 5, text: "5 (NEĮSKAITYTA)", color: "#eab308", emoji: "🙂" };
    if (percent < 70) return { grade: 6, text: "6 (ĮSKAITYTA)", color: "#84cc16", emoji: "🙂" };
    if (percent < 80) return { grade: 7, text: "7 (ĮSKAITYTA)", color: "#22c55e", emoji: "😊" };
    if (percent < 90) return { grade: 8, text: "8 (ĮSKAITYTA)", color: "#10b981", emoji: "😊" };
    if (percent < 95) return { grade: 9, text: "9 (ĮSKAITYTA)", color: "#06b67f", emoji: "😄" };
    return { grade: 10, text: "10 (ĮSKAITYTA)", color: "#10b981", emoji: "🎉" };
}

function finishTest() {
    clearInterval(timer);

    let correctCount = 0;
    const resultsData = [];

    currentTest.questions.forEach((q, i) => {
        const user = (answers[i] || []).slice().sort((a,b)=>a-b);
        const correct = q.correct.slice().sort((a,b)=>a-b);
        const isCorrect = JSON.stringify(user) === JSON.stringify(correct);
        if (isCorrect) correctCount++;

        resultsData.push({
            question: q.question,
            image: q.image || null,
            options: q.options,
            userAnswers: user,
            correctAnswers: correct,
            isCorrect: isCorrect
        });
    });

    const percent = Math.round((correctCount / currentTest.questions.length) * 100);
    const gradeInfo = getGrade(percent);

    // Atnaujiname bandymą su rezultatais
    if (attemptId) {
        fetch('api/update-attempt.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                attempt_id: attemptId,
                correct_count: correctCount,
                percent: percent,
                time_taken: (currentTest.timeLimit * 60) - timeLeft
            })
        }).catch(err => console.error(err));
    }

    document.getElementById('test-screen').style.display = 'none';
    document.getElementById('result-screen').style.display = 'block';

    document.getElementById('resultText').innerHTML = `
        <h2>Testas baigtas!</h2>
        <p><strong>${correctCount} / ${currentTest.questions.length} (${percent}%)</strong></p>
        
        <div style="font-size: 3.4rem; margin: 35px 0; color: ${gradeInfo.color};">
            ${gradeInfo.emoji} <strong>${gradeInfo.text}</strong> ${gradeInfo.emoji}
        </div>

        <button onclick="showDetailedResults()" class="result-main-btn">
            Peržiūrėti visus atsakymus ir klaidas
        </button>
    `;

        window.testResults = { resultsData, percent, correctCount, total: currentTest.questions.length, gradeInfo };
    
    // Atnaujiname vartotojo statistiką po testo
    setTimeout(function() { loadUserStats(); }, 1000);
}

function showDetailedResults() {
    const r = window.testResults;
    if (!r) return;

    let html = `
        <div class="detailed-results">
            <h2>Testo rezultatai</h2>
            <p><strong>${r.correctCount} iš ${r.total} (${r.percent}%)</strong></p>
            
            <div style="font-size: 3.2rem; margin: 30px 0; color: ${r.gradeInfo.color};">
                ${r.gradeInfo.emoji} ${r.gradeInfo.text} ${r.gradeInfo.emoji}
            </div>

            <div class="results-list">
    `;

    r.resultsData.forEach((item, idx) => {
        html += `
            <div class="result-item ${item.isCorrect ? 'correct' : 'incorrect'}">
                <h4>${idx + 1}. ${item.question}</h4>
                ${item.image ? `<div class="result-image"><img src="${item.image}" alt="iliustracija"></div>` : ''}
                <div class="options-list">
        `;

        item.options.forEach((opt, i) => {
            const letter = String.fromCharCode(65 + i);
            let cls = '';
            let marks = '';
            
            if (item.correctAnswers.includes(i)) {
                cls = 'correct-option';
                marks = '<span class="correct-mark">✓ teisingas</span>';
            }
            if (item.userAnswers.includes(i) && !item.correctAnswers.includes(i)) {
                cls = 'wrong-option';
                marks = '<span class="user-mark">← tavo pasirinkimas (klaidingas)</span>';
            }
            if (item.userAnswers.includes(i) && item.correctAnswers.includes(i)) {
                marks = '<span class="correct-mark">✓ tavo pasirinkimas teisingas</span>';
            }

            html += `
                <div class="option-row ${cls}">
                    <span class="option-letter">${letter}.</span>
                    <span class="option-text">${opt}</span>
                    ${marks}
                </div>`;
        });

        html += `</div></div>`;
    });

    html += `
            </div>
            <div class="result-buttons">
                <button onclick="location.reload()" class="result-main-btn">Grįžti į testų sąrašą</button>
            </div>
        </div>
    `;

    document.getElementById('resultText').innerHTML = html;
}

// Paleidžiame
// ================= KLAUSIMŲ IR ATSAKYMŲ MAIŠYMAS =================
function shuffleQuestionsAndAnswers(test) {
    // Paimame klausimus
    let questions = [...test.questions];
    
    // Kiekvienam klausimui sumaišome atsakymus
    questions = questions.map(q => {
        // Sukuriame poras: [tekstas, originalus indeksas]
        const paired = q.options.map((text, idx) => ({ text, originalIndex: idx }));
        
        // Sumaišome poras
        for (let i = paired.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [paired[i], paired[j]] = [paired[j], paired[i]];
        }
        
        // Išsaugome sumaišytus variantus
        const shuffledOptions = paired.map(p => p.text);
        
        // Transformuojame correct indeksus į naujus (pagal sumaišytą tvarką)
        const originalCorrect = Array.isArray(q.correct) ? q.correct : [q.correct];
        const newCorrect = [];
        
        originalCorrect.forEach(origIdx => {
            // Randame kur dabar yra šis atsakymas sumaišytame sąraše
            const newPosition = paired.findIndex(p => p.originalIndex === origIdx);
            if (newPosition !== -1) {
                newCorrect.push(newPosition);
            }
        });
        
        return {
            question: q.question,
            image: q.image || "",
            options: shuffledOptions,
            correct: newCorrect.sort((a,b) => a - b) // Indeksai nuo mažiausio
        };
    });
    
    // Sumaišome klausimų eilę
    for (let i = questions.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [questions[i], questions[j]] = [questions[j], questions[i]];
    }
    
    return {
        ...test,
        questions: questions
    };
}

loadTestsFromAPI();
// Padarome funkciją globaliai prieinamą
window.loadUserStats = loadUserStats;