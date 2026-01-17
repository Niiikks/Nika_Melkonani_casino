// Games JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // Tab functionality for profile page
    const tabBtns = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.tab-content');
    
    tabBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const tabId = this.dataset.tab;
            
            // Remove active class from all
            tabBtns.forEach(b => b.classList.remove('active'));
            tabContents.forEach(c => c.classList.remove('active'));
            
            // Add active class to clicked tab
            this.classList.add('active');
            document.getElementById(tabId).classList.add('active');
        });
    });
    
    // Slot machine animation
    const spinBtn = document.querySelector('.spin-btn');
    const reels = document.querySelectorAll('.reel');
    
    if (spinBtn && reels.length > 0) {
        spinBtn.addEventListener('click', function(e) {
            // Only animate if form is being submitted
            if (this.type === 'submit') {
                const symbols = ['🍒', '🍋', '🍊', '🍇', '🔔', '💎', '7️⃣'];
                
                reels.forEach((reel, index) => {
                    let count = 0;
                    const interval = setInterval(() => {
                        reel.textContent = symbols[Math.floor(Math.random() * symbols.length)];
                        count++;
                        if (count > 10 + index * 5) {
                            clearInterval(interval);
                        }
                    }, 100);
                });
            }
        });
    }
    
    // Dice animation
    const diceDisplay = document.querySelectorAll('.dice');
    
    if (diceDisplay.length > 0) {
        const rollBtn = document.querySelector('.spin-btn');
        
        if (rollBtn) {
            rollBtn.addEventListener('click', function() {
                diceDisplay.forEach(dice => {
                    let count = 0;
                    const interval = setInterval(() => {
                        dice.textContent = Math.floor(Math.random() * 6) + 1;
                        count++;
                        if (count > 15) {
                            clearInterval(interval);
                        }
                    }, 50);
                });
            });
        }
    }
    
    // Balance update animation
    const balanceDisplay = document.querySelector('.balance-display');
    if (balanceDisplay) {
        balanceDisplay.addEventListener('animationend', function() {
            this.classList.remove('updated');
        });
    }
    
    // Card flip animation for blackjack
    const cards = document.querySelectorAll('.card');
    cards.forEach((card, index) => {
        card.style.animationDelay = `${index * 0.1}s`;
        card.classList.add('card-appear');
    });
    
    // Form validation
    const betInputs = document.querySelectorAll('input[name="bet"]');
    betInputs.forEach(input => {
        input.addEventListener('input', function() {
            const max = parseInt(this.max);
            const value = parseInt(this.value);
            
            if (value > max) {
                this.value = max;
            }
        });
    });
    
    // Confirmation for admin actions
    const deleteButtons = document.querySelectorAll('.btn-danger');
    deleteButtons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to perform this action?')) {
                e.preventDefault();
            }
        });
    });
    
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity 0.5s';
            setTimeout(() => {
                alert.remove();
            }, 500);
        }, 5000);
    });
    
    // Number grid selection for roulette
    const numberBets = document.querySelectorAll('.number-bet span');
    numberBets.forEach(span => {
        span.addEventListener('click', function() {
            // Remove selection from all
            document.querySelectorAll('.number-bet span').forEach(s => {
                s.style.boxShadow = 'none';
            });
            // Add selection to clicked
            this.style.boxShadow = '0 0 0 3px #ffd700';
        });
    });
});

// Add CSS for card appear animation
const style = document.createElement('style');
style.textContent = `
    .card-appear {
        animation: cardAppear 0.3s ease forwards;
    }
    
    @keyframes cardAppear {
        from {
            opacity: 0;
            transform: translateY(-20px) rotateY(90deg);
        }
        to {
            opacity: 1;
            transform: translateY(0) rotateY(0);
        }
    }
    
    .balance-display.updated {
        animation: balancePulse 0.5s ease;
    }
    
    @keyframes balancePulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.1); }
    }
`;
document.head.appendChild(style);
