document.addEventListener('DOMContentLoaded', function() {
    loadUserData();
    loadTransactions();
    
    // Handle deposit form
    document.getElementById('deposit-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const amount = document.getElementById('deposit-amount').value;
        makeTransaction('deposit', amount);
    });
    
    // Handle withdraw form
    document.getElementById('withdraw-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const amount = document.getElementById('withdraw-amount').value;
        makeTransaction('withdrawal', amount);
    });
    
    // Handle transfer form
    document.getElementById('transfer-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const amount = document.getElementById('transfer-amount').value;
        const toAccount = document.getElementById('transfer-account').value;
        makeTransaction('transfer', amount, toAccount);
    });
});

function loadUserData() {
    fetch('api.php?action=get_user_data')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('user-name').textContent = `Welcome, ${data.user.first_name}!`;
                document.getElementById('balance').textContent = `$${parseFloat(data.user.balance).toFixed(2)}`;
                document.getElementById('account-number').textContent = data.user.account_number;
            }
        })
        .catch(error => console.error('Error loading user data:', error));
}

function loadTransactions() {
    fetch('api.php?action=get_transactions')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayTransactions(data.transactions);
            }
        })
        .catch(error => console.error('Error loading transactions:', error));
}

function makeTransaction(type, amount, toAccount = null) {
    const formData = new FormData();
    formData.append('action', 'make_transaction');
    formData.append('type', type);
    formData.append('amount', amount);
    if (toAccount) {
        formData.append('to_account', toAccount);
    }
    
    fetch('api.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('Transaction successful!', 'success');
            loadUserData();
            loadTransactions();
            clearForms();
        } else {
            showAlert(data.message || 'Transaction failed!', 'error');
        }
    })
    .catch(error => {
        console.error('Error making transaction:', error);
        showAlert('Transaction failed!', 'error');
    });
}

function displayTransactions(transactions) {
    const container = document.getElementById('transactions-list');
    
    if (transactions.length === 0) {
        container.innerHTML = '<p>No transactions yet.</p>';
        return;
    }
    
    container.innerHTML = transactions.map(transaction => `
        <div class="transaction-item">
            <div>
                <div class="transaction-type ${transaction.type}">${transaction.type.toUpperCase()}</div>
                <div class="transaction-date">${new Date(transaction.created_at).toLocaleDateString()}</div>
                ${transaction.to_account ? `<div>To: ${transaction.to_account}</div>` : ''}
            </div>
            <div class="transaction-amount">$${parseFloat(transaction.amount).toFixed(2)}</div>
        </div>
    `).join('');
}

function showAlert(message, type) {
    const existingAlert = document.querySelector('.alert');
    if (existingAlert) {
        existingAlert.remove();
    }
    
    const alert = document.createElement('div');
    alert.className = `alert alert-${type}`;
    alert.textContent = message;
    
    document.querySelector('.dashboard-container').insertBefore(alert, document.querySelector('.balance-card'));
    
    setTimeout(() => {
        alert.remove();
    }, 5000);
}

function clearForms() {
    document.getElementById('deposit-amount').value = '';
    document.getElementById('withdraw-amount').value = '';
    document.getElementById('transfer-amount').value = '';
    document.getElementById('transfer-account').value = '';
}