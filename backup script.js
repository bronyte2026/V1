// =============================================
// SIUVIMO OPERATORIAUS TESTŲ SISTEMA v7
// Su pažymio vertinimu 1-10 + emoji ir spalvomis
// =============================================

let tests = [];
let currentTest = null;
let currentQuestion = 0;
let answers = [];
let timer;
let timeLeft;

fetch('tests/tests.json')
  .then(response => {
    if (!response.ok) throw new Error('Nepavyko užkrauti tests.json');
    return response.json();
  })
  .then(data => {
    tests = data;
    renderTestList();
  })
  .catch(error => {
    console.error('Klaida kraunant tests.json:', error);
    alert('Klaida: Nepavyko užkrauti tests.json failo.');
  });

function renderTestList() {
  const list = document.getElementById('testList');
  if (!list) return;
  list.innerHTML = '';

  tests.forEach(test => {
    const div = document.createElement('div');
    div.className = 'test-card';
    div.innerHTML = `
      <h3>${test.title}</h3>
      <p>Laikas: ${test.timeLimit} min.</p>
    `;
    div.onclick = () => loadTest(test.file);
    list.appendChild(div);
  });
}

function loadTest(file) {
  fetch(`tests/${file}`)
    .then(response => {
      if (!response.ok) throw new Error(`Failas nerastas: tests/${file}`);
      return response.json();
    })
    .then(data => {
      currentTest = data;
      currentTest.questions = currentTest.questions.map(q => {
        if (!Array.isArray(q.correct)) q.correct = [q.correct];
        return q;
      });

      currentQuestion = 0;
      answers = new Array(data.questions.length).fill().map(() => []);
      timeLeft = data.timeLimit * 60;

      document.getElementById('test-list-screen').style.display = 'none';
      document.getElementById('test-screen').style.display = 'flex';
      document.getElementById('result-screen').style.display = 'none';

      const titleEl = document.getElementById('testTitle');
      if (titleEl) titleEl.innerText = data.title;

      startTimer();
      showQuestion();
    })
    .catch(error => {
      console.error('Klaida kraunant testą:', error);
      alert(`Nepavyko įkelti testo: ${file}`);
    });
}

function startTimer() {
  clearInterval(timer);
  timer = setInterval(() => {
    const min = Math.floor(timeLeft / 60);
    const sec = timeLeft % 60;
    const timerEl = document.getElementById('timer');
    if (timerEl) timerEl.innerText = `${min}:${String(sec).padStart(2, '0')}`;
    if (timeLeft <= 0) finishTest();
    timeLeft--;
  }, 1000);
}

function showQuestion() {
  if (!currentTest) return;
  const q = currentTest.questions[currentQuestion];
  const container = document.getElementById('questionContainer');
  if (!container) return;

  const isMulti = q.correct.length > 1;
  let html = `<div class="question-card"><h3>${currentQuestion + 1}. ${q.question}</h3>`;

  if (q.image) html += `<div class="question-image"><img src="${q.image}" alt="Klausimo iliustracija"></div>`;

  if (isMulti) html += `<div class="multi-info">Pažymėkite <strong>${q.correct.length}</strong> tinkamus atsakymus.</div>`;

  q.options.forEach((option, index) => {
    const letter = String.fromCharCode(65 + index) + '. ';
    if (isMulti) {
      const checked = answers[currentQuestion].includes(index) ? 'checked' : '';
      html += `<label class="option-label ${answers[currentQuestion].includes(index) ? 'selected' : ''}"><input type="checkbox" ${checked} onchange="toggleAnswer(${index})"> ${letter}${option}</label>`;
    } else {
      const selected = answers[currentQuestion][0] === index ? 'selected' : '';
      html += `<button class="option ${selected}" onclick="selectAnswer(${index})">${letter}${option}</button>`;
    }
  });

  html += '</div>';
  container.innerHTML = html;

  renderQuestionGrid();
  updateProgress();
}

function selectAnswer(index) { answers[currentQuestion] = [index]; showQuestion(); }
function toggleAnswer(index) {
  const selected = answers[currentQuestion];
  const pos = selected.indexOf(index);
  if (pos === -1) selected.push(index); else selected.splice(pos, 1);
  showQuestion();
}

function renderQuestionGrid() {
  const grid = document.getElementById('questionGrid');
  if (!grid) return;
  grid.innerHTML = '';
  currentTest.questions.forEach((_, index) => {
    const btn = document.createElement('button');
    btn.className = 'question-btn';
    if (index === currentQuestion) btn.classList.add('current');
    if (answers[index] && answers[index].length > 0) btn.classList.add('answered');
    btn.textContent = index + 1;
    btn.onclick = () => { currentQuestion = index; showQuestion(); };
    grid.appendChild(btn);
  });
}

function updateProgress() {
  const progressBar = document.getElementById('progressBar');
  if (!progressBar) return;
  const percent = Math.round(((currentQuestion + 1) / currentTest.questions.length) * 100);
  progressBar.style.width = percent + '%';
}

