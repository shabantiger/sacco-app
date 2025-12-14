/**
 * MESUBRA SACCO Management System
 * Frontend Application Logic
 */

const API_BASE = 'api.php';
let currentUser = null;
let currentPage = 1;

// Utility Functions
const formatCurrency = (amount) => {
    return `UGX ${parseFloat(amount).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
};

const formatDate = (dateString) => {
    if (!dateString) return '';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-GB');
};

const showLoading = () => {
    document.getElementById('loadingOverlay').classList.add('active');
};

const hideLoading = () => {
    document.getElementById('loadingOverlay').classList.remove('active');
};

const showNotification = (message, type = 'info') => {
    // Simple alert for now - can be enhanced with toast notifications
    if (type === 'error') {
        alert('Error: ' + message);
    } else {
        alert(message);
    }
};

// API Functions
const apiCall = async (endpoint, method = 'GET', data = null) => {
    const options = {
        method,
        headers: {
            'Content-Type': 'application/json',
        }
    };
    
    if (data && method !== 'GET') {
        options.body = JSON.stringify(data);
    }
    
    const url = method === 'GET' && data 
        ? `${API_BASE}/${endpoint}?${new URLSearchParams(data)}`
        : `${API_BASE}/${endpoint}`;
    
    try {
        const response = await fetch(url, options);
        const result = await response.json();
        return result;
    } catch (error) {
        console.error('API Error:', error);
        throw error;
    }
};

// Authentication
const login = async (username, password) => {
    try {
        showLoading();
        const result = await apiCall('login', 'POST', { username, password });
        
        if (result.success) {
            currentUser = result.user;
            localStorage.setItem('saccoUser', JSON.stringify(result.user));
            showMainApp();
            loadDashboard();
        } else {
            document.getElementById('loginError').textContent = result.message;
            document.getElementById('loginError').classList.remove('hidden');
        }
    } catch (error) {
        document.getElementById('loginError').textContent = 'Login failed. Please try again.';
        document.getElementById('loginError').classList.remove('hidden');
    } finally {
        hideLoading();
    }
};

const logout = async () => {
    try {
        await apiCall('logout', 'POST');
        localStorage.removeItem('saccoUser');
        currentUser = null;
        showLoginScreen();
    } catch (error) {
        console.error('Logout error:', error);
    }
};

const showMainApp = () => {
    document.getElementById('loginScreen').classList.add('hidden');
    document.getElementById('mainApp').classList.remove('hidden');
    
    if (currentUser) {
        document.getElementById('userName').textContent = currentUser.full_name;
    }
};

const showLoginScreen = () => {
    document.getElementById('loginScreen').classList.remove('hidden');
    document.getElementById('mainApp').classList.add('hidden');
};

// Dashboard Functions
const loadDashboard = async () => {
    try {
        showLoading();
        const result = await apiCall('dashboard', 'GET');
        
        if (result.success) {
            const summary = result.data.summary;
            
            // Update dashboard stats
            document.getElementById('dashTotalSavings').textContent = formatCurrency(summary.total_savings);
            document.getElementById('dashActiveLoans').textContent = summary.active_loans_count;
            document.getElementById('dashActiveMembers').textContent = summary.active_members;
            document.getElementById('dashNetBalance').textContent = formatCurrency(
                summary.total_savings + summary.total_welfare - summary.total_outflows
            );
            
            // Load recent transactions
            renderRecentTransactions(result.data.recent_transactions);
            
            // Load overdue loans
            renderOverdueLoans(result.data.overdue_loans);
        }
    } catch (error) {
        console.error('Dashboard load error:', error);
    } finally {
        hideLoading();
    }
};

const renderRecentTransactions = (transactions) => {
    const container = document.getElementById('recentTransactions');
    
    if (!transactions || transactions.length === 0) {
        container.innerHTML = '<p class="text-gray-600 text-sm">No recent transactions</p>';
        return;
    }
    
    container.innerHTML = transactions.map(txn => `
        <div class="flex justify-between items-center py-2 border-b border-gray-200">
            <div>
                <p class="text-sm font-medium text-gray-800">${txn.type}</p>
                <p class="text-xs text-gray-600">${formatDate(txn.date)}</p>
            </div>
            <p class="text-sm font-bold text-gray-800">${formatCurrency(txn.amount)}</p>
        </div>
    `).join('');
};

const renderOverdueLoans = (loans) => {
    const container = document.getElementById('overdueLoans');
    
    if (!loans || loans.length === 0) {
        container.innerHTML = '<p class="text-gray-600 text-sm">No overdue loans</p>';
        return;
    }
    
    container.innerHTML = loans.map(loan => `
        <div class="flex justify-between items-center py-2 border-b border-gray-200">
            <div>
                <p class="text-sm font-medium text-gray-800">${loan.member_name}</p>
                <p class="text-xs text-red-600">${loan.days_overdue} days overdue</p>
            </div>
            <p class="text-sm font-bold text-red-600">${formatCurrency(loan.balance_remaining)}</p>
        </div>
    `).join('');
};

// Members Functions
const loadMembers = async (page = 1, search = '') => {
    try {
        showLoading();
        
        const params = { page, limit: 20 };
        if (search) {
            const searchResult = await apiCall('member-search', 'GET', { q: search });
            renderMembersTable(searchResult.data || []);
        } else {
            const result = await apiCall('members', 'GET', params);
            if (result.success) {
                renderMembersTable(result.data);
                updateMembersPagination(result.pagination);
            }
        }
    } catch (error) {
        console.error('Members load error:', error);
    } finally {
        hideLoading();
    }
};

const renderMembersTable = (members) => {
    const tbody = document.getElementById('membersTableBody');
    
    if (!members || members.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="px-4 py-8 text-center text-gray-600">No members found</td></tr>';
        return;
    }
    
    tbody.innerHTML = members.map(member => `
        <tr class="hover:bg-gray-50">
            <td class="px-4 py-3 text-sm text-gray-800">${member.member_id}</td>
            <td class="px-4 py-3 text-sm text-gray-800">${member.name}</td>
            <td class="px-4 py-3 text-sm text-gray-600">${member.stage_name || '-'}</td>
            <td class="px-4 py-3 text-sm text-gray-800">${formatCurrency(member.savings)}</td>
            <td class="px-4 py-3">
                <span class="px-2 py-1 text-xs rounded-full ${
                    member.status === 'Active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'
                }">${member.status}</span>
            </td>
            <td class="px-4 py-3 text-sm">
                <button onclick="editMember(${member.member_id})" class="text-blue-600 hover:text-blue-800 mr-2">
                    <i class="fas fa-edit"></i>
                </button>
                <button onclick="addSavings(${member.member_id})" class="text-green-600 hover:text-green-800">
                    <i class="fas fa-plus-circle"></i>
                </button>
            </td>
        </tr>
    `).join('');
    
    document.getElementById('membersCount').textContent = members.length;
};

const updateMembersPagination = (pagination) => {
    currentPage = pagination.page;
    
    document.getElementById('membersPrev').disabled = pagination.page <= 1;
    document.getElementById('membersNext').disabled = pagination.page >= pagination.pages;
};

// Loan Calculator
const calculateLoan = async () => {
    const principal = parseFloat(document.getElementById('calcPrincipal').value);
    const rate = parseFloat(document.getElementById('calcRate').value) / 100;
    const term = parseInt(document.getElementById('calcTerm').value);
    
    if (!principal || !rate || !term) {
        showNotification('Please fill in all fields', 'error');
        return;
    }
    
    try {
        const result = await apiCall('loan-calculator', 'POST', {
            principal,
            interest_rate: rate,
            term_months: term
        });
        
        if (result.success) {
            const data = result.data;
            document.getElementById('calcMonthly').textContent = formatCurrency(data.monthly_payment);
            document.getElementById('calcTotal').textContent = formatCurrency(data.total_payable);
            document.getElementById('calcInterest').textContent = formatCurrency(data.total_interest);
            document.getElementById('calcResults').classList.remove('hidden');
        }
    } catch (error) {
        console.error('Calculation error:', error);
        showNotification('Calculation failed', 'error');
    }
};

// Loans Functions
const loadLoans = async () => {
    try {
        showLoading();
        const result = await apiCall('loans', 'GET', { status: 'Active' });
        
        if (result.success) {
            renderLoansTable(result.data);
        }
    } catch (error) {
        console.error('Loans load error:', error);
    } finally {
        hideLoading();
    }
};

const renderLoansTable = (loans) => {
    const container = document.getElementById('loansTableContainer');
    
    if (!loans || loans.length === 0) {
        container.innerHTML = '<p class="text-gray-600 text-sm">No active loans</p>';
        return;
    }
    
    container.innerHTML = `
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Member</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Principal</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Monthly</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Balance</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Due Date</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                ${loans.map(loan => `
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm text-gray-800">${loan.member_name}</td>
                        <td class="px-4 py-3 text-sm text-gray-800">${formatCurrency(loan.principal)}</td>
                        <td class="px-4 py-3 text-sm text-gray-800">${formatCurrency(loan.monthly_payment)}</td>
                        <td class="px-4 py-3 text-sm text-gray-800">${formatCurrency(loan.balance_remaining)}</td>
                        <td class="px-4 py-3 text-sm ${loan.days_overdue > 0 ? 'text-red-600' : 'text-gray-800'}">
                            ${formatDate(loan.due_date)}
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <button onclick="viewLoan(${loan.loan_id})" class="text-blue-600 hover:text-blue-800">
                                <i class="fas fa-eye"></i>
                            </button>
                        </td>
                    </tr>
                `).join('')}
            </tbody>
        </table>
    `;
};

// Tab Navigation
const switchTab = (tabName) => {
    // Hide all tab contents
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Remove active class from all nav links
    document.querySelectorAll('.nav-link').forEach(link => {
        link.classList.remove('bg-blue-600');
        link.classList.add('hover:bg-gray-800');
    });
    
    // Show selected tab
    const selectedTab = document.getElementById(`${tabName}Tab`);
    if (selectedTab) {
        selectedTab.classList.add('active');
    }
    
    // Add active class to selected nav link
    const selectedLink = document.querySelector(`[data-tab="${tabName}"]`);
    if (selectedLink) {
        selectedLink.classList.add('bg-blue-600');
        selectedLink.classList.remove('hover:bg-gray-800');
    }
    
    // Update page title
    const titles = {
        dashboard: 'Dashboard',
        members: 'Members Management',
        loans: 'Loans Management',
        savings: 'Savings Management',
        welfare: 'Welfare Management',
        outflows: 'Net Outflows',
        balance: 'Balance Tracking',
        reports: 'Reports'
    };
    
    document.getElementById('pageTitle').textContent = titles[tabName] || 'Dashboard';
    
    // Load tab-specific data
    switch(tabName) {
        case 'dashboard':
            loadDashboard();
            break;
        case 'members':
            loadMembers();
            break;
        case 'loans':
            loadLoans();
            break;
    }
};

// Sidebar Toggle
const toggleSidebar = () => {
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('mainContent');
    
    sidebar.classList.toggle('collapsed');
    
    if (sidebar.classList.contains('collapsed')) {
        mainContent.style.marginLeft = '60px';
        document.querySelectorAll('.sidebar-text').forEach(el => {
            el.style.display = 'none';
        });
    } else {
        mainContent.style.marginLeft = '16rem';
        document.querySelectorAll('.sidebar-text').forEach(el => {
            el.style.display = 'block';
        });
    }
};

// Event Listeners
document.addEventListener('DOMContentLoaded', () => {
    // Check if user is already logged in
    const savedUser = localStorage.getItem('saccoUser');
    if (savedUser) {
        currentUser = JSON.parse(savedUser);
        showMainApp();
        loadDashboard();
    }
    
    // Login form
    document.getElementById('loginForm').addEventListener('submit', (e) => {
        e.preventDefault();
        const username = document.getElementById('loginUsername').value;
        const password = document.getElementById('loginPassword').value;
        login(username, password);
    });
    
    // Logout button
    document.getElementById('logoutBtn').addEventListener('click', (e) => {
        e.preventDefault();
        if (confirm('Are you sure you want to logout?')) {
            logout();
        }
    });
    
    // Sidebar toggle
    document.getElementById('sidebarToggle').addEventListener('click', toggleSidebar);
    
    // Tab navigation
    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const tabName = link.getAttribute('data-tab');
            if (tabName) {
                switchTab(tabName);
            }
        });
    });
    
    // Members search
    let searchTimeout;
    document.getElementById('memberSearch').addEventListener('input', (e) => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            loadMembers(1, e.target.value);
        }, 500);
    });
    
    // Members pagination
    document.getElementById('membersPrev').addEventListener('click', () => {
        if (currentPage > 1) {
            loadMembers(currentPage - 1);
        }
    });
    
    document.getElementById('membersNext').addEventListener('click', () => {
        loadMembers(currentPage + 1);
    });
    
    // Loan calculator
    document.getElementById('calculateBtn').addEventListener('click', calculateLoan);
    
    // Add member button
    document.getElementById('addMemberBtn').addEventListener('click', () => {
        // Show add member modal (to be implemented)
        showNotification('Add member functionality to be implemented', 'info');
    });
    
    // Create loan button
    document.getElementById('createLoanBtn').addEventListener('click', () => {
        // Show create loan modal (to be implemented)
        showNotification('Create loan functionality to be implemented', 'info');
    });
});

// Global functions for inline event handlers
window.editMember = (memberId) => {
    showNotification('Edit member functionality to be implemented', 'info');
};

window.addSavings = (memberId) => {
    showNotification('Add savings functionality to be implemented', 'info');
};

window.viewLoan = (loanId) => {
    showNotification('View loan functionality to be implemented', 'info');
};

// Session timeout check
setInterval(() => {
    const savedUser = localStorage.getItem('saccoUser');
    if (!savedUser && currentUser) {
        logout();
    }
}, 60000); // Check every minute