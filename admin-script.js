// =============================================
// ADMIN SCRIPT v2.0 - Pritaikytas SQLite sistemai
// =============================================
let currentTestIndex = null;
let hardestTestGlobal = null;
let currentEditingTestId = null;  // PRIDĖTA

async function loadAdminTests() {
  const container = document.getElementById('testListAdmin');
  container.innerHTML = '<p style="color:#94a3b8; padding:20px;">Kraunama testų sąrašas...</p>';

  try {
    const res = await fetch('api/get-tests.php?v=' + Date.now());
    const data = await res.json();
    
    container.innerHTML = '';

    if (!data.success || !data.tests || data.tests.length === 0) {
      container.innerHTML = '<p style="color:#94a3b8;">Sąrašas tuščias. Sukurk naują testą.</p>';
      return;
    }

    data.tests.forEach((test, index) => {
      const div = document.createElement('div');
      div.className = 'test-item';

      div.innerHTML = `
        <div>
          <strong>${test.title || 'Be pavadinimo'}</strong><br>
          <small>${test.timeLimit || '?'} min • ${test.questions ? test.questions.length : 0} klausimai</small>
          ${test.id === 'auto_db' || test.id === 'random_50' ? '<span style="color:#60a5fa; margin-left:10px;">🤖 Auto</span>' : ''}
        </div>
        <div>
          ${test.id !== 'auto_db' && test.id !== 'random_50' ? `
            <button onclick="editTest('${test.id}')" class="secondary-btn">Redaguoti</button>
            <button onclick="deleteTest('${test.id}')" style="background:#ef4444;color:white;" class="secondary-btn">Ištrinti</button>
          ` : '<span style="color:#94a3b8;">Auto testas</span>'}
        </div>
      `;

      container.appendChild(div);
    });

  } catch (err) {
    console.error(err);
    container.innerHTML = `<p style="color:#f87171;">Klaida kraunant sąrašą.</p>`;
  }
}

function newTest() {
  currentEditingTestId = null;
  document.getElementById('modalTitle').textContent = "Naujas Testas";
  document.getElementById('testTitleInput').value = "";
  document.getElementById('timeLimitInput').value = 30;
  document.getElementById('questionsContainer').innerHTML = "";
  addNewQuestion();
  document.getElementById('testModal').style.display = 'flex';
}

function addNewQuestion(data = null) {
  const container = document.getElementById('questionsContainer');
  const qIndex = container.children.length;

  const block = document.createElement('div');
  block.className = 'question-block';
  block.innerHTML = `
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
      <h4 style="margin:0; color:#bae6fd;">Klausimas ${qIndex + 1}</h4>
      <button onclick="this.parentElement.parentElement.remove()" style="background:#ef4444; color:white; padding:6px 12px; border:none; border-radius:8px; cursor:pointer;">Pašalinti klausimą</button>
    </div>

    <input type="text" id="q${qIndex}_text" placeholder="Klausimo tekstas" style="width:100%; padding:14px; margin-bottom:12px; font-size:1.1rem;" value="${data ? (data.question || '') : ''}">
    
    <input type="text" id="q${qIndex}_image" placeholder="Paveikslėlio URL (images/1.png)" style="width:100%; padding:12px; margin-bottom:12px;" value="${data && data.image ? data.image : ''}">
    
    <button onclick="uploadImage(${qIndex})" class="secondary-btn">📤 Įkelti paveikslėlį</button>

    <div id="options${qIndex}" style="margin-top:15px;"></div>
    
    <button onclick="addOption(${qIndex})" class="secondary-btn">+ Pridėti variantą</button>
  `;

  container.appendChild(block);

  if (data && data.options) {
    data.options.forEach((opt, i) => {
      addOption(qIndex, opt, data.correct.includes(i));
    });
  } else {
    for (let i = 0; i < 4; i++) addOption(qIndex);
  }
}

function addOption(qIndex, text = "", isCorrect = false) {
  const container = document.getElementById(`options${qIndex}`);
  const optIndex = container.children.length;

  const div = document.createElement('div');
  div.style.margin = "6px 0";
  div.innerHTML = `
    <input type="text" id="q${qIndex}_opt${optIndex}" value="${text}" placeholder="Variantas" style="width:70%; padding:10px;">
    <input type="checkbox" id="q${qIndex}_chk${optIndex}" ${isCorrect ? 'checked' : ''}> Teisingas
  `;
  container.appendChild(div);
}

function uploadImage(qIndex) {
  const input = document.createElement('input');
  input.type = 'file';
  input.accept = 'image/*';
  
  input.onchange = function() {
    if (!this.files.length) return;
    
    const formData = new FormData();
    formData.append('image', this.files[0]);

    fetch('api/upload-image.php', {
      method: 'POST',
      body: formData
    })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        document.getElementById(`q${qIndex}_image`).value = data.url;
        alert('✅ Paveikslėlis sėkmingai įkeltas!\nURL: ' + data.url);
      } else {
        alert('Klaida: ' + (data.error || 'Nežinoma klaida'));
      }
    })
    .catch(err => {
      console.error(err);
      alert('Klaida jungiantis prie serverio');
    });
  };
  
  input.click();
}

