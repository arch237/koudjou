/* ======================================
   QUIZZES FUNCTIONALITY
   ====================================== */

// Start a quiz
function startQuiz(quizId) {
    if (confirm('Are you sure you want to start this quiz?')) {
        window.location.href = `../user/quiz-taker.php?quiz_id=${quizId}`;
    }
}

// Take quiz (alias for startQuiz)
function takeQuiz(quizId) {
    startQuiz(quizId);
}

// Edit quiz (admin only)
function editQuiz(quizId) {
    window.location.href = `edit-quiz.php?id=${quizId}`;
}

// Delete quiz
function deleteQuiz(quizId) {
    if (confirm('Are you sure you want to delete this quiz? This action cannot be undone.')) {
        fetch(`../api/quizzes/delete.php?id=${quizId}`, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Quiz deleted successfully', 'success');
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                showToast(data.message || 'Error deleting quiz', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('Error deleting quiz', 'error');
        });
    }
}

// Open create quiz modal
function openCreateQuizModal() {
    openModal('create-quiz-modal');
}

// Create new quiz
function createQuiz(event) {
    event.preventDefault();

    const formData = new FormData(document.getElementById('create-quiz-form'));

    fetch('../api/quizzes/save.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Quiz created successfully', 'success');
            closeModal('create-quiz-modal');
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            showToast(data.message || 'Error creating quiz', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Error creating quiz', 'error');
    });
}

// Submit quiz answers
function submitQuizAnswers(quizId) {
    if (!confirm('Are you sure you want to submit your answers? You cannot change them after submission.')) {
        return;
    }

    const answers = [];
    const questionElements = document.querySelectorAll('.question-item');

    questionElements.forEach(element => {
        const questionId = element.dataset.questionId;
        const selected = element.querySelector('input[type="radio"]:checked, textarea, input[type="text"]');
        
        if (selected) {
            answers.push({
                question_id: questionId,
                answer: selected.value
            });
        }
    });

    const payload = {
        quiz_id: quizId,
        answers: answers
    };

    fetch('../api/quizzes/submit.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(payload)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Quiz submitted successfully!', 'success');
            setTimeout(() => {
                window.location.href = `quiz-results.php?attempt_id=${data.attempt_id}`;
            }, 1500);
        } else {
            showToast(data.message || 'Error submitting quiz', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Error submitting quiz', 'error');
    });
}

// Timer for quiz
function startQuizTimer(durationMinutes, quizId) {
    let secondsLeft = durationMinutes * 60;
    const timerDisplay = document.getElementById('quiz-timer');

    const interval = setInterval(() => {
        secondsLeft--;
        
        const minutes = Math.floor(secondsLeft / 60);
        const seconds = secondsLeft % 60;
        
        if (timerDisplay) {
            timerDisplay.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
            
            if (secondsLeft <= 300) {
                timerDisplay.classList.add('warning');
            }
            if (secondsLeft <= 60) {
                timerDisplay.classList.add('critical');
            }
        }

        if (secondsLeft <= 0) {
            clearInterval(interval);
            showToast('Time is up! Submitting your answers...', 'warning');
            setTimeout(() => {
                submitQuizAnswers(quizId);
            }, 2000);
        }
    }, 1000);
}

// Retry quiz
function retryQuiz(quizId) {
    if (confirm('Are you sure you want to take this quiz again?')) {
        startQuiz(quizId);
    }
}

// Filter quizzes by difficulty
function filterByDifficulty(difficulty) {
    const url = new URL(window.location);
    if (difficulty) {
        url.searchParams.set('difficulty', difficulty);
    } else {
        url.searchParams.delete('difficulty');
    }
    window.location.href = url.toString();
}

// Search quizzes
function searchQuizzes(query) {
    const url = new URL(window.location);
    if (query) {
        url.searchParams.set('search', query);
    } else {
        url.searchParams.delete('search');
    }
    window.location.href = url.toString();
}

document.addEventListener('DOMContentLoaded', function() {
    initializeChips();
    initializeQuizCards();
    initializeQuizActions();
});

function initializeChips() {
    const chips = document.querySelectorAll('.chip');
    
    chips.forEach(chip => {
        chip.addEventListener('click', function() {
            chips.forEach(c => c.classList.remove('active'));
            this.classList.add('active');
            
            const category = this.textContent.trim();
            filterQuizzesByCategory(category);
        });
    });
}

function filterQuizzesByCategory(category) {
    console.log('Filtering quizzes by category:', category);
    
    const quizCards = document.querySelectorAll('.quiz-card');
    
    quizCards.forEach(card => {
        if (category === 'All') {
            card.style.display = 'block';
        } else {
            // Filter logic based on category
            card.style.display = 'block';
        }
    });
}

function initializeQuizCards() {
    const quizCards = document.querySelectorAll('.quiz-card');
    
    quizCards.forEach((card, index) => {
        card.style.animation = 'slideIn 0.6s ease forwards';
        card.style.animationDelay = (index * 0.05) + 's';
        
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-8px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
}

function initializeQuizActions() {
    const quizBtns = document.querySelectorAll('.btn-primary, .btn-secondary');
    
    quizBtns.forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (this.textContent.includes('Start Quiz')) {
                startQuiz(this);
            } else if (this.textContent.includes('Retake Quiz')) {
                retakeQuiz(this);
            }
        });
    });
}

function retakeQuiz(btn) {
    const card = btn.closest('.quiz-card');
    const quizTitle = card.querySelector('.quiz-header h3').textContent;
    console.log('Retaking quiz:', quizTitle);
