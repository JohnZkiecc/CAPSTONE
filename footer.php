    </div> <!-- /container -->
    <button type="button" class="btn btn-primary chatbot-toggle" id="chatbotToggle">
        Help
    </button>
    <div class="chatbot-window" id="chatbotWindow">
        <div class="card shadow">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Hospital Assistant</span>
                <button type="button" class="btn-close btn-close-white" aria-label="Close" id="chatbotClose"></button>
            </div>
            <div class="card-body p-2 d-flex flex-column" style="height: 330px;">
                <div class="chatbot-messages d-flex flex-column mb-2" id="chatbotMessages">
                    <!-- messages appended here -->
                </div>
                <div class="mb-2">
                    <span class="text-muted small">Quick help:</span><br>
                    <button class="btn btn-sm btn-outline-secondary chatbot-quick-btn"
                            data-question="How do I register a patient?">Register patient</button>
                    <button class="btn btn-sm btn-outline-secondary chatbot-quick-btn"
                            data-question="How do I admit a patient?">Admit patient</button>
                    <button class="btn btn-sm btn-outline-secondary chatbot-quick-btn"
                            data-question="How do I discharge a patient?">Discharge</button>
                    <button class="btn btn-sm btn-outline-secondary chatbot-quick-btn"
                            data-question="How does billing work?">Billing</button>
                </div>
                <form id="chatbotForm" class="d-flex">
                    <input type="text" class="form-control form-control-sm me-2" id="chatbotInput"
                           placeholder="Ask how to use the system..." autocomplete="off">
                    <button class="btn btn-sm btn-primary" type="submit">Send</button>
                </form>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            const toggle = document.getElementById('chatbotToggle');
            const win = document.getElementById('chatbotWindow');
            const closeBtn = document.getElementById('chatbotClose');
            const form = document.getElementById('chatbotForm');
            const input = document.getElementById('chatbotInput');
            const messages = document.getElementById('chatbotMessages');
            const quickButtons = document.querySelectorAll('.chatbot-quick-btn');

            if (!toggle || !win || !form || !input || !messages) {
                return;
            }

            const faq = [
                {
                    keywords: ['register', 'patient'],
                    answer: 'To register a patient, go to the Patients menu, fill in the Hospital No., name, sex, and other details, then click Save Patient.'
                },
                {
                    keywords: ['admit', 'admission'],
                    answer: 'To admit a patient, first register them in Patients. Then go to Admissions, select the patient and an available bed, fill in details, and click Admit.'
                },
                {
                    keywords: ['discharge'],
                    answer: 'To discharge a patient, open the Discharge page, choose an active admission, set the discharge date/time, add final diagnosis and charges, then click Discharge.'
                },
                {
                    keywords: ['billing', 'bill', 'payment', 'charges'],
                    answer: 'Billing is based on room charges (daily rate × days) plus itemized charges. Use the Billing page to view totals and add detailed charges per admission.'
                },
                {
                    keywords: ['login', 'account', 'register', 'user'],
                    answer: 'You can create a new user account from the Login page using the Create account link, or log in with the default admin account (admin / admin123).'
                }
            ];

            function addMessage(text, type) {
                const div = document.createElement('div');
                div.className = type === 'user' ? 'chatbot-message-user align-self-end' : 'chatbot-message-bot';
                div.textContent = text;
                messages.appendChild(div);
                messages.scrollTop = messages.scrollHeight;
            }

            function getAnswer(question) {
                const q = question.toLowerCase();
                for (const item of faq) {
                    if (item.keywords.some(k => q.includes(k))) {
                        return item.answer;
                    }
                }
                return 'I can help you with how to use this system: try asking about registering patients, admissions, discharge, or billing.';
            }

            toggle.addEventListener('click', function () {
                win.classList.toggle('show');
                if (win.classList.contains('show')) {
                    if (!messages.dataset.initialized) {
                        addMessage('Hi! I am the Madrid District Hospital assistant. Ask me how to use any part of the system.', 'bot');
                        messages.dataset.initialized = '1';
                    }
                    input.focus();
                }
            });

            if (closeBtn) {
                closeBtn.addEventListener('click', function () {
                    win.classList.remove('show');
                });
            }

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                const text = input.value.trim();
                if (!text) return;
                addMessage(text, 'user');
                input.value = '';
                const answer = getAnswer(text);
                setTimeout(function () {
                    addMessage(answer, 'bot');
                }, 200);
            });

            quickButtons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const q = this.getAttribute('data-question');
                    if (!q) return;
                    addMessage(q, 'user');
                    const answer = getAnswer(q);
                    setTimeout(function () {
                        addMessage(answer, 'bot');
                    }, 150);
                });
            });
        })();
    </script>
</body>
</html>
