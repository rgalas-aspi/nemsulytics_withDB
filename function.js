// function.js
// Handles: single-choice enforcement for groups (using checkboxes), capture and download

// Utility: restrict checkboxes in elements with class "single" to a single checked item
document.querySelectorAll('.options.single').forEach(group => {
  const checkboxes = Array.from(group.querySelectorAll('input[type="checkbox"]'));
  checkboxes.forEach(cb => {
    cb.addEventListener('change', () => {
      if (cb.checked) {
        // uncheck other checkboxes in same group
        checkboxes.forEach(other => {
          if (other !== cb) other.checked = false;
        });
      }
    });
  });
});

// Helper: collect all form values into an object
function collect() {
  const form = document.getElementById('surveyForm');
  const data = {};
  const inputs = form.querySelectorAll('input');

  inputs.forEach(inp => {
    const name = inp.name;
    if (!name) return;

    if (inp.type === 'checkbox') {
      // initialize array for checkbox groups
      if (!data.hasOwnProperty(name)) data[name] = [];
      if (inp.checked) {
        // If this is an 'other' paired text input, capture text instead
        if (inp.value === 'Other' || (inp.parentElement && inp.parentElement.classList.contains('other'))) {
          // try to find adjacent text input inside same label
          const text = inp.parentElement.querySelector('input[type="text"]');
          if (text && text.value.trim()) data[name].push(text.value.trim());
          else data[name].push('Other');
        } else {
          data[name].push(inp.value);
        }
      }
    } else if (inp.type === 'text' || inp.type === 'number') {
      // standalone text/number (we only use these as 'other' fields so skip here)
      // handled above
    }
  });

  // For single-choice groups, convert single-element arrays to a string (or null)
  ['department','years','attended_training','training_pref'].forEach(key => {
    if (data[key] && data[key].length === 1) data[key] = data[key][0];
    else if (!data[key] || data[key].length === 0) data[key] = null;
  });

  // Convert empty arrays to empty arrays (for multi-selects)
  ['platforms','remote_platforms','devices'].forEach(key => {
    if (!data[key]) data[key] = [];
  });

  return data;
}

// Download helpers
function download(filename, content, type='text/plain') {
  const a = document.createElement('a');
  const blob = new Blob([content], { type });
  a.href = URL.createObjectURL(blob);
  a.download = filename;
  document.body.appendChild(a);
  a.click();
  a.remove();
  URL.revokeObjectURL(a.href);
}

function objToCsv(obj) {
  const headers = Object.keys(obj);
  const row = headers.map(h => {
    const v = obj[h];
    if (Array.isArray(v)) return '"' + v.join(' | ').replace(/"/g,'""') + '"';
    if (v === null || v === undefined) return '';
    return '"' + String(v).replace(/"/g,'""') + '"';
  });
  return headers.join(',') + '\n' + row.join(',');
}


// Proceed button functionality - send survey responses to server then redirect
const btnProceed = document.getElementById('btnProceed');
if (btnProceed) {
  btnProceed.addEventListener('click', async () => {
    const responses = collect();
    console.log('Survey responses:', responses);

    // determine user email (from localStorage if logged in client-side)
    const email = localStorage.getItem('userEmail');
    if (!email) {
      alert('Please log in or register before submitting the survey.');
      window.location.href = 'login.html';
      return;
    }

    // send to save_survey.php
    try {
      const payload = {
        email: email,
        questionnaire_type: 'ICT Short Survey',
        responses: responses
      };

      const res = await fetch('save_survey.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });

      const json = await res.json();
      if (json.success) {
        localStorage.setItem('ictQuestionnaireCompleted', 'true');
        const userPosition = localStorage.getItem('userPosition') || 'instructor1';
        alert('Thank you! Your ICT responses have been saved. Redirecting...');
        setTimeout(() => redirectToPositionQuestionnaire(userPosition), 1200);
      } else {
        alert('Failed to save responses: ' + (json.error || 'Unknown error'));
      }
    } catch (err) {
      console.error(err);
      alert('Network error while saving responses. Please try again.');
    }
  });
}

// Function to redirect to appropriate questionnaire file
function redirectToPositionQuestionnaire(position) {
  const questionnaireFiles = {
    // Instructor positions - Match EXACT position values from dropdown
    'instructor': 'INSTRUCTOR-1 Q.html',
    'instructor1': 'INSTRUCTOR-1 Q.html', 
    'instructor2': 'INSTRUCTOR-2 Q.html',
    'instructor3': 'INSTRUCTOR-3 Q.html',
    
    // Assistant Professor positions - Match EXACT position values from dropdown
    'assistant-professor1': 'ASSIS-1 PROF Q.html',
    'assistant-professor2': 'ASSIS-2 PROF Q.html',
    'assistant-professor3': 'ASSIS-3 PROF Q.html',
    'assistant-professor4': 'ASSIS-4 PROF Q.html',
    
    // Associate Professor positions - Match EXACT position values from dropdown
    'associate-professor1': 'ASSOC-1 PROF Q.html',
    'associate-professor2': 'ASSOC-2 PROF Q.html',
    'associate-professor3': 'ASSOC-3 PROF Q.html',
    'associate-professor4': 'ASSOC-4 PROF Q.html',
    'associate-professor5': 'ASSOC-5 PROF Q.html',
    
    // Professor positions - Match EXACT position values from dropdown
    'professor1': 'PROF-1 Q.html',
    'professor2': 'PROF-2 Q.html',
    'professor3': 'PROF-3 Q.html',
    'professor4': 'PROF-4 Q.html',
    'professor5': 'PROF-5 Q.html',
    'professor6': 'PROF-6 Q.html',
    
    // University Professor - Match EXACT position values from dropdown
    'university-professor': 'UNIVERSITY PROF Q.html'
  };

  const questionnaireFile = questionnaireFiles[position];
  
  if (questionnaireFile) {
    window.location.href = questionnaireFile;
  } else {
    // Fallback to instructor 1 if position not found
    window.location.href = 'INSTRUCTOR-1 Q.html';
  }
}

// Prevent submitting with Enter accidentally
document.getElementById('surveyForm').addEventListener('submit', e => e.preventDefault());