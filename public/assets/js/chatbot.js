// Chatbot Widget pour EcoShare
(function() {
    'use strict';

    class ChatbotWidget {
        constructor() {
            this.isOpen = false;
            this.chatHistory = [];
            this.init();
        }

        init() {
            this.createWidget();
            this.attachEvents();
        }

        createWidget() {
            // Créer le conteneur principal
            const container = document.createElement('div');
            container.id = 'chatbot-widget';
            container.innerHTML = `
                <div class="chatbot-icon" id="chatbot-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M20 2H4C2.9 2 2 2.9 2 4V22L6 18H20C21.1 18 22 17.1 22 16V4C22 2.9 21.1 2 20 2Z" fill="currentColor"/>
                    </svg>
                </div>
                <div class="chatbot-window" id="chatbot-window">
                    <div class="chatbot-header">
                        <div class="chatbot-header-content">
                            <h3>Assistant EcoShare</h3>
                            <p>Comment puis-je vous aider ?</p>
                        </div>
                        <button class="chatbot-close" id="chatbot-close" aria-label="Fermer">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
                                <path d="M15 5L5 15M5 5L15 15" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            </svg>
                        </button>
                    </div>
                    <div class="chatbot-messages" id="chatbot-messages">
                        <div class="chatbot-message chatbot-message-bot">
                            <div class="message-content">
                                Bonjour ! 👋 Je suis l'assistant virtuel d'EcoShare. Posez-moi vos questions !
                            </div>
                        </div>
                    </div>
                    <div class="chatbot-suggestions" id="chatbot-suggestions"></div>
                    <div class="chatbot-input-container">
                        <input 
                            type="text" 
                            id="chatbot-input" 
                            class="chatbot-input" 
                            placeholder="Tapez votre question..."
                            autocomplete="off"
                        />
                        <button id="chatbot-send" class="chatbot-send" aria-label="Envoyer">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
                                <path d="M18 2L9 11M18 2L12 18L9 11M18 2L2 8L9 11" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </button>
                    </div>
                </div>
            `;
            document.body.appendChild(container);
            this.loadSuggestions();
        }

        attachEvents() {
            const icon = document.getElementById('chatbot-icon');
            const closeBtn = document.getElementById('chatbot-close');
            const sendBtn = document.getElementById('chatbot-send');
            const input = document.getElementById('chatbot-input');

            icon.addEventListener('click', () => this.toggle());
            closeBtn.addEventListener('click', () => this.close());
            sendBtn.addEventListener('click', () => this.sendMessage());
            
            input.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    this.sendMessage();
                }
            });
        }

        toggle() {
            this.isOpen = !this.isOpen;
            const window = document.getElementById('chatbot-window');
            const icon = document.getElementById('chatbot-icon');
            
            if (this.isOpen) {
                window.classList.add('open');
                icon.classList.add('hidden');
                document.getElementById('chatbot-input').focus();
            } else {
                window.classList.remove('open');
                icon.classList.remove('hidden');
            }
        }

        close() {
            this.isOpen = false;
            const window = document.getElementById('chatbot-window');
            const icon = document.getElementById('chatbot-icon');
            
            window.classList.remove('open');
            icon.classList.remove('hidden');
        }

        async loadSuggestions() {
            try {
                const response = await fetch('/api/chatbot/suggestions');
                const data = await response.json();
                
                if (data.success && data.suggestions) {
                    this.displaySuggestions(data.suggestions);
                }
            } catch (error) {
                console.error('Erreur lors du chargement des suggestions:', error);
            }
        }

        displaySuggestions(suggestions) {
            const container = document.getElementById('chatbot-suggestions');
            container.innerHTML = '';
            
            suggestions.slice(0, 3).forEach(suggestion => {
                const button = document.createElement('button');
                button.className = 'chatbot-suggestion-btn';
                button.textContent = suggestion;
                button.addEventListener('click', () => {
                    document.getElementById('chatbot-input').value = suggestion;
                    this.sendMessage();
                });
                container.appendChild(button);
            });
        }

        async sendMessage() {
            const input = document.getElementById('chatbot-input');
            const message = input.value.trim();
            
            if (!message) return;
            
            // Afficher le message de l'utilisateur
            this.addMessage(message, 'user');
            input.value = '';
            
            // Afficher un indicateur de chargement
            const loadingId = this.addMessage('En train de réfléchir...', 'bot', true);
            
            try {
                const response = await fetch('/api/chatbot', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ message: message })
                });
                
                const data = await response.json();
                
                // Supprimer le message de chargement
                const loadingMsg = document.getElementById(loadingId);
                if (loadingMsg) {
                    loadingMsg.remove();
                }
                
                if (data.success) {
                    this.addMessage(data.response, 'bot');
                    if (data.suggestions) {
                        this.displaySuggestions(data.suggestions);
                    }
                } else {
                    this.addMessage('Désolé, une erreur est survenue. Veuillez réessayer.', 'bot');
                }
            } catch (error) {
                const loadingMsg = document.getElementById(loadingId);
                if (loadingMsg) {
                    loadingMsg.remove();
                }
                this.addMessage('Désolé, je ne peux pas me connecter au serveur. Veuillez réessayer plus tard.', 'bot');
                console.error('Erreur:', error);
            }
        }

        addMessage(text, type, isLoading = false) {
            const messagesContainer = document.getElementById('chatbot-messages');
            const messageDiv = document.createElement('div');
            const messageId = 'msg-' + Date.now() + '-' + Math.random().toString(36).substr(2, 9);
            messageDiv.id = messageId;
            messageDiv.className = `chatbot-message chatbot-message-${type}`;
            
            const contentDiv = document.createElement('div');
            contentDiv.className = 'message-content';
            
            // Convertir les liens markdown en liens HTML cliquables
            if (!isLoading) {
                contentDiv.innerHTML = this.formatMessage(text);
            } else {
                contentDiv.textContent = text;
            }
            
            if (isLoading) {
                contentDiv.classList.add('loading');
            }
            
            messageDiv.appendChild(contentDiv);
            messagesContainer.appendChild(messageDiv);
            
            // Scroll vers le bas
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
            
            return messageId;
        }

        formatMessage(text) {
            // Échapper le HTML pour éviter les injections
            let formatted = text
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
            
            // Convertir les liens markdown [texte](url) en liens HTML
            formatted = formatted.replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a href="$2" target="_blank" style="color: inherit; text-decoration: underline;">$1</a>');
            
            // Convertir les retours à la ligne en <br>
            formatted = formatted.replace(/\n/g, '<br>');
            
            // Convertir le texte en gras **texte** en <strong>
            formatted = formatted.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
            
            return formatted;
        }
    }

    // Initialiser le widget quand le DOM est prêt
    function initChatbot() {
        // Vérifier que le widget n'existe pas déjà
        if (document.getElementById('chatbot-widget')) {
            return; // Déjà initialisé
        }
        new ChatbotWidget();
    }

    // Essayer plusieurs méthodes d'initialisation pour garantir le chargement
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initChatbot);
    } else {
        // DOM déjà chargé, initialiser immédiatement
        if (window.requestAnimationFrame) {
            window.requestAnimationFrame(initChatbot);
        } else {
            setTimeout(initChatbot, 0);
        }
    }
})();