function saveTestToServer() {
  const title = document.getElementById('testTitleInput').value.trim();
  const timeLimit = parseInt(document.getElementById('timeLimitInput').value) || 30;

  if (!title) return alert("Įveskite testo pavadinimą!");

  const questions = [];

  document.querySelectorAll('.question-block').forEach((block, qIndex) => {
    const qText = document.getElementById(`q${qIndex}_text`)?.value.trim();
    const image = document.getElementById(`q${qIndex}_image`)?.value.trim() || null;

    if (!qText) return;

    const options = [];
    const correct = [];

    const optsContainer = document.getElementById(`options${qIndex}`);
    if (optsContainer) {
      optsContainer.querySelectorAll('input[type="text"]').forEach((input, i) => {
        const optText = input.value.trim();
        if (optText) {
          options.push(optText);
          const chk = document.getElementById(`q${qIndex}_chk${i}`);
          if (chk && chk.checked) correct.push(i);
        }
      });
    }

    if (options.length >= 2) {
      questions.push({
        question: qText,
        image: image,
        options: options,
        correct: correct.length ? correct : [0]
      });
    }
  });

  if (questions.length === 0) return alert("Pridėkite bent vieną klausimą!");

  const testData = { title, timeLimit, questions };
  
  let url = 'api/save-test.php';
  let body = { test: testData };
  
  if (currentEditingTestId) {
    body.test_id = currentEditingTestId;
    body.old_id = currentEditingTestId;
  }
  
  fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(body)
  })
  .then(r => r.json())
  .then(data => {
    alert(data.message || "Testas sėkmingai išsaugotas!");
    closeModal();
    currentEditingTestId = null;
    loadAdminTests();
  })
  .catch(err => {
    console.error(err);
    alert("Klaida išsaugant testą");
  });
}

function closeModal() {
  document.getElementById('testModal').style.display = 'none';
  currentEditingTestId = null;
}

async function editTest(testId, highlightQuestionText = null) {
  const res = await fetch('api/get-tests.php?v=' + Date.now());
  const data = await res.json();
  
  const test = data.tests.find(t => t.id === testId);
  if (!test) {
    alert("Testas nerastas!");
    return;
  }
  
  currentEditingTestId = testId;
  
  document.getElementById('modalTitle').textContent = "Redaguoti Testą: " + test.title;
  document.getElementById('testTitleInput').value = test.title || "";
  document.getElementById('timeLimitInput').value = test.timeLimit || 30;
  document.getElementById('questionsContainer').innerHTML = "";
  
  // Išsaugome klausimų indeksus, kad galėtume paryškinti
  let questionIndexToHighlight = -1;
  
  if (test.questions && test.questions.length > 0) {
    test.questions.forEach((q, i) => {
      addNewQuestion(q);
      // Jei šis klausimas atitinka ieškomą tekstą
      if (highlightQuestionText && q.question === highlightQuestionText) {
        questionIndexToHighlight = i;
      }
    });
  } else {
    addNewQuestion();
  }
  
  document.getElementById('testModal').style.display = 'flex';
  
  // Jei reikia paryškinti konkretų klausimą
  if (questionIndexToHighlight !== -1) {
    setTimeout(() => {
      const questionBlocks = document.querySelectorAll('.question-block');
      if (questionBlocks[questionIndexToHighlight]) {
        const block = questionBlocks[questionIndexToHighlight];
        // Sukruliuojame iki klausimo
        block.scrollIntoView({ behavior: 'smooth', block: 'center' });
        // Paryškiname
        block.style.transition = 'all 0.3s ease';
        block.style.border = '2px solid #f59e0b';
        block.style.boxShadow = '0 0 0 3px rgba(245, 158, 11, 0.3)';
        setTimeout(() => {
          block.style.border = '';
          block.style.boxShadow = '';
        }, 3000);
      }
    }, 500);
  }
}

async function deleteTest(testId) {
  if (!confirm("Ar tikrai norite ištrinti šį testą? Šis veiksmas negrįžtamas.")) return;
  
  try {
    const res = await fetch('api/delete-test.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ test_id: testId })
    });
    const data = await res.json();
    
    alert(data.message || (data.success ? "Testas ištrintas!" : data.error));
    if (data.success) loadAdminTests();
  } catch(err) {
    console.error(err);
    alert("Klaida trinant testą");
  }
}

function openHardestTest() {
  alert("🔥 Tai automatinis testas iš sunkiausių klausimų.\n\n(čia vėliau galėsim padaryti pilną preview)");
}

// Pradžia
window.onload = loadAdminTests;