// ====================== PAŽYMIO FUNKCIJA ======================
function getGrade(percent) {
  if (percent < 40) return { grade: 1, text: "NEISKAITYTA", color: "#ef4444", emoji: "😞" };
  if (percent < 50) return { grade: 4, text: "4", color: "#f59e0b", emoji: "😕" };
  if (percent < 60) return { grade: 5, text: "5", color: "#eab308", emoji: "🙂" };
  if (percent < 70) return { grade: 6, text: "6", color: "#84cc16", emoji: "🙂" };
  if (percent < 80) return { grade: 7, text: "7", color: "#22c55e", emoji: "😊" };
  if (percent < 90) return { grade: 8, text: "8", color: "#10b981", emoji: "😊" };
  if (percent < 95) return { grade: 9, text: "9", color: "#06b67f", emoji: "😄" };
  return { grade: 10, text: "10", color: "#10b981", emoji: "🎉" };
}

// ====================== REZULTATŲ EKRANAS ======================
function finishTest() {
  clearInterval(timer);

  let correctCount = 0;
  const resultsData = [];

  currentTest.questions.forEach((question, index) => {
    const userAnswers = (answers[index] || []).slice().sort((a, b) => a - b);
    const correctAnswers = question.correct.slice().sort((a, b) => a - b);
    const isCorrect = JSON.stringify(userAnswers) === JSON.stringify(correctAnswers);
    if (isCorrect) correctCount++;

    resultsData.push({
      question: question.question,
      image: question.image || null,
      options: question.options,
      userAnswers: userAnswers,
      correctAnswers: correctAnswers,
      isCorrect: isCorrect
    });
  });

  const percent = Math.round((correctCount / currentTest.questions.length) * 100);
  const gradeInfo = getGrade(percent);

  document.getElementById('test-screen').style.display = 'none';
  document.getElementById('result-screen').style.display = 'block';

  document.getElementById('resultText').innerHTML = `
    <h2>Testas baigtas!</h2>
    <p><strong>Teisingi atsakymai:</strong> ${correctCount} iš ${currentTest.questions.length} (${percent}%)</p>
    
    <div style="margin: 25px 0; font-size: 2.2rem; font-weight: bold; color: ${gradeInfo.color}; display: flex; align-items: center; justify-content: center; gap: 15px;">
      ${gradeInfo.emoji} ${gradeInfo.text} ${gradeInfo.emoji}
    </div>

    <button onclick="showDetailedResults()" class="primary-btn">Peržiūrėti visus atsakymus ir klaidas</button>
  `;

  window.testResults = { resultsData, percent, correctCount, total: currentTest.questions.length, gradeInfo };
}

function showDetailedResults() {
  const results = window.testResults;
  if (!results) return;

  let html = `
    <div class="detailed-results">
      <h2>Testo rezultatai</h2>
      <p><strong>Teisingai:</strong> ${results.correctCount} iš ${results.total} (${results.percent}%)</p>
      
      <div style="margin: 20px 0; font-size: 2.5rem; font-weight: bold; color: ${results.gradeInfo.color}; display: flex; align-items: center; justify-content: center; gap: 20px;">
        ${results.gradeInfo.emoji} ${results.gradeInfo.text} ${results.gradeInfo.emoji}
      </div>

      <div class="results-list">
  `;

  results.resultsData.forEach((item, index) => {
    const userLetters = item.userAnswers.map(i => String.fromCharCode(65 + i)).join(', ') || "Nieko nepasirinkta";
    const correctLetters = item.correctAnswers.map(i => String.fromCharCode(65 + i)).join(', ');

    html += `
      <div class="result-item ${item.isCorrect ? 'correct' : 'incorrect'}">
        <h4>${index + 1}. ${item.question}</h4>
        ${item.image ? `<div class="result-image"><img src="${item.image}" alt="Klausimo iliustracija"></div>` : ''}
        <div class="options-list">`;

    item.options.forEach((option, i) => {
      const letter = String.fromCharCode(65 + i);
      let className = '';
      const isUserSelected = item.userAnswers.includes(i);
      const isCorrectOption = item.correctAnswers.includes(i);

      if (isCorrectOption) className = 'correct-option';
      else if (isUserSelected) className = 'wrong-option';

      html += `
        <div class="option-row ${className}">
          <span class="option-letter">${letter}.</span>
          <span class="option-text">${option}</span>
          ${isUserSelected ? ' <span class="user-mark">← tavo pasirinkimas</span>' : ''}
          ${isCorrectOption ? ' <span class="correct-mark">✓ teisingas</span>' : ''}
        </div>`;
    });

    html += `</div></div>`;
  });

  html += `
      </div>
      <button onclick="restartTest()" class="primary-btn">Bandyk dar kartą</button>
      <button onclick="location.reload()" class="secondary-btn">Grįžti į testų sąrašą</button>
    </div>
  `;

  document.getElementById('resultText').innerHTML = html;
}

function restartTest() {
  if (currentTest && currentTest.file) loadTest(currentTest.file);
  else location.reload();
}

function prevQuestion() {
  if (currentQuestion > 0) { currentQuestion--; showQuestion(); }
}

function nextQuestion() {
  if (currentQuestion < currentTest.questions.length - 1) { currentQuestion++; showQuestion(); }
  else finishTest();
}