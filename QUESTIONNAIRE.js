// Questionnaire JavaScript for individual HTML files

// Initialize when page loads
document.addEventListener('DOMContentLoaded', function() {
    initializeQuestionnaire();
    populateUserInfo();
});

function populateUserInfo() {
    // Get user data from localStorage
    const userEmail = localStorage.getItem('userEmail');
    const userFirstName = localStorage.getItem('userFirstName');
    const userLastName = localStorage.getItem('userLastName');
    const userPosition = localStorage.getItem('userPosition');
    
    // Populate the form fields if they exist
    if (document.getElementById('name')) {
        const fullName = `${userFirstName || ''} ${userLastName || ''}`.trim();
        if (fullName) {
            document.getElementById('name').value = fullName;
        }
    }
    
    if (document.getElementById('position')) {
        const positionDisplay = formatPositionName(userPosition);
        if (positionDisplay) {
            document.getElementById('position').value = positionDisplay;
        }
    }
}

function formatPositionName(positionValue) {
    // Convert position values to readable names
    const positionNames = {
        'instructor': 'Instructor',
        'instructor1': 'Instructor 1',
        'instructor2': 'Instructor 2',
        'instructor3': 'Instructor 3',
        'assistant-professor1': 'Assistant Professor 1',
        'assistant-professor2': 'Assistant Professor 2',
        'assistant-professor3': 'Assistant Professor 3',
        'assistant-professor4': 'Assistant Professor 4',
        'associate-professor1': 'Associate Professor 1',
        'associate-professor2': 'Associate Professor 2',
        'associate-professor3': 'Associate Professor 3',
        'associate-professor4': 'Associate Professor 4',
        'associate-professor5': 'Associate Professor 5',
        'professor1': 'Professor 1',
        'professor2': 'Professor 2',
        'professor3': 'Professor 3',
        'professor4': 'Professor 4',
        'professor5': 'Professor 5',
        'professor6': 'Professor 6',
        'university-professor': 'University Professor'
    };
    
    return positionNames[positionValue] || positionValue;
}

function initializeQuestionnaire() {
    // Initialize signature functionality
    setupSignature('employeeSignature', 'clearEmployee');
    setupSignature('supervisorSignature', 'clearSupervisor');
    
    // Add event listener to proceed button
    const proceedButton = document.getElementById('proceed-btn');
    if (proceedButton) {
        proceedButton.addEventListener('click', handleFormSubmission);
    }
}

function handleFormSubmission(e) {
    e.preventDefault();
    
    // Validate that all required rating fields are filled
    const selects = document.querySelectorAll('select');
    let allSelected = true;
    
    selects.forEach(select => {
        if (!select.value && select.parentElement.parentElement.tagName === 'TR') {
            allSelected = false;
            select.style.borderColor = '#e74c3c';
        } else if (select.value) {
            select.style.borderColor = '#2ecc71';
        }
    });
    
    if (!allSelected) {
        alert('Please complete all competency ratings before proceeding.');
        return;
    }
    
    // Check if signatures are provided
    const employeeCanvas = document.getElementById('employeeSignature');
    const supervisorCanvas = document.getElementById('supervisorSignature');
    
    // Enhanced signature validation
    let hasEmployeeSignature = false;
    let hasSupervisorSignature = false;
    
    if (employeeCanvas) {
        hasEmployeeSignature = !isCanvasBlank(employeeCanvas);
        if (!hasEmployeeSignature) {
            alert('Please provide your signature before proceeding.');
            employeeCanvas.style.border = '2px solid #e74c3c';
            employeeCanvas.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        } else {
            employeeCanvas.style.border = '2px solid #2ecc71';
        }
    }
    
    if (supervisorCanvas) {
        hasSupervisorSignature = !isCanvasBlank(supervisorCanvas);
        if (!hasSupervisorSignature) {
            alert('Please provide supervisor signature before proceeding.');
            supervisorCanvas.style.border = '2px solid #e74c3c';
            supervisorCanvas.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        } else {
            supervisorCanvas.style.border = '2px solid #2ecc71';
        }
    }
    
    // Final signature check
    if (!hasEmployeeSignature || !hasSupervisorSignature) {
        alert('Both employee and supervisor signatures are required to proceed.');
        return;
    }
    
    // If all validations pass, collect ratings and submit to server
    const position = (document.getElementById('position') && document.getElementById('position').value) || localStorage.getItem('userPosition');
    const userEmail = localStorage.getItem('userEmail');
    const userName = (localStorage.getItem('userFirstName') || '') + ' ' + (localStorage.getItem('userLastName') || '');

    // Build ratings: map question text -> selected value
    const ratings = {};
    // Find all table rows that contain a select
    document.querySelectorAll('table.rating-table tbody tr').forEach(tr => {
        const select = tr.querySelector('select');
        if (select) {
            // get the question text from the first cell
            const questionCell = tr.querySelector('td');
            let questionText = questionCell ? questionCell.innerText.trim() : null;
            if (questionText) {
                ratings[questionText] = select.value;
            }
        }
    });

    const supervisorInput = document.getElementById('supervisor');
    const supervisorName = supervisorInput ? supervisorInput.value.trim() : '';

    // Ensure we have an email for user
    if (!userEmail) {
        alert('You must be logged in (or register) before submitting this form.');
        window.location.href = 'login.html';
        return;
    }

    // Assemble payload expected by save_assessment.php
    const payload = {
        email: userEmail,
        position: position || '',
        questionnaire_type: document.title || 'Position Questionnaire',
        supervisor_email: '',
        ratings: ratings
    };

    // If supervisor input looks like an email, use it as supervisor_email
    if (supervisorName && supervisorName.includes('@')) payload.supervisor_email = supervisorName;

    // POST to save_assessment.php
    fetch('save_assessment.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    }).then(r => r.json()).then(json => {
        if (json && json.success) {
            showSubmissionSuccess();
        } else {
            alert('Submission failed: ' + (json && json.error ? json.error : 'Unknown error'));
        }
    }).catch(err => {
        console.error(err);
        alert('Network error while submitting assessment.');
    });
}

