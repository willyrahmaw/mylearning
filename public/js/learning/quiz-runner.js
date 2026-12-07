document.addEventListener('DOMContentLoaded', () => {
    const timerBox = document.querySelector('[data-quiz-timer]');
    const quizForm = document.querySelector('[data-quiz-form]');

    if (timerBox) {
        let remainingSeconds = parseInt(timerBox.getAttribute('data-remaining-seconds') || '0', 10);
        const displayEl = timerBox.querySelector('[data-timer-display]');

        const formatTime = (secs) => {
            const s = Math.max(0, secs);
            const mins = Math.floor(s / 60);
            const rem = s % 60;
            return String(mins).padStart(2, '0') + ':' + String(rem).padStart(2, '0');
        };

        if (displayEl) {
            displayEl.textContent = formatTime(remainingSeconds);
        }

        const interval = window.setInterval(() => {
            remainingSeconds -= 1;
            if (displayEl) {
                displayEl.textContent = formatTime(remainingSeconds);
            }
            if (remainingSeconds <= 0) {
                window.clearInterval(interval);
                if (quizForm && quizForm.dataset.submitted !== 'true') {
                    quizForm.dataset.submitted = 'true';
                    quizForm.dataset.confirmed = 'true';
                    quizForm.submit();
                }
            }
        }, 1000);
    }

    if (quizForm) {
        const navButtons = document.querySelectorAll('[data-question-nav]');
        const saveAnswerUrl = quizForm.getAttribute('data-save-answer-url');
        const saveStatusEl = document.querySelector('[data-quiz-save-status]');
        let saveTimeouts = {};

        const updateNavIndicators = () => {
            navButtons.forEach((btn) => {
                const qId = btn.getAttribute('data-question-nav');
                const inputs = quizForm.querySelectorAll(`[name^="answers[${qId}]"]`);
                let answered = false;
                let flagged = false;
                inputs.forEach((inp) => {
                    if (inp.hasAttribute('data-question-flag')) {
                        if (inp.checked) flagged = true;
                        return;
                    }
                    if ((inp.type === 'radio' || inp.type === 'checkbox') && inp.checked) {
                        answered = true;
                    } else if (inp.type !== 'radio' && inp.type !== 'checkbox' && inp.type !== 'hidden' && inp.value.trim() !== '') {
                        answered = true;
                    }
                });
                btn.classList.toggle('quiz-number-btn--answered', answered);
                btn.classList.toggle('quiz-number-btn--flagged', flagged);
            });
        };

        const autoSaveQuestion = (qId) => {
            if (!saveAnswerUrl || !qId) return;
            if (saveStatusEl) {
                saveStatusEl.textContent = 'Menyimpan...';
            }

            const selectedOptionIds = [];
            quizForm.querySelectorAll(`[name="answers[${qId}][selected_option_ids][]"]:checked`).forEach((el) => {
                selectedOptionIds.push(Number(el.value));
            });

            const numEl = quizForm.querySelector(`[name="answers[${qId}][answer_numeric]"]`);
            const txtEl = quizForm.querySelector(`[name="answers[${qId}][answer_text]"]`);
            const jsonEl = quizForm.querySelector(`[name="answers[${qId}][answer_json]"]`);
            const flagEl = quizForm.querySelector(`[name="answers[${qId}][is_flagged]"]`);

            const payload = {
                selected_option_ids: selectedOptionIds.length > 0 ? selectedOptionIds : undefined,
                answer_numeric: numEl ? numEl.value : undefined,
                answer_text: txtEl ? txtEl.value : undefined,
                answer_json: jsonEl ? jsonEl.value : undefined,
                is_flagged: flagEl ? flagEl.checked : false,
            };

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            fetch(saveAnswerUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ question_id: Number(qId), payload }),
            })
                .then((res) => res.ok ? res.json() : Promise.reject(res))
                .then(() => {
                    if (saveStatusEl) {
                        saveStatusEl.textContent = 'Tersimpan otomatis';
                    }
                })
                .catch(() => {
                    if (saveStatusEl) {
                        saveStatusEl.textContent = 'Siap dikumpulkan';
                    }
                });
        };

        const handleQuestionChange = (event) => {
            updateNavIndicators();
            const card = event.target?.closest('[data-question-card]');
            if (card) {
                const qId = card.getAttribute('data-question-card');
                if (saveTimeouts[qId]) window.clearTimeout(saveTimeouts[qId]);
                saveTimeouts[qId] = window.setTimeout(() => autoSaveQuestion(qId), 400);
            }
        };

        quizForm.addEventListener('change', handleQuestionChange);
        quizForm.addEventListener('input', handleQuestionChange);
        updateNavIndicators();
    }
});