function showSubmissionSuccess() {
    const successMessage = document.createElement('div');
    successMessage.style.cssText = `
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: #2ecc71;
        color: white;
        padding: 30px 40px;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        z-index: 10000;
        text-align: center;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        max-width: 400px;
        width: 90%;
    `;
    successMessage.innerHTML = `
        <div style="font-size: 48px; margin-bottom: 15px;">✅</div>
        <h3 style="margin: 0 0 10px 0; font-size: 24px;">Success!</h3>
        <p style="margin: 0 0 20px 0; font-size: 16px; line-height: 1.5;">Your competency assessment has been submitted successfully.</p>
        <button onclick="this.parentElement.remove()" style="
            background: #34495e;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
        ">Close</button>
    `;
    document.body.appendChild(successMessage);
}

// Digital signature functionality
function setupSignature(canvasId, clearButtonId) {
    const canvas = document.getElementById(canvasId);
    const clearButton = document.getElementById(clearButtonId);
    
    if (!canvas) {
        console.error(`Canvas element with id '${canvasId}' not found`);
        return;
    }
    
    const ctx = canvas.getContext('2d');
    
    let isDrawing = false;
    let lastX = 0;
    let lastY = 0;
    let hasDrawn = false;
    
    // Set canvas background
    ctx.fillStyle = 'white';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    
    // Add initial border to indicate required field
    canvas.style.border = '2px solid #e74c3c';
    canvas.style.borderRadius = '4px';
    
    // Start drawing
    function startDrawing(e) {
        isDrawing = true;
        hasDrawn = true;
        [lastX, lastY] = getCoordinates(e);
        
        // Change border color when user starts signing
        canvas.style.border = '2px solid #2ecc71';
    }
    
    // Draw
    function draw(e) {
        if (!isDrawing) return;
        
        ctx.lineWidth = 2;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.strokeStyle = '#000';
        
        ctx.beginPath();
        ctx.moveTo(lastX, lastY);
        [lastX, lastY] = getCoordinates(e);
        ctx.lineTo(lastX, lastY);
        ctx.stroke();
    }
    
    // Stop drawing
    function stopDrawing() {
        isDrawing = false;
    }
    
    // Get coordinates from mouse or touch event
    function getCoordinates(e) {
        let x, y;
        
        if (e.type.includes('touch')) {
            const rect = canvas.getBoundingClientRect();
            x = e.touches[0].clientX - rect.left;
            y = e.touches[0].clientY - rect.top;
        } else {
            x = e.offsetX;
            y = e.offsetY;
        }
        
        return [x, y];
    }
    
    // Clear signature
    function clearSignature() {
        ctx.fillStyle = 'white';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        hasDrawn = false;
        // Reset border color to indicate required field
        canvas.style.border = '2px solid #e74c3c';
    }
    
    // Event listeners for mouse
    canvas.addEventListener('mousedown', startDrawing);
    canvas.addEventListener('mousemove', draw);
    canvas.addEventListener('mouseup', stopDrawing);
    canvas.addEventListener('mouseout', stopDrawing);
    
    // Event listeners for touch
    canvas.addEventListener('touchstart', function(e) {
        e.preventDefault();
        startDrawing(e);
    }, { passive: false });
    
    canvas.addEventListener('touchmove', function(e) {
        e.preventDefault();
        draw(e);
    }, { passive: false });
    
    canvas.addEventListener('touchend', function(e) {
        e.preventDefault();
        stopDrawing();
    }, { passive: false });
    
    // Clear button
    if (clearButton) {
        clearButton.addEventListener('click', clearSignature);
    }
}

// Enhanced helper function to check if canvas is blank
function isCanvasBlank(canvas) {
    if (!canvas) return true;
    
    const context = canvas.getContext('2d');
    const imageData = context.getImageData(0, 0, canvas.width, canvas.height);
    const pixelBuffer = new Uint32Array(imageData.data.buffer);
    
    // Check if any pixel is not white (has been drawn on)
    return !pixelBuffer.some(color => {
        // Check if pixel is not white (accounting for alpha channel)
        const alpha = (color >>> 24) & 0xFF;
        const red = (color >>> 16) & 0xFF;
        const green = (color >>> 8) & 0xFF;
        const blue = color & 0xFF;
        
        // Consider pixel as drawn if it's not white and has sufficient opacity
        return !(red === 255 && green === 255 && blue === 255) && alpha > 10;
    });
}